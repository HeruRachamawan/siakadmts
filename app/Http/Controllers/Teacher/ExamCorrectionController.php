<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ExamPackage;
use App\Models\ExamQuestion;
use App\Models\ExamSubmission;
use App\Models\Grade;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamCorrectionController extends Controller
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
     * Get metadata options (all classes, teacher subjects, active academic year, settings).
     */
    public function options(Request $request)
    {
        $teacher = $this->getTeacher($request);

        // Get all classes with students count (accounting for both regular and lokal classes)
        $classes = \App\Models\ClassRoom::withCount('students')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get()
            ->map(function ($c) {
                $name = trim($c->name);
                $lower = strtolower($name);
                $isClass9A = in_array($name, ['9A', '9a', '9-A', '9-a']) || in_array($lower, ['kelas 9a', 'kelas 9-a', 'ix-a', 'ix a']);
                $isClass9B = in_array($name, ['9B', '9b', '9-B', '9-b']) || in_array($lower, ['kelas 9b', 'kelas 9-b', 'ix-b', 'ix b']);
                $isLokalTingkat = $c->isLokalTingkatBucket();
                $isLokal = $isLokalTingkat ||
                    $isClass9A || $isClass9B ||
                    str_contains($lower, 'lokal') || str_starts_with($lower, 'l-') || str_starts_with($lower, 'lok-');

                $resolvedCount = $c->resolvedStudentsCount();

                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'grade_level' => $c->grade_level,
                    'students_count' => $isLokalTingkat ? $resolvedCount : $c->students_count,
                    'lokal_students_count' => $resolvedCount,
                    'is_lokal' => $isLokal,
                ];
            });

        $activeYear = AcademicYear::where('is_active', true)->first()
            ?? AcademicYear::orderBy('id', 'desc')->first();
        $activeYearId = $activeYear?->id;

        $isPrivileged = Teacher::isPrivilegedRequest($request);

        // Get subjects: teacher's assigned subjects for regular teachers, or all subjects for staff/unassigned
        $subjects = Teacher::subjectsForOptions($teacher, $isPrivileged);

        $subjects->load(['gradeKkms' => function ($q) use ($activeYearId) {
            $q->orderByRaw('CASE WHEN academic_year_id = ? THEN 1 WHEN academic_year_id IS NULL THEN 2 ELSE 3 END', [$activeYearId ?? 0]);
        }]);

        $subjects->transform(function ($sbj) use ($activeYearId) {
            $kkmMap = [];
            // Sort by priority so that activeYearId overwrites null, or null overwrites other years
            foreach ($sbj->gradeKkms as $gk) {
                $lvl = (string)$gk->grade_level;
                // If not set yet, or if current $gk belongs to activeYearId, set it
                if (!isset($kkmMap[$lvl]) || $gk->academic_year_id == $activeYearId) {
                    $kkmMap[$lvl] = floatval($gk->kkm);
                }
            }
            $sbj->grade_kkms = $kkmMap;
            return $sbj;
        });

        // Settings
        $rawSettings = \App\Models\Setting::where('key', 'exam_correction_settings')->value('value');
        $settings = $rawSettings ? json_decode($rawSettings, true) : null;
        $policy = ExamPackage::getAssessmentPolicy();

        return response()->json([
            'status' => 'success',
            'data' => [
                'classes' => $classes,
                'subjects' => $subjects,
                'active_academic_year' => $activeYear,
                'settings' => $settings,
                'locked_exam_types' => $policy['locked_exam_types'],
                'active_exam_type' => $policy['active_exam_type'],
            ]
        ]);
    }

    /**
     * List all exam packages created by teacher or assigned to classes.
     */
    public function index(Request $request)
    {
        $teacher = $this->getTeacher($request);
        $user = $request->user();

        $query = ExamPackage::with(['classRoom', 'subject', 'academicYear', 'teacher'])
            ->withCount([
                'questions',
                'submissions as submissions_count' => fn($q) => $q->meaningful(),
            ]);

        if (ExamPackage::hasSplitColumns()) {
            $query->where('package_scope', '!=', 'bank_only');
        }

        if ($teacher && $user->role !== 'admin' && $user->role !== 'super_admin') {
            $query->where('teacher_id', $teacher->id);
        }

        if ($request->filled('class_room_id')) {
            $filterCls = \App\Models\ClassRoom::find($request->class_room_id);
            $query->where(function ($q) use ($request, $filterCls) {
                $q->where('class_room_id', $request->class_room_id);
                if ($filterCls && $filterCls->grade_level) {
                    $q->orWhere('target_grade', (string)$filterCls->grade_level);
                }
            });
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }
        if ($request->filled('exam_type')) {
            $query->where('exam_type', $request->exam_type);
        }

        $sortBy = $request->get('sort_by', 'oldest');
        if ($sortBy === 'newest') {
            $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        } elseif ($sortBy === 'class') {
            $query->leftJoin('classes', 'exam_packages.class_room_id', '=', 'classes.id')
                ->select('exam_packages.*')
                ->orderBy('classes.grade_level', 'asc')
                ->orderBy('classes.name', 'asc')
                ->orderBy('exam_packages.created_at', 'asc');
        } else {
            // Default: oldest (input terlama dibuat berada di atas)
            $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');
        }

        $exams = $query->paginate($request->get('per_page', 25));

        $activeYear = AcademicYear::where('is_active', true)->first()
            ?? AcademicYear::orderBy('id', 'desc')->first();

        $collection = $exams->getCollection();
        $examIds = $collection->pluck('id')->all();
        $submissionStats = empty($examIds)
            ? collect()
            : ExamSubmission::whereIn('exam_package_id', $examIds)
                ->meaningful()
                ->selectRaw('exam_package_id, COUNT(*) as total_students, ROUND(AVG(total_score), 2) as avg_score, SUM(CASE WHEN is_passed = 1 THEN 1 ELSE 0 END) as passed_count')
                ->groupBy('exam_package_id')
                ->get()
                ->keyBy('exam_package_id');

        $expectedByClass = [];
        $expectedByGrade = [];

        // Append average score, passed count, and expected class student count
        $collection->transform(function ($exam) use ($activeYear, $submissionStats, &$expectedByClass, &$expectedByGrade) {
            if (!$exam->academicYear && $activeYear) {
                $exam->setRelation('academicYear', $activeYear);
                if (!$exam->academic_year_id) {
                    $exam->academic_year_id = $activeYear->id;
                    $exam->saveQuietly();
                }
            }

            $stat = $submissionStats->get($exam->id);
            $exam->submissions_count = $stat ? (int) $stat->total_students : 0;
            $exam->avg_score = $stat ? round((float) $stat->avg_score, 2) : 0;
            $exam->passed_count = $stat ? (int) $stat->passed_count : 0;

            if (!empty($exam->target_grade)) {
                $grade = (string) $exam->target_grade;
                if (!array_key_exists($grade, $expectedByGrade)) {
                    $gradeClassIds = \App\Models\ClassRoom::where('grade_level', $grade)->pluck('id');
                    $expectedByGrade[$grade] = $gradeClassIds->isEmpty()
                        ? 0
                        : Student::where(function ($q) {
                            $q->whereNull('status')
                                ->orWhereNotIn('status', ['lulus', 'mutasi', 'keluar', 'alumni', 'nonaktif', 'inactive']);
                        })->where(function ($q) use ($gradeClassIds) {
                            $q->whereIn('class_id', $gradeClassIds)
                                ->orWhereIn('lokal_class_id', $gradeClassIds);
                        })->count();
                }
                $exam->expected_students_count = $expectedByGrade[$grade];
            } elseif ($exam->classRoom) {
                $classId = (int) $exam->class_room_id;
                if (!array_key_exists($classId, $expectedByClass)) {
                    $expectedByClass[$classId] = $exam->classRoom->resolvedStudentsCount(true);
                }
                $exam->expected_students_count = $expectedByClass[$classId];
            } else {
                $exam->expected_students_count = 0;
            }

            return $exam;
        });

        return response()->json([
            'status' => 'success',
            'data' => $exams
        ]);
    }

    /**
     * List Global Bank Soal packages available to be pulled into Menu Koreksi per-rombel.
     */
    public function globalBankPackages(Request $request)
    {
        $teacher = $this->getTeacher($request);
        $splitService = app(\App\Services\ExamPackageSplitService::class);

        $query = ExamPackage::with([
                'subject:id,name',
                'academicYear:id,name,is_active',
                'teacher',
                'teacher.user:id,name',
            ])
            ->withCount(['questions']);

        if (ExamPackage::hasSplitColumns()) {
            $query->where('package_scope', '!=', 'correction_only')
                  ->with([
                      'correctionChildren:id,source_package_id,class_room_id,teacher_id',
                      'correctionChildren.classRoom:id,name',
                  ]);
        }

        $query->whereNotNull('target_grade')
              ->where('target_grade', '!=', '');

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        $packages = $query->orderByDesc('created_at')->get();

        $gradeClassesCache = [];
        $enriched = $packages->map(function ($pkg) use ($splitService, &$gradeClassesCache, $teacher) {
            $grade = (string) $pkg->target_grade;
            if (!isset($gradeClassesCache[$grade])) {
                $gradeClassesCache[$grade] = $splitService->getGradeClasses($grade)
                    ->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'grade_level' => $c->grade_level])
                    ->values();
            }
            $pkgArr = $pkg->toArray();
            $pkgArr['grade_classes'] = $gradeClassesCache[$grade];
            $pkgArr['teacher_cloned_class_ids'] = $teacher && $pkg->relationLoaded('correctionChildren')
                ? $pkg->correctionChildren->where('teacher_id', $teacher->id)->pluck('class_room_id')->values()
                : [];
            return $pkgArr;
        });

        return response()->json([
            'status' => 'success',
            'data' => $enriched,
        ]);
    }

    /**
     * Pull/clone a Global Bank Soal package into per-class correction package(s) for the current teacher.
     */
    public function cloneFromGlobalBank(Request $request)
    {
        $validated = $request->validate([
            'source_package_id' => 'required|exists:exam_packages,id',
            'class_room_ids' => 'required|array|min:1',
            'class_room_ids.*' => 'exists:classes,id',
        ]);

        if (!ExamPackage::hasSplitColumns()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fitur ini memerlukan migrasi database (php artisan migrate) terlebih dahulu.'
            ], 422);
        }

        $master = ExamPackage::findOrFail($validated['source_package_id']);
        if ($resp = $this->rejectIfExamTypeLocked($request, $master->exam_type)) {
            return $resp;
        }
        $teacher = $this->getTeacher($request);
        $teacherId = $teacher ? $teacher->id : ($request->user()->teacher_id ?? $master->teacher_id);

        $splitService = app(\App\Services\ExamPackageSplitService::class);
        $created = [];
        foreach (array_unique(array_map('intval', $validated['class_room_ids'])) as $classId) {
            $created[] = $splitService->cloneFromGlobalBankForTeacher($master, $classId, (int) $teacherId);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Berhasil menarik paket Bank Soal ke Menu Koreksi untuk ' . count($created) . ' kelas.',
            'data' => $created,
        ], 201);
    }

    /**
     * Split an existing Global ExamPackage into separate per-class correction packages (e.g. 9A, 9B).
     */
    public function splitByClass(Request $request, $id)
    {
        if (!ExamPackage::hasSplitColumns()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fitur ini memerlukan migrasi database (php artisan migrate) terlebih dahulu.'
            ], 422);
        }

        $master = ExamPackage::findOrFail($id);
        if ($resp = $this->rejectIfExamTypeLocked($request, $master->exam_type)) {
            return $resp;
        }
        $user = $request->user();
        $teacher = $this->getTeacher($request);
        $isPrivileged = in_array($user->role, ['admin', 'operator', 'kurikulum', 'kepala_sekolah']);

        if (!$isPrivileged && (!$teacher || $master->teacher_id !== $teacher->id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hanya pembuat paket soal atau Admin/Kurikulum yang dapat memecah paket ini.'
            ], 403);
        }

        if (empty($master->target_grade) && !$request->filled('class_room_ids')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Paket ini bukan paket tingkat Global dan tidak memiliki target kelas pecahan.'
            ], 422);
        }

        $validated = $request->validate([
            'class_room_ids' => 'nullable|array',
            'class_room_ids.*' => 'exists:classes,id',
            'hide_master_from_correction' => 'nullable|boolean',
        ]);

        $splitService = app(\App\Services\ExamPackageSplitService::class);
        $classIds = !empty($validated['class_room_ids'])
            ? array_values(array_unique(array_map('intval', $validated['class_room_ids'])))
            : $splitService->getGradeClasses((string) $master->target_grade)->pluck('id')->all();

        if (empty($classIds)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ditemukan rombel kelas untuk tingkat yang dipilih.'
            ], 422);
        }

        $children = $splitService->splitMasterToClasses(
            $master,
            $classIds,
            [],
            true,
            $request->boolean('hide_master_from_correction', true)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Paket berhasil dipecah menjadi ' . $children->count() . ' paket koreksi per kelas.',
            'data' => $children,
        ]);
    }

    /**
     * Store new exam package and initialize question placeholders.
     */
    public function store(Request $request)
    {
        $teacher = $this->getTeacher($request);
        $validated = $request->validate([
            'class_room_id' => 'required|exists:classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'academic_year_id' => 'nullable|exists:academic_years,id',
            'title' => 'required|string|max:255',
            'exam_type' => 'required|string|in:uh,sts,sas,pat,am,quiz',
            'semester' => 'nullable|string|in:ganjil,genap',
            'total_questions' => 'required|integer|min:1|max:100',
            'pg_count' => 'nullable|integer|min:0|max:100',
            'pg_complex_count' => 'nullable|integer|min:0|max:100',
            'true_false_count' => 'nullable|integer|min:0|max:100',
            'agree_disagree_count' => 'nullable|integer|min:0|max:100',
            'matching_count' => 'nullable|integer|min:0|max:100',
            'short_answer_count' => 'nullable|integer|min:0|max:100',
            'essay_count' => 'nullable|integer|min:0|max:100',
            'pg_point' => 'nullable|numeric|min:0.01|max:100',
            'pg_complex_point' => 'nullable|numeric|min:0.01|max:100',
            'true_false_point' => 'nullable|numeric|min:0.01|max:100',
            'agree_disagree_point' => 'nullable|numeric|min:0.01|max:100',
            'matching_point' => 'nullable|numeric|min:0.01|max:100',
            'short_answer_point' => 'nullable|numeric|min:0.01|max:100',
            'essay_point' => 'nullable|numeric|min:0.01|max:100',
            'essay_scores_per_item' => 'nullable|array',
            'essay_scores_per_item.*' => 'nullable|numeric|min:0.01|max:100',
            'kkm' => 'nullable|numeric|min:0|max:100',
            'pg_weight' => 'nullable|numeric|min:0|max:100',
            'essay_weight' => 'nullable|numeric|min:0|max:100',
            'description' => 'nullable|string',
            'quick_keys' => 'nullable|string', // Optional string of keys: e.g. "ABCDABCDAB..."
            'type_order' => 'nullable|array',
            'type_order.*' => 'nullable|string|in:pg,pg_complex,true_false,agree_disagree,matching,short_answer,essay',
        ]);

        if ($resp = $this->rejectIfExamTypeLocked($request, $validated['exam_type'] ?? null)) {
            return $resp;
        }

        $teacherId = $teacher ? $teacher->id : ($request->user()->teacher_id ?? 1);

        // Fallback academic year if not provided
        if (empty($validated['academic_year_id'])) {
            $activeYear = AcademicYear::where('is_active', true)->first();
            $validated['academic_year_id'] = $activeYear ? $activeYear->id : null;
        }

        $targetClass = \App\Models\ClassRoom::find($validated['class_room_id']);
        $effectiveKkm = \App\Models\SubjectGradeKkm::getEffectiveKkm(
            (int)$validated['subject_id'],
            $targetClass?->grade_level,
            $validated['academic_year_id'] ?? null
        );
        $finalKkm = !empty($validated['kkm']) ? floatval($validated['kkm']) : $effectiveKkm;

        DB::beginTransaction();
        try {
            $createPayload = [
                'teacher_id' => $teacherId,
                'class_room_id' => $validated['class_room_id'],
                'subject_id' => $validated['subject_id'],
                'academic_year_id' => $validated['academic_year_id'],
                'title' => $validated['title'],
                'exam_type' => $validated['exam_type'],
                'semester' => $validated['semester'] ?? 'ganjil',
                'total_questions' => $validated['total_questions'],
                'kkm' => $finalKkm,
                'pg_weight' => $validated['pg_weight'] ?? 70.00,
                'essay_weight' => $validated['essay_weight'] ?? 30.00,
                'status' => 'draft',
                'description' => $validated['description'] ?? null,
            ];
            if (ExamPackage::hasSplitColumns()) {
                // Packages created directly in Menu Koreksi only hold keys/weights (no exam script),
                // so keep them scoped to correction views instead of polluting Kurikulum Review Soal.
                $createPayload['package_scope'] = 'correction_only';
            }

            $exam = ExamPackage::create($createPayload);

            // Build question type sequence based on teacher preferences and custom order:
            $typeCounts = [
                'pg' => intval($validated['pg_count'] ?? 0),
                'pg_complex' => intval($validated['pg_complex_count'] ?? 0),
                'true_false' => intval($validated['true_false_count'] ?? 0),
                'agree_disagree' => intval($validated['agree_disagree_count'] ?? 0),
                'matching' => intval($validated['matching_count'] ?? 0),
                'short_answer' => intval($validated['short_answer_count'] ?? 0),
                'essay' => intval($validated['essay_count'] ?? 0),
            ];
            $orderedTypes = ExamPackage::resolveOrderedTypes(
                $validated['type_order'] ?? null,
                array_keys($typeCounts)
            );

            $typesSequence = [];
            foreach ($orderedTypes as $tKey) {
                for ($k = 0; $k < $typeCounts[$tKey]; $k++) {
                    $typesSequence[] = $tKey;
                }
            }

            // Fallback if no specific breakdown was passed
            if (empty($typesSequence)) {
                for ($k = 1; $k <= $exam->total_questions; $k++) {
                    $typesSequence[] = 'pg';
                }
            }

            $quickKeys = isset($validated['quick_keys']) ? strtoupper(trim(preg_replace('/\s+/', '', $validated['quick_keys']))) : '';
            $quickKeyIndex = 0;
            $essayScoresPerItem = $validated['essay_scores_per_item'] ?? [];
            $essayItemIndex = 0;

            for ($i = 1; $i <= $exam->total_questions; $i++) {
                $qType = $typesSequence[$i - 1] ?? 'pg';
                $key = null;
                if ($qType === 'pg' && $quickKeyIndex < strlen($quickKeys)) {
                    $key = substr($quickKeys, $quickKeyIndex, 1);
                    $quickKeyIndex++;
                }

                // Custom point/bobot per butir soal:
                $point = 1.00;
                if ($qType === 'pg') $point = floatval($validated['pg_point'] ?? 1.00);
                elseif ($qType === 'pg_complex') $point = floatval($validated['pg_complex_point'] ?? 2.00);
                elseif ($qType === 'true_false') $point = floatval($validated['true_false_point'] ?? 1.00);
                elseif ($qType === 'agree_disagree') $point = floatval($validated['agree_disagree_point'] ?? 1.00);
                elseif ($qType === 'matching') $point = floatval($validated['matching_point'] ?? 2.00);
                elseif ($qType === 'short_answer') $point = floatval($validated['short_answer_point'] ?? 2.00);
                elseif ($qType === 'essay') {
                    $customScore = $essayScoresPerItem[$essayItemIndex] ?? null;
                    $point = ($customScore !== null && $customScore !== '' && floatval($customScore) > 0)
                        ? floatval($customScore)
                        : floatval($validated['essay_point'] ?? 10.00);
                    $essayItemIndex++;
                }

                ExamQuestion::create([
                    'exam_package_id' => $exam->id,
                    'question_number' => $i,
                    'question_type' => $qType,
                    'correct_answer' => $key,
                    'score_weight' => $point,
                ]);
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Paket ujian berhasil dibuat!',
                'data' => $exam->load(['classRoom', 'subject', 'questions'])
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal membuat paket ujian: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show exam detail, questions & answer keys, and students list with submissions.
     */
    public function show(Request $request, $id)
    {
        $exam = ExamPackage::with(['classRoom', 'subject', 'academicYear', 'teacher', 'questions'])
            ->findOrFail($id);

        if ($resp = $this->rejectIfExamTypeLocked($request, $exam->exam_type)) {
            return $resp;
        }

        if (!$exam->academicYear) {
            $activeYear = AcademicYear::where('is_active', true)->first()
                ?? AcademicYear::orderBy('id', 'desc')->first();
            if ($activeYear) {
                $exam->setRelation('academicYear', $activeYear);
                if (!$exam->academic_year_id) {
                    $exam->academic_year_id = $activeYear->id;
                    $exam->saveQuietly();
                }
            }
        }

        // Fetch all active students in this exam package (supports target_grade global, lokal, and regular classes)
        $students = $this->resolveExamStudents($exam);

        // Auto-prune legacy empty (0-score, zero-input) submissions so only genuine corrections stay saved
        ExamSubmission::pruneEmptyForExam($exam);

        // Fetch existing meaningful submissions
        $submissions = ExamSubmission::where('exam_package_id', $exam->id)
            ->meaningful()
            ->get()
            ->filter(fn($sub) => $sub->isMeaningful())
            ->keyBy('student_id');

        // Map students with their submission status and answers
        $studentsData = $students->map(function ($student) use ($submissions) {
            $sub = $submissions->get($student->id);
            return [
                'id' => $student->id,
                'nisn' => $student->nisn,
                'nis' => $student->nis,
                'name' => $student->full_name ?? $student->name ?? '-',
                'origin_class_name' => $student->classRoom?->name ?? '-',
                'gender' => $student->gender,
                'submission_id' => $sub ? $sub->id : null,
                'student_answers' => $sub ? $sub->student_answers : [],
                'essay_scores' => $sub ? $sub->essay_scores : [],
                'correct_pg_count' => $sub ? $sub->correct_pg_count : 0,
                'wrong_pg_count' => $sub ? $sub->wrong_pg_count : 0,
                'pg_score' => $sub ? $sub->pg_score : 0,
                'essay_score' => $sub ? $sub->essay_score : 0,
                'total_score' => $sub ? $sub->total_score : 0,
                'remedial_score' => $sub ? $sub->remedial_score : null,
                'is_passed' => $sub ? $sub->is_passed : false,
                'has_submitted' => $sub !== null,
            ];
        });

        // Fetch school profile settings for official printout
        $settings = \App\Models\Setting::pluck('value', 'key')->toArray();
        $principalId = $settings['principal_teacher_id'] ?? null;
        $principal = $principalId ? Teacher::find($principalId) : null;
        $logoUrl = null;
        if (!empty($settings['app_logo'])) {
            $logoPath = ltrim(preg_replace('/^(\/?storage\/)+/', '', $settings['app_logo']), '/');
            $logoUrl = asset('storage/' . $logoPath);
        }

        $schoolProfile = [
            'school_name' => $settings['app_name'] ?? 'MADRASAH TSANAWIYAH AL - HASANAH',
            'school_foundation' => $settings['school_foundation'] ?? 'YAYASAN PENDIDIKAN ISLAM AL-HASANAH',
            'school_tagline' => preg_replace('/^portal\s+/i', '', $settings['app_tagline'] ?? 'Madrasah Tsanawiyah Al - Hasanah Ciomas'),
            'school_address' => $settings['school_address'] ?? 'Jl. Ciapus Sukamakmur No.05, Desa Sukamakmur, Kec. Ciomas, Kab. Bogor, Prov. Jawa Barat 16610',
            'school_phone' => $settings['school_phone'] ?? '081617666017',
            'school_email' => $settings['school_email'] ?? 'mtsalhasanah.ciomas@gmail.com',
            'school_accreditation' => $settings['school_accreditation'] ?? 'TERAKREDITASI A',
            'app_logo' => $settings['app_logo'] ?? null,
            'app_logo_url' => $logoUrl,
            'principal_name' => $principal ? ($principal->full_name ?? $principal->name) : 'Kepala Madrasah',
            'principal_nip' => $principal ? ($principal->nip ?? '-') : '-',
        ];

        return response()->json([
            'status' => 'success',
            'data' => [
                'exam' => $exam,
                'questions' => $exam->questions,
                'students' => $studentsData,
                'school_profile' => $schoolProfile,
            ]
        ]);
    }

    /**
     * Update exam general settings.
     */
    public function update(Request $request, $id)
    {
        $exam = ExamPackage::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'class_room_id' => 'nullable|exists:classes,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'exam_type' => 'required|string|in:uh,sts,sas,pat,am,quiz,asts,asas',
            'semester' => 'nullable|string|in:ganjil,genap',
            'kkm' => 'required|numeric|min:0|max:100',
            'pg_weight' => 'required|numeric|min:0|max:100',
            'essay_weight' => 'required|numeric|min:0|max:100',
            'status' => 'nullable|string|in:draft,active,completed',
            'description' => 'nullable|string',
        ]);

        if (isset($validated['exam_type'])) {
            if ($validated['exam_type'] === 'asts') $validated['exam_type'] = 'sts';
            if ($validated['exam_type'] === 'asas') $validated['exam_type'] = 'sas';
        }

        if ($resp = $this->rejectIfExamTypeLocked($request, $exam->exam_type)) {
            return $resp;
        }
        if (!empty($validated['exam_type']) && ($resp = $this->rejectIfExamTypeLocked($request, $validated['exam_type']))) {
            return $resp;
        }

        $weightsOrKkmChanged = abs(floatval($exam->kkm) - floatval($validated['kkm'])) > 0.001 ||
                               abs(floatval($exam->pg_weight) - floatval($validated['pg_weight'])) > 0.001 ||
                               abs(floatval($exam->essay_weight) - floatval($validated['essay_weight'])) > 0.001;

        $exam->update($validated);

        if ($weightsOrKkmChanged) {
            $this->regradeAllSubmissions($exam);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Informasi paket ujian dan perhitungan nilai berhasil diperbarui!',
            'data' => $exam->fresh(['classRoom', 'subject', 'teacher', 'academicYear'])
        ]);
    }

    /**
     * Delete exam package.
     */
    public function destroy(Request $request, $id)
    {
        $exam = ExamPackage::findOrFail($id);
        if ($resp = $this->rejectIfExamTypeLocked($request, $exam->exam_type)) {
            return $resp;
        }
        $exam->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Paket ujian berhasil dihapus!'
        ]);
    }

    /**
     * Check if student answer matches the correct key based on question type.
     */
    public static function checkAnswerCorrectness(string $type, $studentAns, $correctAns): bool
    {
        if ($correctAns === null || $studentAns === null) {
            return false;
        }

        $cleanStudent = trim((string)$studentAns);
        $cleanCorrect = trim((string)$correctAns);

        if ($cleanStudent === '' || $cleanCorrect === '') {
            return false;
        }

        switch ($type) {
            case 'pg':
            case 'true_false':
            case 'agree_disagree':
                return strtoupper($cleanStudent) === strtoupper($cleanCorrect);

            case 'pg_complex':
                // Normalize multi-select answers e.g. "A, C", "A,C", "AC", "C,A" -> sorted comma string "A,C"
                $normalize = function ($str) {
                    $str = strtoupper($str);
                    if (str_contains($str, ',')) {
                        $parts = array_map('trim', explode(',', $str));
                    } else {
                        $parts = preg_split('//u', preg_replace('/\s+/', '', $str), -1, PREG_SPLIT_NO_EMPTY);
                    }
                    $parts = array_filter($parts, fn($v) => $v !== '');
                    sort($parts);
                    return implode(',', array_unique($parts));
                };
                return $normalize($cleanStudent) === $normalize($cleanCorrect);

            case 'matching':
                // Normalize pairs: e.g. "1-A, 2-B" or "1A,2B" -> sorted comma string
                $normalizePairs = function ($str) {
                    $str = strtoupper(preg_replace('/\s+/', '', $str));
                    $str = str_replace(['-', ':', ';'], '', $str);
                    $items = array_filter(explode(',', $str), fn($v) => $v !== '');
                    sort($items);
                    return implode(',', $items);
                };
                return $normalizePairs($cleanStudent) === $normalizePairs($cleanCorrect);

            case 'short_answer':
                // Case-insensitive, collapsed spaces, supports multiple alternatives separated by | or /
                $studentNorm = strtolower(preg_replace('/\s+/', ' ', $cleanStudent));
                $synonyms = preg_split('/[|\/]/', $cleanCorrect);
                foreach ($synonyms as $syn) {
                    $synNorm = strtolower(trim(preg_replace('/\s+/', ' ', $syn)));
                    if ($studentNorm === $synNorm) {
                        return true;
                    }
                }
                return false;

            case 'essay':
                return false;

            default:
                return strtoupper($cleanStudent) === strtoupper($cleanCorrect);
        }
    }

    /**
     * Save/Update answer keys and weights.
     */
    public function saveKeys(Request $request, $id)
    {
        $exam = ExamPackage::with('questions')->findOrFail($id);
        if ($resp = $this->rejectIfExamTypeLocked($request, $exam->exam_type)) {
            return $resp;
        }

        $request->validate([
            'questions' => 'nullable|array',
            'quick_keys' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            if ($request->filled('quick_keys')) {
                $rawKeys = strtoupper(trim(preg_replace('/\s+/', '', $request->quick_keys)));
                $len = strlen($rawKeys);
                
                foreach ($exam->questions as $q) {
                    if ($q->question_number <= $len) {
                        $q->correct_answer = substr($rawKeys, $q->question_number - 1, 1);
                        $q->save();
                    }
                }
            } elseif ($request->has('questions')) {
                $incomingNumbers = [];
                foreach ($request->questions as $item) {
                    $qNum = intval($item['question_number'] ?? 0);
                    if ($qNum <= 0) continue;
                    $incomingNumbers[] = $qNum;

                    $qType = $item['question_type'] ?? 'pg';
                    $correct = isset($item['correct_answer']) ? trim($item['correct_answer']) : null;
                    if ($correct !== null && in_array($qType, ['pg', 'true_false', 'agree_disagree', 'pg_complex'])) {
                        $correct = strtoupper($correct);
                    }

                    ExamQuestion::updateOrCreate(
                        [
                            'exam_package_id' => $exam->id,
                            'question_number' => $qNum,
                        ],
                        [
                            'question_type' => $qType,
                            'correct_answer' => $correct,
                            'score_weight' => $item['score_weight'] ?? 1.00,
                        ]
                    );
                }

                // Delete any questions that were removed by the teacher
                if (!empty($incomingNumbers)) {
                    ExamQuestion::where('exam_package_id', $exam->id)
                        ->whereNotIn('question_number', $incomingNumbers)
                        ->delete();

                    $exam->total_questions = count($incomingNumbers);
                    $exam->save();
                }

                // Optionally synchronize pg_weight & essay_weight to match sum of per-question score_weight
                if ($request->boolean('sync_weights_from_questions')) {
                    $freshQuestions = $exam->questions()->get();
                    $objPoints = $freshQuestions->where('question_type', '!=', 'essay')->sum(fn($q) => floatval($q->score_weight ?: 1));
                    $essayPoints = $freshQuestions->where('question_type', '===', 'essay')->sum(fn($q) => floatval($q->score_weight ?: 1));
                    $totalPoints = $objPoints + $essayPoints;
                    if ($totalPoints > 0) {
                        $pgPct = round(($objPoints / $totalPoints) * 100, 2);
                        $exam->pg_weight = $pgPct;
                        $exam->essay_weight = round(100 - $pgPct, 2);
                        $exam->save();
                    }
                }
            }

            // Automatically re-grade existing submissions with updated keys
            $this->regradeAllSubmissions($exam);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Kunci jawaban berhasil disimpan & nilai diperbarui otomatis!',
                'data' => $exam->fresh(['questions'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan kunci jawaban: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Fast Auto-Grading for single or multiple students.
     */
    public function gradeSubmissions(Request $request, $id)
    {
        $exam = ExamPackage::with('questions')->findOrFail($id);
        if ($resp = $this->rejectIfExamTypeLocked($request, $exam->exam_type)) {
            return $resp;
        }

        $request->validate([
            'submissions' => 'required|array',
            'submissions.*.student_id' => 'required|exists:students,id',
            'submissions.*.answers' => 'nullable', // Array or String (e.g. "ABCD...")
            'submissions.*.essay_scores' => 'nullable|array',
            'submissions.*.remedial_score' => 'nullable|numeric|min:0|max:100',
        ]);

        $questions = $exam->questions->keyBy('question_number');
        $pgQuestions = $questions->filter(fn($q) => $q->question_type !== 'essay');
        $essayQuestions = $questions->filter(fn($q) => $q->question_type === 'essay');

        $totalPgWeight = $pgQuestions->sum('score_weight') ?: 1;
        $totalEssayMaxPoints = $essayQuestions->sum('score_weight') ?: 1;

        $results = [];
        $skippedEmptyCount = 0;
        $cleanedEmptyCount = 0;

        DB::beginTransaction();
        try {
            foreach ($request->submissions as $subData) {
                $studentId = $subData['student_id'];
                $answersInput = $subData['answers'] ?? [];
                $rawEssayInput = is_array($subData['essay_scores'] ?? null) ? $subData['essay_scores'] : [];
                $remedialScore = (isset($subData['remedial_score']) && $subData['remedial_score'] !== '' && $subData['remedial_score'] !== null)
                    ? floatval($subData['remedial_score'])
                    : null;

                // Normalize answers if passed as quick string (e.g. "ABCDA...") or array
                $answers = [];
                if (is_string($answersInput)) {
                    $cleanStr = strtoupper(trim(preg_replace('/\s+/', '', $answersInput)));
                    for ($i = 0; $i < strlen($cleanStr); $i++) {
                        $char = substr($cleanStr, $i, 1);
                        if ($char !== '') {
                            $answers[(string)($i + 1)] = $char;
                        }
                    }
                } elseif (is_array($answersInput)) {
                    foreach ($answersInput as $k => $v) {
                        $cleanedVal = is_string($v) ? trim($v) : $v;
                        if ($cleanedVal !== null && $cleanedVal !== '') {
                            $answers[(string)$k] = $cleanedVal;
                        }
                    }
                }

                // Keep only numeric non-empty manual scores (0 is a valid manual score)
                $essayScoresInput = [];
                foreach ($rawEssayInput as $k => $v) {
                    if ($v !== null && $v !== '' && is_numeric($v)) {
                        $essayScoresInput[(string)$k] = floatval($v);
                    }
                }

                // Skip completely empty students so they stay "Belum Dikoreksi" (never stored as fake 0)
                if (!ExamSubmission::hasMeaningfulData($answers, $essayScoresInput, $remedialScore)) {
                    $deletedRows = ExamSubmission::where('exam_package_id', $exam->id)
                        ->where('student_id', $studentId)
                        ->delete();
                    if ($deletedRows > 0) {
                        \App\Models\AstsSubjectScore::where('exam_package_id', $exam->id)
                            ->where('student_id', $studentId)
                            ->delete();
                        $cleanedEmptyCount++;
                    } else {
                        $skippedEmptyCount++;
                    }
                    continue;
                }

                // Grade Objective questions (pg, pg_complex, true_false, agree_disagree, matching, short_answer)
                $correctPgCount = 0;
                $wrongPgCount = 0;
                $earnedPgPoints = 0;

                foreach ($pgQuestions as $num => $q) {
                    $studentAns = $answers[(string)$num] ?? null;
                    $correctAns = $q->correct_answer;

                    if (in_array($q->question_type, ['short_answer', 'matching'])) {
                        $eScore = $essayScoresInput[(string)$num] ?? null;
                        if ($eScore !== null && $eScore !== '') {
                            $val = min(max(0, floatval($eScore)), $q->score_weight);
                            $earnedPgPoints += $val;
                            if ($val >= $q->score_weight) {
                                $correctPgCount++;
                            } else {
                                $wrongPgCount++;
                            }
                            continue;
                        }
                    }

                    if ($correctAns !== null && $studentAns !== null && self::checkAnswerCorrectness($q->question_type, $studentAns, $correctAns)) {
                        $correctPgCount++;
                        $earnedPgPoints += $q->score_weight;
                    } else {
                        $wrongPgCount++;
                    }
                }

                // PG Score out of 100
                $pgScore = $pgQuestions->count() > 0 ? round(($earnedPgPoints / $totalPgWeight) * 100, 2) : 100;

                // Essay Score out of 100
                $earnedEssayPoints = 0;
                if ($essayQuestions->count() > 0) {
                    foreach ($essayQuestions as $num => $q) {
                        $score = floatval($essayScoresInput[(string)$num] ?? 0);
                        $earnedEssayPoints += min($score, $q->score_weight);
                    }
                    $essayScore = round(($earnedEssayPoints / $totalEssayMaxPoints) * 100, 2);
                } else {
                    $essayScore = 0;
                }

                // Total Blended Score
                if ($essayQuestions->count() > 0 && $exam->essay_weight > 0) {
                    $pgPortion = ($pgScore * ($exam->pg_weight / 100));
                    $essayPortion = ($essayScore * ($exam->essay_weight / 100));
                    $totalScore = round($pgPortion + $essayPortion, 2);
                } else {
                    $totalScore = $pgScore;
                }

                // Jika nilai asli ujian ($totalScore) sudah tuntas >= KKM dan lebih tinggi dari remedialScore lama, otomatis naikkan remedialScore
                if ($totalScore >= $exam->kkm && $remedialScore !== null && $totalScore > $remedialScore) {
                    $remedialScore = $totalScore;
                }

                $isPassed = ($totalScore >= $exam->kkm) || ($remedialScore !== null && $remedialScore >= $exam->kkm);

                // Save or update submission
                $submission = ExamSubmission::updateOrCreate(
                    [
                        'exam_package_id' => $exam->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'student_answers' => $answers,
                        'essay_scores' => $essayScoresInput,
                        'correct_pg_count' => $correctPgCount,
                        'wrong_pg_count' => $wrongPgCount,
                        'pg_score' => $pgScore,
                        'essay_score' => $essayScore,
                        'total_score' => $totalScore,
                        'remedial_score' => $remedialScore,
                        'is_passed' => $isPassed,
                    ]
                );

                $results[] = $submission;
            }

            // Sync exam status with actual meaningful submissions
            $hasStoredSubmissions = $exam->submissions()->meaningful()->exists();
            if ($hasStoredSubmissions && $exam->status === 'draft') {
                $exam->update(['status' => 'completed']);
            } elseif (!$hasStoredSubmissions && $exam->status === 'completed') {
                $exam->update(['status' => 'draft']);
            }

            DB::commit();

            $message = count($results) > 0
                ? 'Koreksi instan berhasil diproses untuk ' . count($results) . ' siswa!'
                : 'Pembaruan data koreksi berhasil diproses!';
            if ($cleanedEmptyCount > 0) {
                $message .= " ({$cleanedEmptyCount} siswa tanpa jawaban dikembalikan ke Belum Dikoreksi.)";
            } elseif ($skippedEmptyCount > 0) {
                $message .= " ({$skippedEmptyCount} siswa yang masih kosong dilewati.)";
            }

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => $results,
                'cleaned_empty_count' => $cleanedEmptyCount,
                'skipped_empty_count' => $skippedEmptyCount,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memproses koreksi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reset / clear single student exam submission.
     */
    public function resetStudentSubmission(Request $request, $id, $studentId)
    {
        $exam = ExamPackage::findOrFail($id);
        if ($resp = $this->rejectIfExamTypeLocked($request, $exam->exam_type)) {
            return $resp;
        }
        ExamSubmission::where('exam_package_id', $exam->id)
            ->where('student_id', $studentId)
            ->delete();

        // Bersihkan juga nilai di tabel rapor ASTS jika sebelumnya sudah pernah ditarik/disinkron
        \App\Models\AstsSubjectScore::where('exam_package_id', $exam->id)
            ->where('student_id', $studentId)
            ->delete();

        if ($exam->submissions()->count() === 0 && $exam->status === 'completed') {
            $exam->update(['status' => 'draft']);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Koreksi siswa berhasil dikosongkan/direset!'
        ]);
    }

    /**
     * Reset / clear all student submissions for an exam package.
     */
    public function resetAllSubmissions(Request $request, $id)
    {
        $exam = ExamPackage::findOrFail($id);
        if ($resp = $this->rejectIfExamTypeLocked($request, $exam->exam_type)) {
            return $resp;
        }
        ExamSubmission::where('exam_package_id', $exam->id)->delete();

        // Bersihkan juga seluruh nilai di tabel rapor ASTS untuk ujian ini jika sebelumnya pernah ditarik
        \App\Models\AstsSubjectScore::where('exam_package_id', $exam->id)->delete();

        if ($exam->status === 'completed') {
            $exam->update(['status' => 'draft']);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Semua koreksi ujian berhasil dikosongkan!'
        ]);
    }

    /**
     * Item Analysis (Analisis Butir Soal, Tingkat Kesukaran & Daya Pembeda).
     */
    public function analysis($id)
    {
        $exam = ExamPackage::with(['questions', 'classRoom', 'subject', 'teacher'])->findOrFail($id);
        $submissions = ExamSubmission::with('student')
            ->where('exam_package_id', $exam->id)
            ->meaningful()
            ->get()
            ->filter(fn($sub) => $sub->isMeaningful())
            ->values();

        $totalSubmissions = $submissions->count();
        if ($totalSubmissions === 0) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'exam' => $exam,
                    'summary' => [
                        'total_students' => 0,
                        'avg_score' => 0,
                        'max_score' => 0,
                        'min_score' => 0,
                        'passed_count' => 0,
                        'remedial_count' => 0,
                        'pass_percentage' => 0,
                    ],
                    'questions_analysis' => []
                ]
            ]);
        }

        // Summary Statistics
        $avgScore = round($submissions->avg('total_score'), 2);
        $maxScore = $submissions->max('total_score');
        $minScore = $submissions->min('total_score');
        $passedCount = $submissions->where('is_passed', true)->count();
        $remedialCount = $totalSubmissions - $passedCount;
        $passPercentage = round(($passedCount / $totalSubmissions) * 100, 1);

        // Sort submissions for upper 27% and lower 27% groups (Daya Pembeda)
        $sortedSubs = $submissions->sortByDesc('total_score')->values();
        $groupSize = max(1, (int)round($totalSubmissions * 0.27));
        $upperGroup = $sortedSubs->take($groupSize);
        $lowerGroup = $sortedSubs->slice(-$groupSize);

        $questionsAnalysis = [];

        foreach ($exam->questions as $q) {
            $qNum = (string)$q->question_number;
            $correctAns = $q->correct_answer;
            $correctCount = 0;
            $optionCounts = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'E' => 0, 'OTHER' => 0];

            foreach ($submissions as $sub) {
                $ans = $sub->student_answers[$qNum] ?? null;
                $eScore = $sub->essay_scores[$qNum] ?? null;

                if ($ans) {
                    if (isset($optionCounts[$ans])) {
                        $optionCounts[$ans]++;
                    } else {
                        $optionCounts['OTHER']++;
                    }
                }

                if (in_array($q->question_type, ['short_answer', 'matching'])) {
                    if ($eScore !== null && $eScore !== '') {
                        if (floatval($eScore) >= $q->score_weight) {
                            $correctCount++;
                        }
                    } elseif ($correctAns !== null && $ans !== null && self::checkAnswerCorrectness($q->question_type, $ans, $correctAns)) {
                        $correctCount++;
                    }
                } elseif ($q->question_type === 'essay') {
                    if ($eScore !== null && $eScore !== '' && floatval($eScore) > 0) {
                        $correctCount += (floatval($eScore) / max(1, $q->score_weight));
                    }
                } else {
                    if ($correctAns !== null && $ans !== null && self::checkAnswerCorrectness($q->question_type, $ans, $correctAns)) {
                        $correctCount++;
                    }
                }
            }

            // Difficulty Index (Tingkat Kesukaran P = B / N)
            $difficultyIndex = round($correctCount / $totalSubmissions, 2);
            $difficultyCategory = 'Sedang';
            if ($difficultyIndex < 0.30) {
                $difficultyCategory = 'Sukar / Sulit';
            } elseif ($difficultyIndex > 0.70) {
                $difficultyCategory = 'Mudah';
            }

            // Discrimination Index (Daya Pembeda D = (Ba - Bb) / n)
            $upperCorrect = 0;
            foreach ($upperGroup as $uSub) {
                $uAns = $uSub->student_answers[$qNum] ?? null;
                $uEScore = $uSub->essay_scores[$qNum] ?? null;

                if (in_array($q->question_type, ['short_answer', 'matching'])) {
                    if ($uEScore !== null && $uEScore !== '') {
                        if (floatval($uEScore) >= $q->score_weight) $upperCorrect++;
                    } elseif ($correctAns !== null && $uAns !== null && self::checkAnswerCorrectness($q->question_type, $uAns, $correctAns)) {
                        $upperCorrect++;
                    }
                } elseif ($q->question_type === 'essay') {
                    if ($uEScore !== null && $uEScore !== '' && floatval($uEScore) > 0) {
                        $upperCorrect += (floatval($uEScore) / max(1, $q->score_weight));
                    }
                } else {
                    if ($correctAns !== null && $uAns !== null && self::checkAnswerCorrectness($q->question_type, $uAns, $correctAns)) {
                        $upperCorrect++;
                    }
                }
            }

            $lowerCorrect = 0;
            foreach ($lowerGroup as $lSub) {
                $lAns = $lSub->student_answers[$qNum] ?? null;
                $lEScore = $lSub->essay_scores[$qNum] ?? null;

                if (in_array($q->question_type, ['short_answer', 'matching'])) {
                    if ($lEScore !== null && $lEScore !== '') {
                        if (floatval($lEScore) >= $q->score_weight) $lowerCorrect++;
                    } elseif ($correctAns !== null && $lAns !== null && self::checkAnswerCorrectness($q->question_type, $lAns, $correctAns)) {
                        $lowerCorrect++;
                    }
                } elseif ($q->question_type === 'essay') {
                    if ($lEScore !== null && $lEScore !== '' && floatval($lEScore) > 0) {
                        $lowerCorrect += (floatval($lEScore) / max(1, $q->score_weight));
                    }
                } else {
                    if ($correctAns !== null && $lAns !== null && self::checkAnswerCorrectness($q->question_type, $lAns, $correctAns)) {
                        $lowerCorrect++;
                    }
                }
            }

            $discriminationIndex = round(($upperCorrect - $lowerCorrect) / $groupSize, 2);
            $discriminationCategory = 'Cukup';
            if ($discriminationIndex >= 0.40) {
                $discriminationCategory = 'Sangat Baik';
            } elseif ($discriminationIndex >= 0.30) {
                $discriminationCategory = 'Baik';
            } elseif ($discriminationIndex >= 0.20) {
                $discriminationCategory = 'Cukup';
            } else {
                $discriminationCategory = 'Jelek / Perlu Direvisi';
            }

            $questionsAnalysis[] = [
                'question_number' => $q->question_number,
                'question_type' => $q->question_type,
                'correct_answer' => $correctAns,
                'correct_count' => $correctCount,
                'wrong_count' => $totalSubmissions - $correctCount,
                'difficulty_index' => $difficultyIndex,
                'difficulty_category' => $difficultyCategory,
                'discrimination_index' => $discriminationIndex,
                'discrimination_category' => $discriminationCategory,
                'options' => $optionCounts,
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'exam' => $exam,
                'summary' => [
                    'total_students' => $totalSubmissions,
                    'avg_score' => $avgScore,
                    'max_score' => $maxScore,
                    'min_score' => $minScore,
                    'passed_count' => $passedCount,
                    'remedial_count' => $remedialCount,
                    'pass_percentage' => $passPercentage,
                ],
                'questions_analysis' => $questionsAnalysis,
            ]
        ]);
    }

    /**
     * 1-Click Sync exam scores to Grades table.
     */
    public function syncToGrades(Request $request, $id)
    {
        $exam = ExamPackage::findOrFail($id);
        if ($resp = $this->rejectIfExamTypeLocked($request, $exam->exam_type)) {
            return $resp;
        }
        $submissions = ExamSubmission::where('exam_package_id', $exam->id)
            ->meaningful()
            ->get()
            ->filter(fn($sub) => $sub->isMeaningful());

        if ($submissions->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Belum ada data nilai siswa untuk disinkronkan.'
            ], 422);
        }

        $targetField = 'score_assignment';
        if ($exam->exam_type === 'sts' || $exam->exam_type === 'uts') {
            $targetField = 'score_uts';
        } elseif ($exam->exam_type === 'sas' || $exam->exam_type === 'uas' || $exam->exam_type === 'pat' || $exam->exam_type === 'am') {
            $targetField = 'score_uas';
        }

        DB::beginTransaction();
        try {
            $syncedCount = 0;
            foreach ($submissions as $sub) {
                $effectiveScore = ($sub->remedial_score !== null && $sub->remedial_score !== '') ? floatval($sub->remedial_score) : floatval($sub->total_score);
                $grade = Grade::firstOrNew([
                    'student_id' => $sub->student_id,
                    'subject_id' => $exam->subject_id,
                    'academic_year_id' => $exam->academic_year_id,
                ]);

                $grade->{$targetField} = $effectiveScore;
                $grade->save();
                $syncedCount++;
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => "Berhasil menyinkronkan {$syncedCount} nilai ke Buku Nilai ({$targetField})!"
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyinkronkan nilai: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Resolve all students participating in an exam package (supports target_grade global, lokal, and regular classes).
     */
    private function resolveExamStudents(ExamPackage $exam)
    {
        $targetClass = $exam->classRoom;
        $isLokalClass = false;
        if ($targetClass) {
            $name = trim($targetClass->name);
            $lower = strtolower($name);
            $isClass9A = in_array($name, ['9A', '9a', '9-A', '9-a']) || in_array($lower, ['kelas 9a', 'kelas 9-a', 'ix-a', 'ix a']);
            $isClass9B = in_array($name, ['9B', '9b', '9-B', '9-b']) || in_array($lower, ['kelas 9b', 'kelas 9-b', 'ix-b', 'ix b']);
            $isLokalClass = in_array($name, ['7', '8']) || in_array($lower, ['kelas 7', 'kelas 8']) ||
                $isClass9A || $isClass9B ||
                str_contains($lower, 'lokal') || str_starts_with($lower, 'l-') || str_starts_with($lower, 'lok-');
        }

        if ($exam->target_grade) {
            $classIds = \App\Models\ClassRoom::where('grade_level', $exam->target_grade)->pluck('id');
            return Student::with('classRoom')
                ->where(function ($q) use ($classIds) {
                    $q->whereIn('class_id', $classIds)
                      ->orWhereIn('lokal_class_id', $classIds);
                })
                ->orderBy('class_id', 'asc')
                ->orderBy('full_name', 'asc')
                ->get();
        }

        if ($isLokalClass && $targetClass) {
            return $targetClass->resolvedStudentsQuery()
                ->with('classRoom')
                ->orderBy('class_id', 'asc')
                ->orderBy('full_name', 'asc')
                ->get();
        }

        return Student::with('classRoom')
            ->where('class_id', $exam->class_room_id)
            ->orderBy('full_name', 'asc')
            ->get();
    }

    /**
     * Download Excel template or export scores.
     */
    public function exportExcel(Request $request, $id)
    {
        $exam = ExamPackage::with(['questions', 'classRoom', 'subject'])->findOrFail($id);
        $students = $this->resolveExamStudents($exam);

        if ($request->filled('rombel') && $request->rombel !== 'all') {
            $targetRombel = trim((string) $request->rombel);
            $students = $students->filter(fn($s) => ($s->classRoom?->name ?? '-') === $targetRombel)->values();
        }

        $submissions = ExamSubmission::where('exam_package_id', $exam->id)
            ->meaningful()
            ->get()
            ->filter(fn($sub) => $sub->isMeaningful())
            ->keyBy('student_id');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Nilai Ujian');

        // Headers
        $headers = ['No', 'NISN', 'NIS', 'Nama Siswa', 'Kelas', 'L/P'];
        foreach ($exam->questions as $q) {
            $headers[] = 'No ' . $q->question_number;
        }
        $headers[] = 'Jml Benar';
        $headers[] = 'Jml Salah';
        $headers[] = 'Nilai Ujian';
        $headers[] = 'Nilai Remedial';
        $headers[] = 'Nilai Akhir';
        $headers[] = 'Status';

        $sheet->fromArray([$headers], null, 'A1');

        // Style Header
        $lastCol = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$lastCol}1")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF0D9488'); // Teal header
        $sheet->getStyle("A1:{$lastCol}1")->getFont()->getColor()->setARGB('FFFFFFFF');

        // Rows
        $rowNum = 2;
        $no = 1;
        foreach ($students as $student) {
            $sub = $submissions->get($student->id);
            $rowData = [
                $no++,
                $student->nisn,
                $student->nis,
                $student->full_name ?? $student->name ?? '-',
                $student->classRoom?->name ?? '-',
                $student->gender,
            ];

            foreach ($exam->questions as $q) {
                $rowData[] = $sub ? ($sub->student_answers[(string)$q->question_number] ?? '') : '';
            }

            $hasRemedial = $sub && $sub->remedial_score !== null && $sub->remedial_score !== '';
            $finalScore = $hasRemedial ? $sub->remedial_score : ($sub ? $sub->total_score : 0);

            $statusText = 'BELUM INPUT';
            if ($sub) {
                if ($hasRemedial && $sub->remedial_score >= $exam->kkm) {
                    $statusText = 'TUNTAS (REMEDIAL)';
                } elseif ($sub->is_passed) {
                    $statusText = 'TUNTAS';
                } else {
                    $statusText = 'REMEDIAL';
                }
            }

            $rowData[] = $sub ? $sub->correct_pg_count : 0;
            $rowData[] = $sub ? $sub->wrong_pg_count : 0;
            $rowData[] = $sub ? $sub->total_score : 0;
            $rowData[] = $hasRemedial ? $sub->remedial_score : '-';
            $rowData[] = $finalScore;
            $rowData[] = $statusText;

            $sheet->fromArray([$rowData], null, "A{$rowNum}");
            $rowNum++;
        }

        foreach ($sheet->getColumnIterator() as $col) {
            $sheet->getColumnDimension($col->getColumnIndex())->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Rekap_Ujian_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $exam->title) . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Regrade all submissions for an exam.
     */
    private function regradeAllSubmissions(ExamPackage $exam)
    {
        $exam->refresh();
        $exam->load('questions');

        $submissions = ExamSubmission::where('exam_package_id', $exam->id)
            ->meaningful()
            ->get()
            ->filter(fn($sub) => $sub->isMeaningful());
        if ($submissions->isEmpty()) return;

        $questions = $exam->questions->keyBy('question_number');
        $pgQuestions = $questions->filter(fn($q) => $q->question_type !== 'essay');
        $essayQuestions = $questions->filter(fn($q) => $q->question_type === 'essay');

        $totalPgWeight = $pgQuestions->sum('score_weight') ?: 1;
        $totalEssayMaxPoints = $essayQuestions->sum('score_weight') ?: 1;

        foreach ($submissions as $sub) {
            $answers = $sub->student_answers ?? [];
            $essayScoresInput = $sub->essay_scores ?? [];

            $correctPgCount = 0;
            $wrongPgCount = 0;
            $earnedPgPoints = 0;

            foreach ($pgQuestions as $num => $q) {
                $studentAns = $answers[(string)$num] ?? null;
                $correctAns = $q->correct_answer;

                if (in_array($q->question_type, ['short_answer', 'matching'])) {
                    $eScore = $essayScoresInput[(string)$num] ?? null;
                    if ($eScore !== null && $eScore !== '') {
                        $val = min(max(0, floatval($eScore)), $q->score_weight);
                        $earnedPgPoints += $val;
                        if ($val >= $q->score_weight) {
                            $correctPgCount++;
                        } else {
                            $wrongPgCount++;
                        }
                        continue;
                    }
                }

                if ($correctAns !== null && $studentAns !== null && self::checkAnswerCorrectness($q->question_type, $studentAns, $correctAns)) {
                    $correctPgCount++;
                    $earnedPgPoints += $q->score_weight;
                } else {
                    $wrongPgCount++;
                }
            }

            $pgScore = $pgQuestions->count() > 0 ? round(($earnedPgPoints / $totalPgWeight) * 100, 2) : 100;

            $earnedEssayPoints = 0;
            if ($essayQuestions->count() > 0) {
                foreach ($essayQuestions as $num => $q) {
                    $score = floatval($essayScoresInput[(string)$num] ?? 0);
                    $earnedEssayPoints += min($score, $q->score_weight);
                }
                $essayScore = round(($earnedEssayPoints / $totalEssayMaxPoints) * 100, 2);
            } else {
                $essayScore = 0;
            }

            if ($essayQuestions->count() > 0 && $exam->essay_weight > 0) {
                $pgPortion = ($pgScore * ($exam->pg_weight / 100));
                $essayPortion = ($essayScore * ($exam->essay_weight / 100));
                $totalScore = round($pgPortion + $essayPortion, 2);
            } else {
                $totalScore = $pgScore;
            }

            $isPassed = ($totalScore >= $exam->kkm) || ($sub->remedial_score !== null && $sub->remedial_score >= $exam->kkm);

            // Jika nilai ujian asli ($totalScore) naik dan melebihi remedial_score lama, sinkronkan remedial_score
            $updatedRemedial = $sub->remedial_score;
            if ($totalScore >= $exam->kkm && $updatedRemedial !== null && $totalScore > $updatedRemedial) {
                $updatedRemedial = $totalScore;
            }

            $sub->update([
                'correct_pg_count' => $correctPgCount,
                'wrong_pg_count' => $wrongPgCount,
                'pg_score' => $pgScore,
                'essay_score' => $essayScore,
                'total_score' => $totalScore,
                'remedial_score' => $updatedRemedial,
                'is_passed' => $isPassed,
            ]);
        }
    }

    /**
     * Sync final exam correction scores directly to ASTS Report Card.
     */
    public function syncToAsts(Request $request, $id)
    {
        $exam = ExamPackage::with(['classRoom', 'subject'])->findOrFail($id);
        if ($resp = $this->rejectIfExamTypeLocked($request, $exam->exam_type)) {
            return $resp;
        }
        $semester = $request->input('semester', $exam->semester ?? 'ganjil');
        $academicYearId = $request->input('academic_year_id', $exam->academic_year_id);

        if (!$academicYearId) {
            $activeYear = AcademicYear::where('is_active', true)->first();
            $academicYearId = $activeYear?->id ?? AcademicYear::orderBy('id', 'desc')->value('id');
        }

        $submissions = ExamSubmission::where('exam_package_id', $exam->id)
            ->meaningful()
            ->get()
            ->filter(fn($sub) => $sub->isMeaningful());

        if ($submissions->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Belum ada data nilai koreksi pada paket ujian ini untuk disetorkan.'
            ], 422);
        }

        $syncedCount = 0;
        foreach ($submissions as $sub) {
            $finalScore = $sub->remedial_score !== null ? floatval($sub->remedial_score) : floatval($sub->total_score);

            $kkm = floatval($exam->subject?->passing_grade ?: ($exam->kkm ?: 75));
            $predicate = 'D';
            if ($finalScore >= 90) {
                $predicate = 'A';
            } elseif ($finalScore >= 80) {
                $predicate = 'B';
            } elseif ($finalScore >= $kkm) {
                $predicate = 'C';
            }

            $description = $finalScore >= $kkm
                ? 'Menunjukkan penguasaan kompetensi yang tuntas pada asesmen tengah semester.'
                : 'Perlu peningkatan dan pendampingan materi lebih lanjut.';

            \App\Models\AstsSubjectScore::updateOrCreate(
                [
                    'student_id' => $sub->student_id,
                    'subject_id' => $exam->subject_id,
                    'academic_year_id' => $academicYearId,
                    'semester' => $semester,
                ],
                [
                    'score' => $finalScore,
                    'kkm' => $kkm,
                    'predicate' => $predicate,
                    'description' => $description,
                    'exam_package_id' => $exam->id,
                    'synced_at' => now(),
                ]
            );

            $syncedCount++;
        }

        return response()->json([
            'status' => 'success',
            'message' => "Berhasil menyetorkan nilai koreksi jadi ({$syncedCount} siswa) ke Rapor ASTS Semester " . ucfirst($semester) . "!",
            'data' => [
                'synced_count' => $syncedCount,
                'semester' => $semester,
                'subject_name' => $exam->subject?->name,
                'class_name' => $exam->classRoom?->name,
                'synced_at' => now()->toIso8601String(),
            ]
        ]);
    }
}

