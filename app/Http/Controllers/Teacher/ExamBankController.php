<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\ExamPackage;
use App\Models\ExamQuestion;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamBankController extends Controller
{
    private function getTeacher(Request $request): ?Teacher
    {
        return Teacher::resolveForUser($request->user());
    }

    private function rejectIfExamTypeLocked(Request $request, ?string $examType)
    {
        if ($msg = ExamPackage::assertExamTypeUnlockedForTeacher($examType, $request)) {
            return response()->json([
                'status' => 'error',
                'message' => $msg,
            ], 422);
        }
        return null;
    }

    /**
     * Get list of exam packages for teacher (or all for admin/kurikulum).
     */
    public function index(Request $request)
    {
        $teacher = $this->getTeacher($request);
        $isPrivileged = Teacher::isPrivilegedRequest($request);

        $with = ['classRoom', 'subject', 'academicYear', 'teacher.user'];
        if (ExamPackage::hasSplitColumns()) {
            $with[] = 'correctionChildren:id,source_package_id,class_room_id,teacher_id';
            $with[] = 'correctionChildren.classRoom:id,name';
        }

        $query = ExamPackage::when(ExamPackage::hasSplitColumns(), function ($q) {
                $q->where('package_scope', '!=', 'correction_only');
            })
            ->with($with)
            ->withCount([
                'questions',
                'questions as pg_count' => function ($q) {
                    $q->where('question_type', 'pg');
                },
                'questions as pg_complex_count' => function ($q) {
                    $q->where('question_type', 'pg_complex');
                },
                'questions as true_false_count' => function ($q) {
                    $q->where('question_type', 'true_false');
                },
                'questions as matching_count' => function ($q) {
                    $q->where('question_type', 'matching');
                },
                'questions as short_answer_count' => function ($q) {
                    $q->where('question_type', 'short_answer');
                },
                'questions as essay_count' => function ($q) {
                    $q->where('question_type', 'essay');
                },
                'questions as filled_questions_count' => function ($q) {
                    $q->where(function ($sub) {
                        $sub->where(function ($t) {
                            $t->whereNotNull('question_text')->where('question_text', '!=', '');
                        })->orWhereNotNull('question_image');
                    });
                },
                'questions as completed_kisi_count' => function ($q) {
                    $q->whereNotNull('indicator')->where('indicator', '!=', '');
                }
            ]);

        // If regular teacher, only show own packages
        if (!$isPrivileged || ($request->has('my_exams_only') && $request->boolean('my_exams_only'))) {
            if ($teacher) {
                $query->where('teacher_id', $teacher->id);
            }
        } elseif ($request->filled('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->filled('semester')) {
            $query->where('semester', $request->semester);
        }

        if ($request->filled('exam_type')) {
            $query->where('exam_type', $request->exam_type);
        }

        if ($request->filled('class_room_id')) {
            $class = ClassRoom::find($request->class_room_id);
            $query->where(function ($q) use ($request, $class) {
                $q->where('class_room_id', $request->class_room_id);
                if ($class && $class->grade_level) {
                    $q->orWhere('target_grade', (string)$class->grade_level);
                }
            });
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('status_kurikulum')) {
            $query->where('status_kurikulum', $request->status_kurikulum);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('subject', function ($s) use ($search) {
                        $s->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $packages = $query->orderBy('created_at', 'desc')
            ->paginate($request->integer('per_page', 50));

        return response()->json([
            'status' => 'success',
            'data' => $packages
        ]);
    }

    /**
     * Get options for creating / filtering exam packages.
     */
    public function options(Request $request)
    {
        $teacher = $this->getTeacher($request);
        $isPrivileged = Teacher::isPrivilegedRequest($request);

        $classes = ClassRoom::orderBy('grade_level')->orderBy('name')->get(['id', 'name', 'grade_level']);

        $targetOptions = [];
        $grades = ClassRoom::select('grade_level')->distinct()->orderBy('grade_level')->pluck('grade_level');
        foreach ($grades as $g) {
            $repClass = ClassRoom::where('grade_level', $g)->orderBy('id')->first();
            $rombelCount = ClassRoom::where('grade_level', $g)->count();
            $rombelNames = ClassRoom::where('grade_level', $g)->pluck('name')->join(', ');
            $label = "Kelas {$g} (Global - Seluruh Rombel)";
            if ($rombelCount > 1) {
                $label = "Kelas {$g} (Global - Mencakup {$rombelNames})";
            }
            $targetOptions[] = [
                'type' => 'global',
                'target_grade' => (string)$g,
                'class_room_id' => $repClass?->id,
                'key' => 'global_' . $g,
                'label' => $label,
                'short_label' => "Kelas {$g} (Global)",
                'group' => 'Tingkat Global (Soal Bersama / ASAS / ASTS)'
            ];
        }

        foreach ($classes as $c) {
            $targetOptions[] = [
                'type' => 'specific',
                'target_grade' => null,
                'class_room_id' => $c->id,
                'key' => 'class_' . $c->id,
                'label' => "Kelas {$c->name} (Khusus Rombel {$c->name})",
                'short_label' => "Kelas {$c->name}",
                'group' => 'Rombel Spesifik (Khusus Guru / Kelas Tertentu)'
            ];
        }

        $subjects = Teacher::subjectsForOptions($teacher, $isPrivileged, ['id', 'name', 'code']);

        $academicYears = AcademicYear::orderBy('id', 'desc')->get();
        $activeYear = AcademicYear::where('is_active', true)->first() ?? $academicYears->first();
        $policy = ExamPackage::getAssessmentPolicy();

        return response()->json([
            'status' => 'success',
            'data' => [
                'classes' => $classes,
                'target_classes' => $targetOptions,
                'subjects' => $subjects,
                'academic_years' => $academicYears,
                'active_year' => $activeYear,
                'locked_exam_types' => $policy['locked_exam_types'],
                'active_exam_type' => $policy['active_exam_type'],
                'exam_types' => [
                    ['value' => 'sts', 'label' => 'ASTS (Asesmen Sumatif Tengah Semester)'],
                    ['value' => 'sas', 'label' => 'ASAS (Asesmen Sumatif Akhir Semester / SAS)'],
                    ['value' => 'uh', 'label' => 'Formatif / Ulangan Harian (UH)'],
                    ['value' => 'pat', 'label' => 'ASAT (Asesmen Sumatif Akhir Tahun / PAT)'],
                    ['value' => 'am', 'label' => 'Asesmen Madrasah (AM) / Ujian Akhir'],
                    ['value' => 'quiz', 'label' => 'Kuis / Latihan Soal'],
                ],
                'curriculum_types' => [
                    ['value' => 'merdeka', 'label' => 'Kurikulum Merdeka (Fase D)'],
                    ['value' => 'k13', 'label' => 'Kurikulum 2013 (K-13)'],
                ],
                'cognitive_levels' => [
                    ['value' => 'L1', 'label' => 'Level 1: C1-C2 (Pengetahuan & Pemahaman)'],
                    ['value' => 'L2', 'label' => 'Level 2: C3 (Aplikasi / Penerapan)'],
                    ['value' => 'L3', 'label' => 'Level 3: C4-C6 (Penalaran / HOTS)'],
                ],
                'difficulty_levels' => [
                    ['value' => 'mudah', 'label' => 'Mudah'],
                    ['value' => 'sedang', 'label' => 'Sedang'],
                    ['value' => 'sukar', 'label' => 'Sukar'],
                ],
            ]
        ]);
    }

    /**
     * Store new exam package.
     */
    public function store(Request $request)
    {
        $teacher = $this->getTeacher($request);
        $user = $request->user();
        $isPrivileged = in_array($user->role, ['admin', 'operator', 'kurikulum', 'kepala_sekolah']);

        $validated = $request->validate([
            'class_room_id' => 'required|exists:classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'title' => 'required|string|max:255',
            'exam_type' => 'required|string|in:uh,sts,sas,pat,am,quiz',
            'semester' => 'required|string|in:ganjil,genap',
            'total_questions' => 'required|integer|min:1|max:100',
            'composition_preset' => 'nullable|string|in:standard_mts_45,custom_distribution,classic_pg_essay,custom',
            'custom_counts' => 'nullable|array',
            'custom_points' => 'nullable|array',
            'custom_points.*' => 'nullable|numeric|min:0.01|max:100',
            'custom_order' => 'nullable|array',
            'custom_order.*' => 'nullable|string|in:pg,pg_complex,true_false,matching,short_answer,essay',
            'kkm' => 'nullable|numeric|min:0|max:100',
            'pg_weight' => 'nullable|numeric|min:0|max:100',
            'essay_weight' => 'nullable|numeric|min:0|max:100',
            'academic_phase' => 'nullable|string|max:30',
            'curriculum_type' => 'nullable|string|in:merdeka,k13',
            'description' => 'nullable|string|max:1000',
            'execution_date' => 'nullable|string|max:60',
            'target_grade' => 'nullable|string|max:10',
            'teacher_id' => 'nullable|exists:teachers,id',
            'correction_mode' => 'nullable|string|in:split_selected,global_single,none',
            'correction_class_ids' => 'nullable|array',
            'correction_class_ids.*' => 'exists:classes,id',
        ]);

        if ($resp = $this->rejectIfExamTypeLocked($request, $validated['exam_type'] ?? null)) {
            return $resp;
        }

        $teacherId = null;
        if ($isPrivileged && $request->filled('teacher_id')) {
            $teacherId = $request->teacher_id;
        } elseif ($teacher) {
            $teacherId = $teacher->id;
        } else {
            // Fallback for admin if no teacher specified
            $teacherId = Teacher::first()?->id;
        }

        if (!$teacherId) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data guru pengampu tidak ditemukan. Pastikan akun memiliki profil guru.'
            ], 422);
        }

        $activeYear = AcademicYear::where('is_active', true)->first();

        $compositionPreset = $request->input('composition_preset', 'standard_mts_45');
        $customCounts = $request->input('custom_counts', []);
        $customPoints = $request->input('custom_points', []);

        $pgWeight = $validated['pg_weight'] ?? 70.00;
        $essayWeight = $validated['essay_weight'] ?? 30.00;
        $totalQuestions = $validated['total_questions'];

        $defaultPoints = [
            'pg' => 1.0,
            'pg_complex' => 3.0,
            'true_false' => 2.0,
            'matching' => 3.0,
            'short_answer' => 2.0,
            'essay' => 5.0,
        ];

        $resolvedCounts = [];
        $resolvedPoints = [];
        foreach ($defaultPoints as $typeKey => $defaultPt) {
            $resolvedCounts[$typeKey] = max(0, intval($customCounts[$typeKey] ?? 0));
            $rawPt = floatval($customPoints[$typeKey] ?? $defaultPt);
            $resolvedPoints[$typeKey] = $rawPt > 0 ? round($rawPt, 2) : $defaultPt;
        }

        // Jika menggunakan Preset Standar MTs (45 Butir), otomatis gunakan bobot resmi 75 : 25
        if ($compositionPreset === 'standard_mts_45') {
            $totalQuestions = 45;
            $pgWeight = 75.00;
            $essayWeight = 25.00;
        } elseif ($compositionPreset === 'custom_distribution' && !empty($customCounts)) {
            $calcTotal = array_sum($resolvedCounts);
            if ($calcTotal > 0) {
                $totalQuestions = $calcTotal;
            }

            $objPoints = 0.0;
            foreach (['pg', 'pg_complex', 'true_false', 'matching', 'short_answer'] as $objType) {
                $objPoints += ($resolvedCounts[$objType] * $resolvedPoints[$objType]);
            }
            $essayPoints = $resolvedCounts['essay'] * $resolvedPoints['essay'];
            $sumPoints = $objPoints + $essayPoints;
            if ($sumPoints > 0) {
                $pgWeight = round(($objPoints / $sumPoints) * 100, 2);
                $essayWeight = round(($essayPoints / $sumPoints) * 100, 2);
            }
        }

        $package = ExamPackage::create([
            'teacher_id' => $teacherId,
            'class_room_id' => $validated['class_room_id'],
            'subject_id' => $validated['subject_id'],
            'academic_year_id' => $validated['academic_year_id'] ?? $activeYear?->id,
            'title' => $validated['title'],
            'exam_type' => $validated['exam_type'],
            'semester' => $validated['semester'],
            'total_questions' => $totalQuestions,
            'kkm' => $validated['kkm'] ?? 75.00,
            'pg_weight' => $pgWeight,
            'essay_weight' => $essayWeight,
            'academic_phase' => $validated['academic_phase'] ?? 'Fase D',
            'curriculum_type' => $validated['curriculum_type'] ?? 'merdeka',
            'status' => 'draft',
            'status_kurikulum' => 'draft',
            'description' => $validated['description'] ?? null,
            'execution_date' => $validated['execution_date'] ?? null,
            'target_grade' => $validated['target_grade'] ?? null,
        ]);

        // Pre-create blank question placeholders up to total_questions
        $existingCount = $package->questions()->count();
        if ($existingCount < $package->total_questions) {
            $newQuestions = [];

            if ($compositionPreset === 'custom_distribution' && !empty($customCounts)) {
                $qNum = 1;
                $typeConfigs = [
                    'pg' => [
                        'options' => json_encode(['A' => '', 'B' => '', 'C' => '', 'D' => '']),
                        'correct_answer' => null,
                        'cognitive_level' => 'L1',
                        'difficulty_level' => 'sedang',
                    ],
                    'pg_complex' => [
                        'options' => json_encode(['A' => '', 'B' => '', 'C' => '', 'D' => '']),
                        'correct_answer' => null,
                        'cognitive_level' => 'L2',
                        'difficulty_level' => 'sedang',
                    ],
                    'true_false' => [
                        'options' => json_encode(['mode' => 'single', 'answer' => 'B']),
                        'correct_answer' => 'B',
                        'cognitive_level' => 'L1',
                        'difficulty_level' => 'sedang',
                    ],
                    'matching' => [
                        'options' => json_encode(['mode' => 'single', 'right_text' => '', 'key' => 'A']),
                        'correct_answer' => 'A',
                        'cognitive_level' => 'L2',
                        'difficulty_level' => 'sedang',
                    ],
                    'short_answer' => [
                        'options' => null,
                        'correct_answer' => null,
                        'cognitive_level' => 'L1',
                        'difficulty_level' => 'sedang',
                    ],
                    'essay' => [
                        'options' => null,
                        'correct_answer' => null,
                        'cognitive_level' => 'L3',
                        'difficulty_level' => 'sukar',
                    ],
                ];

                $orderedTypes = ExamPackage::resolveOrderedTypes(
                    $validated['custom_order'] ?? null,
                    array_keys($typeConfigs)
                );

                foreach ($orderedTypes as $qType) {
                    $cfg = $typeConfigs[$qType];
                    for ($k = 0; $k < $resolvedCounts[$qType]; $k++) {
                        $newQuestions[] = [
                            'exam_package_id' => $package->id,
                            'question_number' => $qNum++,
                            'question_type' => $qType,
                            'question_text' => null,
                            'options' => $cfg['options'],
                            'correct_answer' => $cfg['correct_answer'],
                            'score_weight' => $resolvedPoints[$qType],
                            'cognitive_level' => $cfg['cognitive_level'],
                            'difficulty_level' => $cfg['difficulty_level'],
                            'telaah_status' => 'layak',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
            } else {
                for ($i = $existingCount + 1; $i <= $package->total_questions; $i++) {
                    $qType = 'pg';
                    $scoreWeight = 1.00;
                    $options = json_encode(['A' => '', 'B' => '', 'C' => '', 'D' => '']);
                    $correctAnswer = null;

                    // Terapkan otomatisasi struktur tipe soal jika Preset Standar MTs (45 Butir) dipilih
                    if ($compositionPreset === 'standard_mts_45' && $package->total_questions == 45) {
                        if ($i <= 20) {
                            // No 1-20: PG Tunggal (bobot 1)
                            $qType = 'pg';
                            $scoreWeight = 1.00;
                            $options = json_encode(['A' => '', 'B' => '', 'C' => '', 'D' => '']);
                            $correctAnswer = null;
                        } elseif ($i <= 30) {
                            // No 21-30: PG Kompleks (bobot 3)
                            $qType = 'pg_complex';
                            $scoreWeight = 3.00;
                            $options = json_encode(['A' => '', 'B' => '', 'C' => '', 'D' => '']);
                            $correctAnswer = null;
                        } elseif ($i <= 35) {
                            // No 31-35: Benar / Salah (bobot 2)
                            $qType = 'true_false';
                            $scoreWeight = 2.00;
                            $options = json_encode(['mode' => 'single', 'answer' => 'B']);
                            $correctAnswer = 'B';
                        } elseif ($i <= 40) {
                            // No 36-40: Menjodohkan (bobot 3)
                            $qType = 'matching';
                            $scoreWeight = 3.00;
                            $options = json_encode(['mode' => 'single', 'right_text' => '', 'key' => 'A']);
                            $correctAnswer = 'A';
                        } else {
                            // No 41-45: Uraian / Essay (bobot 5)
                            $qType = 'essay';
                            $scoreWeight = 5.00;
                            $options = null;
                            $correctAnswer = null;
                        }
                    }

                    $newQuestions[] = [
                        'exam_package_id' => $package->id,
                        'question_number' => $i,
                        'question_type' => $qType,
                        'question_text' => null,
                        'options' => $options,
                        'correct_answer' => $correctAnswer,
                        'score_weight' => $scoreWeight,
                        'cognitive_level' => 'L1',
                        'difficulty_level' => 'sedang',
                        'telaah_status' => 'layak',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if (!empty($newQuestions)) {
                ExamQuestion::insert($newQuestions);
            }
        }

        // Penyaluran otomatis Master Global ke Menu Koreksi (pecah per kelas, global 1 paket, atau bank saja)
        if (!empty($validated['target_grade']) && ExamPackage::hasSplitColumns()) {
            $correctionMode = $validated['correction_mode'] ?? 'global_single';
            $selectedClassIds = array_values(array_unique(array_map('intval', $validated['correction_class_ids'] ?? [])));
            if ($correctionMode === 'split_selected' && !empty($selectedClassIds)) {
                app(\App\Services\ExamPackageSplitService::class)->splitMasterToClasses(
                    $package,
                    $selectedClassIds,
                    [],
                    false,
                    true
                );
            } elseif ($correctionMode === 'none') {
                $package->update(['package_scope' => 'bank_only']);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Paket soal berhasil dibuat. Silakan input butir soal & kisi-kisi.',
            'data' => $package->fresh(['classRoom', 'subject', 'academicYear'])
        ], 201);
    }

    /**
     * Show package detail with questions.
     */
    public function show(Request $request, $id)
    {
        $package = ExamPackage::with([
            'classRoom',
            'subject',
            'academicYear',
            'teacher.user',
            'reviewedBy',
            'questions' => function ($q) {
                $q->orderBy('question_number', 'asc');
            }
        ])->findOrFail($id);

        $this->authorizePackageAccess($request, $package);

        return response()->json([
            'status' => 'success',
            'data' => $package
        ]);
    }

    /**
     * Update package metadata.
     */
    public function update(Request $request, $id)
    {
        $package = ExamPackage::findOrFail($id);
        $this->authorizePackageAccess($request, $package);

        $validated = $request->validate([
            'class_room_id' => 'sometimes|required|exists:classes,id',
            'subject_id' => 'sometimes|required|exists:subjects,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'title' => 'sometimes|required|string|max:255',
            'exam_type' => 'sometimes|required|string|in:uh,sts,sas,pat,am,quiz',
            'semester' => 'sometimes|required|string|in:ganjil,genap',
            'total_questions' => 'sometimes|required|integer|min:1|max:100',
            'kkm' => 'nullable|numeric|min:0|max:100',
            'pg_weight' => 'nullable|numeric|min:0|max:100',
            'essay_weight' => 'nullable|numeric|min:0|max:100',
            'academic_phase' => 'nullable|string|max:30',
            'curriculum_type' => 'nullable|string|in:merdeka,k13',
            'description' => 'nullable|string|max:1000',
            'execution_date' => 'nullable|string|max:60',
            'target_grade' => 'nullable|string|max:10',
        ]);

        if ($resp = $this->rejectIfExamTypeLocked($request, $package->exam_type)) {
            return $resp;
        }
        if (!empty($validated['exam_type']) && ($resp = $this->rejectIfExamTypeLocked($request, $validated['exam_type']))) {
            return $resp;
        }

        $package->update($validated);

        // Adjust questions count if total_questions increased
        $currentCount = $package->questions()->count();
        if ($package->total_questions > $currentCount) {
            $newQuestions = [];
            for ($i = $currentCount + 1; $i <= $package->total_questions; $i++) {
                $newQuestions[] = [
                    'exam_package_id' => $package->id,
                    'question_number' => $i,
                    'question_type' => 'pg',
                    'question_text' => null,
                    'options' => json_encode(['A' => '', 'B' => '', 'C' => '', 'D' => '']),
                    'correct_answer' => null,
                    'score_weight' => 1.00,
                    'cognitive_level' => 'L1',
                    'difficulty_level' => 'sedang',
                    'telaah_status' => 'layak',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            ExamQuestion::insert($newQuestions);
        }

        app(\App\Services\ExamPackageSplitService::class)->syncMasterToChildren($package);

        return response()->json([
            'status' => 'success',
            'message' => 'Informasi paket soal berhasil diperbarui.',
            'data' => $package->fresh(['classRoom', 'subject', 'academicYear'])
        ]);
    }

    /**
     * Delete exam package.
     */
    public function destroy(Request $request, $id)
    {
        $package = ExamPackage::findOrFail($id);
        $this->authorizePackageAccess($request, $package);

        if ($resp = $this->rejectIfExamTypeLocked($request, $package->exam_type)) {
            return $resp;
        }

        if ($package->status_kurikulum === 'approved') {
            return response()->json([
                'status' => 'error',
                'message' => 'Paket soal yang telah disetujui kurikulum tidak dapat dihapus.'
            ], 422);
        }

        if (ExamPackage::hasSplitColumns()) {
            $hasChildSubmissions = $package->correctionChildren()
                ->whereHas('submissions')
                ->exists();
            if ($hasChildSubmissions) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Paket soal ini sudah memiliki data jawaban/koreksi siswa di Menu Koreksi sehingga tidak dapat dihapus.'
                ], 422);
            }
            $package->correctionChildren()->delete();
        }

        $package->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Paket soal berhasil dihapus.'
        ]);
    }

    /**
     * Save / bulk update questions with full kisi-kisi and keys.
     */
    public function saveQuestions(Request $request, $id)
    {
        $package = ExamPackage::findOrFail($id);
        $this->authorizePackageAccess($request, $package);

        if ($resp = $this->rejectIfExamTypeLocked($request, $package->exam_type)) {
            return $resp;
        }

        $validated = $request->validate([
            'questions' => 'required|array|min:1',
            'questions.*.id' => 'nullable|integer',
            'questions.*.question_number' => 'required|integer|min:1|max:100',
            'questions.*.question_type' => 'required|string|in:pg,essay,pg_complex,true_false,matching,short_answer',
            'questions.*.question_text' => 'nullable|string',
            'questions.*.question_image' => 'nullable|string|max:255',
            'questions.*.image_position' => 'nullable|string|in:below,right,left,above',
            'questions.*.image_height' => 'nullable|integer|min:25|max:300',
            'questions.*.options' => 'nullable',
            'questions.*.correct_answer' => 'nullable|string|max:2000',
            'questions.*.score_weight' => 'nullable|numeric|min:0.01',
            'questions.*.material' => 'nullable|string|max:255',
            'questions.*.basic_competency' => 'nullable|string|max:500',
            'questions.*.indicator' => 'nullable|string|max:1000',
            'questions.*.cognitive_level' => 'nullable|string|in:L1,L2,L3',
            'questions.*.difficulty_level' => 'nullable|string|in:mudah,sedang,sukar',
            'questions.*.rubric' => 'nullable|string',
            'questions.*.telaah_materi' => 'nullable|array',
            'questions.*.telaah_konstruksi' => 'nullable|array',
            'questions.*.telaah_bahasa' => 'nullable|array',
            'questions.*.telaah_status' => 'nullable|string|in:layak,revisi,tolak',
            'questions.*.telaah_notes' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            foreach ($validated['questions'] as $qData) {
                // Default options structure if PG
                $options = $qData['options'] ?? null;
                if ($qData['question_type'] === 'pg' && empty($options)) {
                    $options = ['A' => '', 'B' => '', 'C' => '', 'D' => ''];
                }

                ExamQuestion::updateOrCreate(
                    [
                        'exam_package_id' => $package->id,
                        'question_number' => $qData['question_number'],
                    ],
                    [
                        'question_type' => $qData['question_type'],
                        'question_text' => $qData['question_text'] ?? null,
                        'question_image' => $qData['question_image'] ?? null,
                        'image_position' => $qData['image_position'] ?? 'below',
                        'image_height' => isset($qData['image_height']) ? intval($qData['image_height']) : null,
                        'options' => $options,
                        'correct_answer' => !empty($qData['correct_answer'])
                            ? (in_array($qData['question_type'], ['essay', 'short_answer']) ? trim($qData['correct_answer']) : trim(strtoupper($qData['correct_answer'])))
                            : null,
                        'score_weight' => $qData['score_weight'] ?? 1.00,
                        'material' => $qData['material'] ?? null,
                        'basic_competency' => $qData['basic_competency'] ?? null,
                        'indicator' => $qData['indicator'] ?? null,
                        'cognitive_level' => $qData['cognitive_level'] ?? 'L1',
                        'difficulty_level' => $qData['difficulty_level'] ?? 'sedang',
                        'rubric' => $qData['rubric'] ?? null,
                        'telaah_materi' => $qData['telaah_materi'] ?? [
                            'sesuai_indikator' => true,
                            'materi_sesuai_fase' => true,
                            'kunci_hanya_satu' => true,
                            'pilihan_homogen' => true,
                        ],
                        'telaah_konstruksi' => $qData['telaah_konstruksi'] ?? [
                            'pokok_soal_tegas' => true,
                            'bebas_petunjuk_kunci' => true,
                            'bebas_negatif_ganda' => true,
                            'panjang_opsi_relatif_sama' => true,
                        ],
                        'telaah_bahasa' => $qData['telaah_bahasa'] ?? [
                            'bahasa_baku_eyd' => true,
                            'komunikatif_mudah_dipahami' => true,
                            'bebas_sara_dan_bias' => true,
                        ],
                        'telaah_status' => $qData['telaah_status'] ?? 'layak',
                        'telaah_notes' => $qData['telaah_notes'] ?? null,
                    ]
                );
            }

            // Sync total_questions count and auto-recalculate objective : essay weight ratio
            $maxNumber = max(array_column($validated['questions'], 'question_number'));
            $objPoints = 0;
            $essayPoints = 0;
            foreach ($validated['questions'] as $q) {
                $weight = floatval($q['score_weight'] ?? 1.0);
                if (($q['question_type'] ?? '') === 'essay') {
                    $essayPoints += $weight;
                } else {
                    $objPoints += $weight;
                }
            }
            $sumPoints = $objPoints + $essayPoints;
            $updateData = [];
            if ($maxNumber > $package->total_questions) {
                $updateData['total_questions'] = $maxNumber;
            }
            if ($sumPoints > 0) {
                $updateData['pg_weight'] = round(($objPoints / $sumPoints) * 100, 2);
                $updateData['essay_weight'] = round(($essayPoints / $sumPoints) * 100, 2);
            }
            if (!empty($updateData)) {
                $package->update($updateData);
            }

            app(\App\Services\ExamPackageSplitService::class)->syncMasterToChildren($package);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Butir soal dan kisi-kisi berhasil disimpan.',
                'data' => $package->questions()->orderBy('question_number')->get()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan soal: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Upload question stimulus image / diagram.
     */
    public function uploadImage(Request $request, $id)
    {
        $package = ExamPackage::findOrFail($id);
        $this->authorizePackageAccess($request, $package);

        if ($resp = $this->rejectIfExamTypeLocked($request, $package->exam_type)) {
            return $resp;
        }

        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:5120'
        ]);

        $file = $request->file('image');
        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png'));
        if (!in_array($ext, ['jpeg', 'jpg', 'png', 'webp', 'gif'], true)) {
            $ext = 'png';
        }
        $filename = 'soal_' . $package->id . '_' . time() . '_' . Str::random(8) . '.' . $ext;
        $path = $file->storeAs('exam-questions', $filename, 'public');

        return response()->json([
            'status' => 'success',
            'message' => 'Gambar berhasil diunggah.',
            'url' => Storage::url($path),
            'filename' => $path
        ]);
    }

    /**
     * Download an image from a pasted HTTPS URL (e.g. Google Docs clipboard HTML) and store locally.
     */
    public function uploadImageFromUrl(Request $request, $id)
    {
        $package = ExamPackage::findOrFail($id);
        $this->authorizePackageAccess($request, $package);

        if ($resp = $this->rejectIfExamTypeLocked($request, $package->exam_type)) {
            return $resp;
        }

        $validated = $request->validate([
            'url' => 'required|url|max:2048',
        ]);

        $currentUrl = trim((string) $validated['url']);
        $maxBytes = 5242880; // 5 MB
        $response = null;

        try {
            for ($hop = 0; $hop < 3; $hop++) {
                $target = $this->resolveSafePublicHttpsUrl($currentUrl);
                if ($target === null) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'URL gambar tidak diizinkan atau bukan HTTPS publik yang valid.',
                    ], 422);
                }

                $curlOpts = [
                    'allow_redirects' => false,
                ];
                if (defined('CURLOPT_RESOLVE')) {
                    $curlOpts['curl'] = [
                        CURLOPT_RESOLVE => ["{$target['host']}:{$target['port']}:{$target['ip']}"],
                    ];
                }

                $res = Http::timeout(10)
                    ->withHeaders([
                        'Accept' => 'image/*',
                        'User-Agent' => 'SIAKADMTS-ExamImporter/1.0',
                    ])
                    ->withOptions($curlOpts)
                    ->get($currentUrl);

                $status = $res->status();
                if (in_array($status, [301, 302, 303, 307, 308], true)) {
                    $location = trim((string) $res->header('Location'));
                    if ($location === '') {
                        break;
                    }
                    if (str_starts_with($location, '//')) {
                        $location = 'https:' . $location;
                    }
                    $currentUrl = $location;
                    continue;
                }

                $response = $res;
                break;
            }

            if (!$response || !$response->successful()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Gambar dari URL tidak dapat diunduh (mungkin memerlukan login atau sudah kedaluwarsa).',
                ], 422);
            }

            $contentLength = intval($response->header('Content-Length') ?? 0);
            if ($contentLength > $maxBytes) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Ukuran gambar melebihi batas 5 MB.',
                ], 422);
            }

            $bytes = $response->body();
            if ($bytes === '' || strlen($bytes) > $maxBytes) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Isi gambar kosong atau melebihi batas 5 MB.',
                ], 422);
            }

            $imgInfo = @getimagesizefromstring($bytes);
            $mimeMap = [
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_GIF => 'gif',
                IMAGETYPE_WEBP => 'webp',
            ];
            $imgType = is_array($imgInfo) ? ($imgInfo[2] ?? null) : null;
            if (!$imgType || !isset($mimeMap[$imgType])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Konten URL bukan file gambar yang didukung (JPG, PNG, GIF, WEBP).',
                ], 422);
            }

            $ext = $mimeMap[$imgType];
            $filename = 'soal_' . $package->id . '_' . time() . '_' . Str::random(10) . '.' . $ext;
            $path = 'exam-questions/' . $filename;
            Storage::disk('public')->put($path, $bytes);

            return response()->json([
                'status' => 'success',
                'message' => 'Gambar berhasil diunduh dan disimpan.',
                'url' => Storage::url($path),
                'filename' => $path,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengunduh gambar dari URL.',
            ], 422);
        }
    }

    /**
     * Validate that a URL uses public HTTPS and resolves only to non-private, non-reserved IP addresses.
     */
    private function resolveSafePublicHttpsUrl(string $url): ?array
    {
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return null;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        $port = isset($parts['port']) ? intval($parts['port']) : 443;

        if ($scheme !== 'https' || $host === '' || isset($parts['user']) || isset($parts['pass']) || $port !== 443) {
            return null;
        }
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return null;
        }

        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $rec) {
                    if (!empty($rec['ip'])) {
                        $ips[] = $rec['ip'];
                    } elseif (!empty($rec['ipv6'])) {
                        $ips[] = $rec['ipv6'];
                    }
                }
            }
            if (empty($ips)) {
                $v4List = @gethostbynamel($host);
                if (is_array($v4List)) {
                    $ips = array_merge($ips, $v4List);
                }
            }
        }

        $ips = array_values(array_unique(array_filter($ips)));
        if (empty($ips)) {
            return null;
        }

        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return null;
            }
        }

        return [
            'host' => $host,
            'port' => $port,
            'ip' => $ips[0],
        ];
    }

    /**
     * Submit exam package to Kurikulum for review.
     */
    public function submitToKurikulum(Request $request, $id)
    {
        $package = ExamPackage::with('questions')->findOrFail($id);
        $this->authorizePackageAccess($request, $package);

        if ($resp = $this->rejectIfExamTypeLocked($request, $package->exam_type)) {
            return $resp;
        }

        $questionsCount = $package->questions->count();
        if ($questionsCount === 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Belum ada butir soal yang diisi pada paket ini.'
            ], 422);
        }

        // Validate basic readiness
        $missingKeys = [];
        $missingIndicators = [];
        foreach ($package->questions as $q) {
            if (in_array($q->question_type, ['pg', 'pg_complex', 'true_false', 'matching', 'short_answer']) && empty($q->correct_answer)) {
                $missingKeys[] = $q->question_number;
            }
            if (empty($q->indicator)) {
                $missingIndicators[] = $q->question_number;
            }
        }

        if (!empty($missingKeys)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kunci jawaban belum diisi pada soal nomor: ' . implode(', ', array_slice($missingKeys, 0, 10)) . (count($missingKeys) > 10 ? ' dst.' : ''),
            ], 422);
        }

        $package->update([
            'status_kurikulum' => 'submitted',
            'status' => 'active',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Paket soal berhasil diajukan ke Tim Kurikulum untuk ditelaah dan diverifikasi.',
            'data' => $package->fresh()
        ]);
    }

    /**
     * Download Excel template for question & kisi-kisi bulk import.
     */
    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Soal & Kisi-Kisi');

        // Header Title
        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', 'TEMPLATE INPUT SOAL & KISI-KISI - MTs AL-HASANAH');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('064E3B'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:L2');
        $sheet->setCellValue('A2', 'Petunjuk: Isi nomor, teks soal, opsi jawaban A-D, kunci (A/B/C/D), materi pokok, indikator, level kognitif (L1/L2/L3), dan kesukaran (mudah/sedang/sukar). Jangan ubah baris header!');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('4B5563'));
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Columns definition
        $headers = [
            'A4' => ['No', 6],
            'B4' => ['Tipe Soal (pg/essay)', 16],
            'C4' => ['Teks Soal / Pertanyaan', 45],
            'D4' => ['Pilihan A', 25],
            'E4' => ['Pilihan B', 25],
            'F4' => ['Pilihan C', 25],
            'G4' => ['Pilihan D', 25],
            'H4' => ['Kunci Jawaban', 14],
            'I4' => ['Materi Pokok', 22],
            'J4' => ['Indikator Soal (Kisi-Kisi)', 35],
            'K4' => ['Level Kognitif (L1/L2/L3)', 18],
            'L4' => ['Kesukaran (mudah/sedang/sukar)', 20],
        ];

        foreach ($headers as $cell => [$title, $width]) {
            $sheet->setCellValue($cell, $title);
            $sheet->getColumnDimension(substr($cell, 0, 1))->setWidth($width);
        }

        // Header Styling
        $headerRange = 'A4:L4';
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '059669'], // Emerald 600
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '047857']],
            ],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(28);

        // Sample Rows
        $sampleData = [
            [
                1, 'pg', 'Hasil dari operasi 25 + 15 x 2 adalah...',
                '55', '80', '65', '70',
                'A', 'Operasi Hitung Campuran',
                'Disajikan operasi hitung campuran bilangan bulat, siswa dapat menentukan hasil perhitungannya dengan benar.',
                'L1', 'mudah'
            ],
            [
                2, 'pg', 'Sebuah segitiga siku-siku memiliki panjang alas 6 cm dan tinggi 8 cm. Berapakah panjang sisi miringnya?',
                '10 cm', '12 cm', '14 cm', '16 cm',
                'A', 'Teorema Pythagoras',
                'Disajikan ukuran alas dan tinggi segitiga siku-siku, siswa dapat menghitung panjang sisi miring menggunakan teorema Pythagoras.',
                'L2', 'sedang'
            ],
            [
                3, 'essay', 'Jelaskan perbedaan antara rukun dan syarat sah dalam ibadah shalat!',
                '', '', '', '',
                'Rukun adalah bagian dari amalan shalat, sedangkan syarat sah adalah hal yang harus dipenuhi sebelum shalat.',
                'Fikih Ibadah',
                'Siswa dapat menganalisis perbedaan rukun dan syarat sah shalat dengan memberikan contoh konkret.',
                'L3', 'sukar'
            ],
        ];

        $rowIdx = 5;
        foreach ($sampleData as $row) {
            $colLetter = 'A';
            foreach ($row as $val) {
                $sheet->setCellValue("{$colLetter}{$rowIdx}", $val);
                $colLetter++;
            }
            // Alignments
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("K{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("L{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$rowIdx}:L{$rowIdx}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $sheet->getRowDimension($rowIdx)->setRowHeight(24);
            $rowIdx++;
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Template_Soal_dan_Kisi_Kisi_' . date('Ymd_His') . '.xlsx';

        return new StreamedResponse(
            function () use ($writer) {
                $writer->save('php://output');
            },
            200,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                'Cache-Control' => 'max-age=0',
            ]
        );
    }

    /**
     * Import questions & kisi-kisi from Excel.
     */
    public function importExcel(Request $request, $id)
    {
        $package = ExamPackage::findOrFail($id);
        $this->authorizePackageAccess($request, $package);

        if ($resp = $this->rejectIfExamTypeLocked($request, $package->exam_type)) {
            return $resp;
        }

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:5120'
        ]);

        $file = $request->file('file');
        $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
        $spreadsheet = $reader->load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        // Starting data row (row 5 in template, index 4)
        $startRow = 4;
        $importedCount = 0;

        DB::beginTransaction();
        try {
            for ($i = $startRow; $i < count($rows); $i++) {
                $row = $rows[$i];
                $qNumber = intval($row[0] ?? 0);
                if ($qNumber <= 0) {
                    continue;
                }

                $type = strtolower(trim($row[1] ?? 'pg'));
                if (!in_array($type, ['pg', 'essay', 'pg_complex'])) {
                    $type = 'pg';
                }

                $text = trim($row[2] ?? '');
                $optA = trim($row[3] ?? '');
                $optB = trim($row[4] ?? '');
                $optC = trim($row[5] ?? '');
                $optD = trim($row[6] ?? '');
                $key = trim(strtoupper($row[7] ?? ''));
                $material = trim($row[8] ?? '');
                $indicator = trim($row[9] ?? '');
                $level = strtoupper(trim($row[10] ?? 'L1'));
                if (!in_array($level, ['L1', 'L2', 'L3'])) {
                    $level = 'L1';
                }
                $diff = strtolower(trim($row[11] ?? 'sedang'));
                if (!in_array($diff, ['mudah', 'sedang', 'sukar'])) {
                    $diff = 'sedang';
                }

                ExamQuestion::updateOrCreate(
                    [
                        'exam_package_id' => $package->id,
                        'question_number' => $qNumber,
                    ],
                    [
                        'question_type' => $type,
                        'question_text' => $text ?: null,
                        'options' => $type === 'pg' ? [
                            'A' => $optA,
                            'B' => $optB,
                            'C' => $optC,
                            'D' => $optD,
                        ] : null,
                        'correct_answer' => $key ?: null,
                        'score_weight' => 1.00,
                        'material' => $material ?: null,
                        'indicator' => $indicator ?: null,
                        'cognitive_level' => $level,
                        'difficulty_level' => $diff,
                        'telaah_status' => 'layak',
                        'telaah_materi' => [
                            'sesuai_indikator' => true,
                            'materi_sesuai_fase' => true,
                            'kunci_hanya_satu' => true,
                            'pilihan_homogen' => true,
                        ],
                        'telaah_konstruksi' => [
                            'pokok_soal_tegas' => true,
                            'bebas_petunjuk_kunci' => true,
                            'bebas_negatif_ganda' => true,
                            'panjang_opsi_relatif_sama' => true,
                        ],
                        'telaah_bahasa' => [
                            'bahasa_baku_eyd' => true,
                            'komunikatif_mudah_dipahami' => true,
                            'bebas_sara_dan_bias' => true,
                        ],
                    ]
                );

                $importedCount++;
            }

            // Sync total_questions count
            $totalActual = $package->questions()->count();
            if ($totalActual > $package->total_questions) {
                $package->update(['total_questions' => $totalActual]);
            }

            app(\App\Services\ExamPackageSplitService::class)->syncMasterToChildren($package);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => "Berhasil mengimpor {$importedCount} butir soal dari Excel.",
                'data' => [
                    'imported_count' => $importedCount,
                    'total_questions' => $package->fresh()->total_questions,
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengimpor file Excel: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download official Word (.docx) Naskah Soal template ready for import.
     */
    public function downloadDocxTemplate(\App\Services\ExamDocxService $docxService)
    {
        $tmpPath = $docxService->createDocxFile(null, true);
        $fileName = 'Template_Naskah_Soal_MTs_' . date('Ymd') . '.docx';

        return response()->download($tmpPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Export an existing ExamPackage to Word (.docx) using the official Naskah Soal template layout.
     */
    public function exportDocx(Request $request, $id, \App\Services\ExamDocxService $docxService)
    {
        $package = ExamPackage::with(['subject', 'classRoom', 'academicYear', 'questions'])->findOrFail($id);
        $this->authorizePackageAccess($request, $package);

        $tmpPath = $docxService->createDocxFile($package, false);
        $slugTitle = preg_replace('/[^a-zA-Z0-9_\-]+/', '_', trim((string) $package->title));
        $fileName = 'Naskah_Soal_' . ($slugTitle ?: ('Paket_' . $package->id)) . '.docx';

        return response()->download($tmpPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Parse an uploaded .docx file OR pasted raw Word/Google Docs text and return structured preview questions.
     */
    public function previewDocxOrTextImport(Request $request, $id, \App\Services\ExamDocxService $docxService)
    {
        $package = ExamPackage::findOrFail($id);
        $this->authorizePackageAccess($request, $package);

        $request->validate([
            'file' => 'nullable|file|mimes:docx|max:10240',
            'raw_text' => 'nullable|string|max:500000',
        ]);

        if (!$request->hasFile('file') && trim((string) $request->input('raw_text', '')) === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'Pilih file Word (.docx) atau tempel teks soal terlebih dahulu.'
            ], 422);
        }

        try {
            if ($request->hasFile('file')) {
                $parsed = $docxService->parseDocx($request->file('file')->getRealPath());
            } else {
                $parsed = $docxService->parsePlainText((string) $request->input('raw_text'));
            }

            if (empty($parsed['questions'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tidak ada butir soal bernomor yang dapat dikenali. Pastikan format diawali nomor (contoh: 1. Teks soal...) dan opsi A. B. C. D.'
                ], 422);
            }

            // Inherit initial score weights (and genuine pre-set answer keys, e.g. from Koreksi) from this package
            $existingQuestions = $package->questions()->orderBy('question_number')->get();
            $existingByNumber = $existingQuestions->keyBy('question_number');
            $packageTypeWeights = [];
            foreach ($existingQuestions as $eq) {
                $wt = floatval($eq->score_weight);
                if ($wt > 0 && !isset($packageTypeWeights[$eq->question_type])) {
                    $packageTypeWeights[$eq->question_type] = round($wt, 2);
                }
            }
            $hasSubmissions = $package->submissions()->exists();

            foreach ($parsed['questions'] as &$qItem) {
                $num = intval($qItem['question_number'] ?? 0);
                $qType = $qItem['question_type'] ?? 'pg';
                $matchedExisting = $existingByNumber->get($num);

                if (empty($qItem['weight_explicit'])) {
                    if ($matchedExisting && $matchedExisting->question_type === $qType && floatval($matchedExisting->score_weight) > 0) {
                        $qItem['score_weight'] = round(floatval($matchedExisting->score_weight), 2);
                    } elseif (isset($packageTypeWeights[$qType])) {
                        $qItem['score_weight'] = $packageTypeWeights[$qType];
                    }
                }
                unset($qItem['weight_explicit']);

                if (empty($qItem['correct_answer']) && $matchedExisting && $matchedExisting->question_type === $qType && !empty($matchedExisting->correct_answer)) {
                    $isBankPlaceholder = !$hasSubmissions
                        && empty($matchedExisting->question_text)
                        && is_array($matchedExisting->options)
                        && (
                            ($qType === 'true_false' && $matchedExisting->correct_answer === 'B') ||
                            ($qType === 'matching' && $matchedExisting->correct_answer === 'A')
                        );
                    if (!$isBankPlaceholder) {
                        $qItem['correct_answer'] = $matchedExisting->correct_answer;
                    }
                }
            }
            unset($qItem);

            return response()->json([
                'status' => 'success',
                'data' => $parsed,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal membaca dokumen naskah soal: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Save confirmed batch-imported questions (from .docx or bulk Word paste) into the ExamPackage.
     */
    public function commitImportedQuestions(Request $request, $id)
    {
        $package = ExamPackage::findOrFail($id);
        $this->authorizePackageAccess($request, $package);

        if ($resp = $this->rejectIfExamTypeLocked($request, $package->exam_type)) {
            return $resp;
        }

        $validated = $request->validate([
            'mode' => 'required|in:merge,replace',
            'questions' => 'required|array|min:1|max:200',
            'questions.*.question_number' => 'required|integer|min:1|max:200',
            'questions.*.question_type' => 'required|in:pg,pg_complex,true_false,agree_disagree,matching,short_answer,essay',
            'questions.*.question_text' => 'nullable|string',
            'questions.*.question_image' => 'nullable|string|max:500',
            'questions.*.image_position' => 'nullable|string|in:below,right,left,above',
            'questions.*.image_height' => 'nullable|integer|min:25|max:300',
            'questions.*.options' => 'nullable|array',
            'questions.*.correct_answer' => 'nullable|string|max:5000',
            'questions.*.score_weight' => 'nullable|numeric|min:0.01|max:100',
            'questions.*.material' => 'nullable|string|max:500',
            'questions.*.basic_competency' => 'nullable|string|max:500',
            'questions.*.indicator' => 'nullable|string|max:1000',
            'questions.*.cognitive_level' => 'nullable|string|in:L1,L2,L3',
            'questions.*.difficulty_level' => 'nullable|string|in:mudah,sedang,sukar',
        ]);

        DB::beginTransaction();
        try {
            $importedNumbers = [];
            foreach ($validated['questions'] as $item) {
                $qNum = intval($item['question_number']);
                $qType = $item['question_type'];
                $importedNumbers[] = $qNum;

                ExamQuestion::updateOrCreate(
                    [
                        'exam_package_id' => $package->id,
                        'question_number' => $qNum,
                    ],
                    [
                        'question_type' => $qType,
                        'question_text' => $item['question_text'] ?? null,
                        'question_image' => $item['question_image'] ?? null,
                        'image_position' => $item['image_position'] ?? 'below',
                        'image_height' => isset($item['image_height']) ? intval($item['image_height']) : null,
                        'options' => $item['options'] ?? null,
                        'correct_answer' => $item['correct_answer'] ?? null,
                        'score_weight' => floatval($item['score_weight'] ?? 1.00),
                        'material' => $item['material'] ?? null,
                        'basic_competency' => $item['basic_competency'] ?? null,
                        'indicator' => $item['indicator'] ?? null,
                        'cognitive_level' => $item['cognitive_level'] ?? ($qType === 'essay' ? 'L3' : 'L1'),
                        'difficulty_level' => $item['difficulty_level'] ?? ($qType === 'essay' ? 'sukar' : 'sedang'),
                        'telaah_status' => 'layak',
                        'telaah_materi' => [
                            'sesuai_indikator' => true,
                            'materi_sesuai_fase' => true,
                            'kunci_hanya_satu' => true,
                            'pilihan_homogen' => true,
                        ],
                        'telaah_konstruksi' => [
                            'pokok_soal_tegas' => true,
                            'bebas_petunjuk_kunci' => true,
                            'bebas_negatif_ganda' => true,
                            'panjang_opsi_relatif_sama' => true,
                        ],
                        'telaah_bahasa' => [
                            'bahasa_baku_eyd' => true,
                            'komunikatif_mudah_dipahami' => true,
                            'bebas_sara_dan_bias' => true,
                        ],
                    ]
                );
            }

            if ($validated['mode'] === 'replace' && !empty($importedNumbers)) {
                ExamQuestion::where('exam_package_id', $package->id)
                    ->whereNotIn('question_number', $importedNumbers)
                    ->delete();
            }

            // Recompute package total_questions & weights from saved questions
            $allQuestions = $package->questions()->orderBy('question_number')->get();
            $objPoints = 0.0;
            $essayPoints = 0.0;
            foreach ($allQuestions as $qRow) {
                $w = floatval($qRow->score_weight ?? 1.0);
                if ($qRow->question_type === 'essay') {
                    $essayPoints += $w;
                } else {
                    $objPoints += $w;
                }
            }
            $sumPoints = $objPoints + $essayPoints;
            $updatePkg = ['total_questions' => $allQuestions->count()];
            if ($sumPoints > 0) {
                $updatePkg['pg_weight'] = round(($objPoints / $sumPoints) * 100, 2);
                $updatePkg['essay_weight'] = round(($essayPoints / $sumPoints) * 100, 2);
            }
            $package->update($updatePkg);

            app(\App\Services\ExamPackageSplitService::class)->syncMasterToChildren($package);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Berhasil memasukkan ' . count($importedNumbers) . ' butir soal ke paket soal.',
                'data' => [
                    'package' => $package->fresh(['classRoom', 'subject', 'academicYear']),
                    'questions' => $allQuestions,
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan soal hasil import: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check if user is allowed to modify the package.
     */
    private function authorizePackageAccess(Request $request, ExamPackage $package)
    {
        $user = $request->user();
        if (in_array($user->role, ['admin', 'operator', 'kurikulum', 'kepala_sekolah'])) {
            return;
        }

        $teacher = $this->getTeacher($request);
        if (!$teacher || $package->teacher_id !== $teacher->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah paket soal guru lain.');
        }
    }
}
