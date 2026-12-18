<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HeroSlide;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class HeroSlideController extends Controller
{
    /**
     * Resolve global hero slider timer and visibility configuration.
     */
    public static function getSliderConfig(): array
    {
        $raw = Setting::whereIn('key', [
            'hero_slider_enabled',
            'hero_slider_interval',
            'hero_slider_show_profile',
        ])->pluck('value', 'key');

        $enabled = !isset($raw['hero_slider_enabled']) || filter_var($raw['hero_slider_enabled'], FILTER_VALIDATE_BOOLEAN);
        $showProfile = !isset($raw['hero_slider_show_profile']) || filter_var($raw['hero_slider_show_profile'], FILTER_VALIDATE_BOOLEAN);
        $interval = isset($raw['hero_slider_interval']) ? (int) $raw['hero_slider_interval'] : 6;
        $interval = max(2, min(60, $interval));

        return [
            'enabled' => $enabled,
            'interval_seconds' => $interval,
            'show_profile_slide' => $showProfile,
        ];
    }

    /**
     * List all hero slides and slider timer configuration (Admin only).
     */
    public function index()
    {
        $slides = Schema::hasTable('hero_slides')
            ? HeroSlide::orderBy('sort_order')->orderBy('id')->get()
            : collect();

        return response()->json([
            'status' => 'success',
            'data' => [
                'slides' => $slides,
                'config' => static::getSliderConfig(),
            ],
        ]);
    }

    /**
     * Create a new PPDB promo / hero slide with optional brochure image upload.
     */
    public function store(Request $request)
    {
        $validated = $this->validateSlidePayload($request);
        $nextOrder = (int) (HeroSlide::max('sort_order') ?? 0) + 1;

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('hero-slides', 'public');
        }

        $slide = HeroSlide::create([
            'badge_text' => $validated['badge_text'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'image_path' => $imagePath,
            'cta_text' => $validated['cta_text'] ?? 'Daftar PPDB Online',
            'cta_url' => $validated['cta_url'] ?? '/ppdb',
            'sort_order' => $nextOrder,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
        ]);

        Cache::forget('public_website_data');

        return response()->json([
            'status' => 'success',
            'message' => 'Slide iklan PPDB berhasil ditambahkan!',
            'data' => $slide,
        ], 201);
    }

    /**
     * Update an existing hero slide and optionally replace or remove its brochure image.
     */
    public function update(Request $request, $id)
    {
        $slide = HeroSlide::findOrFail($id);
        $validated = $this->validateSlidePayload($request);

        $imagePath = $slide->image_path;
        if ($request->boolean('remove_image') && $imagePath) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }
        if ($request->hasFile('image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('hero-slides', 'public');
        }

        $slide->update([
            'badge_text' => $validated['badge_text'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'image_path' => $imagePath,
            'cta_text' => $validated['cta_text'] ?? null,
            'cta_url' => $validated['cta_url'] ?? null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $slide->is_active,
            'start_date' => $validated['start_date'] ?? null,
            'end_date' => $validated['end_date'] ?? null,
        ]);

        Cache::forget('public_website_data');

        return response()->json([
            'status' => 'success',
            'message' => 'Slide iklan PPDB berhasil diperbarui!',
            'data' => $slide->fresh(),
        ]);
    }

    /**
     * Toggle active status of a slide.
     */
    public function toggle($id)
    {
        $slide = HeroSlide::findOrFail($id);
        $slide->update(['is_active' => !$slide->is_active]);
        Cache::forget('public_website_data');

        return response()->json([
            'status' => 'success',
            'message' => $slide->is_active ? 'Slide iklan diaktifkan.' : 'Slide iklan dinonaktifkan.',
            'data' => $slide,
        ]);
    }

    /**
     * Persist updated display order for slides.
     */
    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'slide_ids' => 'required|array|min:1',
            'slide_ids.*' => 'integer|exists:hero_slides,id',
        ]);

        DB::transaction(function () use ($validated) {
            foreach (array_values($validated['slide_ids']) as $idx => $id) {
                HeroSlide::where('id', $id)->update(['sort_order' => $idx + 1]);
            }
        });

        Cache::forget('public_website_data');

        return response()->json([
            'status' => 'success',
            'message' => 'Urutan slide berhasil disimpan.',
        ]);
    }

    /**
     * Update global slider timer & profile slide visibility configuration.
     */
    public function updateConfig(Request $request)
    {
        $validated = $request->validate([
            'enabled' => 'required|boolean',
            'interval_seconds' => 'required|integer|min:2|max:60',
            'show_profile_slide' => 'required|boolean',
        ]);

        Setting::updateOrCreate(['key' => 'hero_slider_enabled'], ['value' => $validated['enabled'] ? '1' : '0']);
        Setting::updateOrCreate(['key' => 'hero_slider_interval'], ['value' => (string) $validated['interval_seconds']]);
        Setting::updateOrCreate(['key' => 'hero_slider_show_profile'], ['value' => $validated['show_profile_slide'] ? '1' : '0']);

        Cache::forget('public_website_data');

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan timer slide berhasil disimpan!',
            'data' => static::getSliderConfig(),
        ]);
    }

    /**
     * Delete a hero slide and its stored brochure image.
     */
    public function destroy($id)
    {
        $slide = HeroSlide::findOrFail($id);
        if ($slide->image_path) {
            Storage::disk('public')->delete($slide->image_path);
        }
        $slide->delete();
        Cache::forget('public_website_data');

        return response()->json([
            'status' => 'success',
            'message' => 'Slide iklan berhasil dihapus.',
        ]);
    }

    private function validateSlidePayload(Request $request): array
    {
        return $request->validate([
            'badge_text' => 'nullable|string|max:120',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            'cta_text' => 'nullable|string|max:120',
            'cta_url' => 'nullable|string|max:255',
            'is_active' => 'nullable',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);
    }
}
