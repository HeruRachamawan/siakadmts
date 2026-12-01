<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    protected $fillable = ['user_id', 'nip', 'full_name', 'gender', 'phone', 'position', 'photo', 'is_ppdb_committee'];

    protected $casts = [
        'is_ppdb_committee' => 'boolean',
    ];

    protected $appends = ['photo_url', 'qr_card_payload', 'name'];

    public function getNameAttribute(): ?string
    {
        return $this->full_name;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (empty($this->photo) || !is_string($this->photo) || trim($this->photo) === '') {
            return null;
        }
        $p = trim($this->photo);
        if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://') || str_starts_with($p, 'data:')) {
            return $p;
        }
        return asset('storage/' . ltrim(preg_replace('/^(\/?storage\/)+/', '', $p), '/'));
    }

    public function getQrCardPayloadAttribute(): string
    {
        $sig = hash_hmac('sha256', "TEACHER-CARD-{$this->id}-" . ($this->nip ?: 'NONIP'), config('app.key'));
        return "TEACHER-ID|{$this->id}|" . ($this->nip ?: 'NONIP') . "|{$sig}";
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(ClassRoom::class, 'homeroom_teacher_id');
    }

    public function subjects(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Subject::class);
    }

    public function teachingClasses(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(ClassRoom::class, 'class_teacher', 'teacher_id', 'class_id');
    }

    public function subjectClasses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TeacherSubjectClass::class, 'teacher_id');
    }

    public function attendanceRequests(): HasMany
    {
        return $this->hasMany(TeacherAttendanceRequest::class, 'teacher_id');
    }

    public function extracurriculars(): HasMany
    {
        return $this->hasMany(Extracurricular::class, 'teacher_id');
    }

    /**
     * Resolve Teacher profile for a User, falling back to NIP/username or full_name matching
     * when the user_id foreign key on teachers is not linked yet.
     */
    public static function resolveForUser(?User $user, bool $persistLink = true): ?self
    {
        if (!$user) {
            return null;
        }

        $teacher = $user->teacher ?: self::where('user_id', $user->id)->first();
        if ($teacher) {
            return $teacher;
        }

        if (!empty($user->username)) {
            $teacher = self::where('nip', $user->username)->first();
        }

        if (!$teacher && !empty($user->name)) {
            $teacher = self::where('full_name', $user->name)->first();
        }

        if ($teacher && $persistLink && empty($teacher->user_id)) {
            $teacher->update(['user_id' => $user->id]);
        }

        return $teacher;
    }

    /**
     * Determine whether the request should bypass teacher-level subject/package filtering.
     * Respects X-Active-Role=teacher for dual-role accounts switched into Guru mode (only narrows scope).
     */
    public static function isPrivilegedRequest(\Illuminate\Http\Request $request): bool
    {
        if ($request->header('X-Active-Role') === 'teacher') {
            return false;
        }

        return in_array($request->user()?->role, ['admin', 'operator', 'kurikulum', 'kepala_sekolah']);
    }

    /**
     * Collect distinct subject IDs taught by this teacher from pivot assignments and teaching schedules.
     */
    public function assignedSubjectIds(): \Illuminate\Support\Collection
    {
        $teacherIds = collect([$this->id]);
        $directIds = self::subjectIdsForTeacherIds($teacherIds);
        if ($directIds->isNotEmpty()) {
            return $directIds;
        }

        // Handle duplicate teacher profiles sharing the same NIP or full name
        $siblingIds = self::query()
            ->where('id', '!=', $this->id)
            ->where(function ($q) {
                if (!empty($this->nip)) {
                    $q->orWhere('nip', $this->nip);
                }
                if (!empty($this->full_name)) {
                    $q->orWhere('full_name', $this->full_name);
                }
            })
            ->pluck('id');

        if ($siblingIds->isEmpty()) {
            return collect();
        }

        return self::subjectIdsForTeacherIds($siblingIds);
    }

    private static function subjectIdsForTeacherIds(\Illuminate\Support\Collection $teacherIds): \Illuminate\Support\Collection
    {
        $pivotIds = \Illuminate\Support\Facades\DB::table('subject_teacher')
            ->whereIn('teacher_id', $teacherIds)
            ->pluck('subject_id');

        $classSubjectIds = TeacherSubjectClass::whereIn('teacher_id', $teacherIds)
            ->pluck('subject_id');

        $scheduleIds = Schedule::whereIn('teacher_id', $teacherIds)
            ->where('is_activity', false)
            ->whereNotNull('subject_id')
            ->distinct()
            ->pluck('subject_id');

        return $pivotIds
            ->merge($classSubjectIds)
            ->merge($scheduleIds)
            ->filter(fn ($id) => (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    /**
     * Fetch subjects for dropdown options: filtered to teacher's assigned subjects for regular teachers,
     * or all subjects for privileged staff or teachers without any subject assignment yet.
     */
    public static function subjectsForOptions(?self $teacher, bool $isPrivileged, array $columns = ['*'])
    {
        $assignedIds = (!$isPrivileged && $teacher)
            ? $teacher->assignedSubjectIds()
            : collect();

        $query = Subject::orderBy('name');
        if ($assignedIds->isNotEmpty()) {
            $query->whereIn('id', $assignedIds);
        }

        return $query->get($columns);
    }
}
