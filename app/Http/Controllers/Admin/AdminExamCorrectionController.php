<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\ExamPackage;
use App\Models\ExamSubmission;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\ExamCorrectionReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminExamCorrectionController extends Controller
{
    /**
     * List all exams across all teachers with rich filtering.
     */
    public function index(Request $request)
    {
        $query = ExamPackage::with(['classRoom', 'subject', 'academicYear', 'teacher'])
            ->withCount([
                'questions',
                'submissions as submissions_count' => fn($q) => $q->meaningful(),
            ]);

        if (ExamPackage::hasSplitColumns()) {
            $query->where('package_scope', '!=', 'bank_only');
        }

        if ($request->filled('class_room_id')) {
            $query->where('class_room_id', $request->class_room_id);
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }
        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }
        if ($request->filled('exam_type')) {
            $query->where('exam_type', $request->exam_type);
        }
        if ($request->filled('semester')) {
            $query->where('semester', $request->semester);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhereHas('subject', fn($sq) => $sq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('teacher', fn($tq) => $tq->where('full_name', 'like', "%{$search}%")->orWhere('nip', 'like', "%{$search}%"));
            });
        }

        if ($request->boolean('all') || $request->get('per_page') === 'all' || $request->has('all')) {
            $collection = $query->orderBy('created_at', 'asc')->get();
            $this->enrichExamCollection($collection);

            return response()->json([
                'status' => 'success',
                'data' => $collection
            ]);
        }

        $perPage = min(1000, max(1, (int) $request->get('per_page', 500)));
        $exams = $query->orderBy('created_at', 'asc')->paginate($perPage);
        $this->enrichExamCollection($exams->getCollection());

        return response()->json([
            'status' => 'success',
            'data' => $exams
        ]);
    }

    /**
     * Attach submission metrics and expected class student counts without N+1 queries.
     */
    private function enrichExamCollection($collection): void
    {
        if ($collection->isEmpty()) {
            return;
        }

        $examIds = $collection->pluck('id')->all();
        $submissionStats = ExamSubmission::whereIn('exam_package_id', $examIds)
            ->meaningful()
            ->selectRaw('exam_package_id, COUNT(*) as total_students, ROUND(AVG(total_score), 2) as avg_score, SUM(CASE WHEN is_passed = 1 THEN 1 ELSE 0 END) as passed_count, SUM(CASE WHEN is_passed = 0 THEN 1 ELSE 0 END) as remedial_count')
            ->groupBy('exam_package_id')
            ->get()
            ->keyBy('exam_package_id');

        $expectedByClass = [];
        $expectedByGrade = [];

        $collection->transform(function ($exam) use ($submissionStats, &$expectedByClass, &$expectedByGrade) {
            $stat = $submissionStats->get($exam->id);
            $exam->avg_score = $stat ? round((float) $stat->avg_score, 2) : 0;
            $exam->passed_count = $stat ? (int) $stat->passed_count : 0;
            $exam->remedial_count = $stat ? (int) $stat->remedial_count : 0;
            $exam->total_students = $stat ? (int) $stat->total_students : 0;
            $exam->submissions_count = $exam->total_students;

            if (!empty($exam->target_grade)) {
                $grade = (string) $exam->target_grade;
                if (!array_key_exists($grade, $expectedByGrade)) {
                    $gradeClassIds = ClassRoom::where('grade_level', $grade)->pluck('id');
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
    }

    /**
     * Global Overview & Compliance Statistics for Madrasah.
     */
    public function summary(Request $request)
    {
        $totalExams = ExamPackage::count();
        $totalSubmissions = ExamSubmission::meaningful()->count();
        $avgScore = $totalSubmissions > 0 ? round(ExamSubmission::meaningful()->avg('total_score'), 2) : 0;
        $passedCount = ExamSubmission::meaningful()->where('is_passed', true)->count();
        $passRate = $totalSubmissions > 0 ? round(($passedCount / $totalSubmissions) * 100, 1) : 0;

        // Breakdown by Exam Type
        $byType = ExamPackage::selectRaw('exam_type, count(*) as count')
            ->groupBy('exam_type')
            ->pluck('count', 'exam_type');

        // Teacher Compliance: Teachers who have created at least one exam vs total teachers
        $totalTeachers = Teacher::count();
        $activeExamTeacherIds = ExamPackage::distinct()->pluck('teacher_id')->filter()->toArray();
        $teachersWithExamsCount = count($activeExamTeacherIds);

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_exams' => $totalExams,
                'total_submissions' => $totalSubmissions,
                'avg_score' => $avgScore,
                'passed_count' => $passedCount,
                'remedial_count' => $totalSubmissions - $passedCount,
                'pass_rate' => $passRate,
                'by_type' => $byType,
                'teachers_stats' => [
                    'total_teachers' => $totalTeachers,
                    'active_teachers_count' => $teachersWithExamsCount,
                    'compliance_percentage' => $totalTeachers > 0 ? round(($teachersWithExamsCount / $totalTeachers) * 100, 1) : 0,
                ]
            ]
        ]);
    }

    /**
     * Destroy / Delete an exam package from Admin.
     */
    public function destroy($id)
    {
        $exam = ExamPackage::findOrFail($id);
        $exam->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Paket ujian berhasil dihapus dari sistem oleh Admin!'
        ]);
    }

    /**
     * Export consolidated summary of all exams across the madrasah into Excel.
     */
    public function exportAll(Request $request)
    {
        $exams = ExamPackage::with(['classRoom', 'subject', 'teacher', 'academicYear'])
            ->withCount(['submissions as submissions_count' => fn($q) => $q->meaningful()])
            ->orderBy('created_at', 'desc')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Monitoring Asesmen Madrasah');

        $headers = [
            'No', 'Judul Ujian', 'Mata Pelajaran', 'Kelas', 'Guru Pengampu',
            'Tipe Ujian', 'Semester', 'KKM', 'Jml Soal', 'Jml Siswa Mengikuti',
            'Rata-rata Nilai', 'Siswa Tuntas', 'Siswa Remedial', 'Status'
        ];

        $sheet->fromArray([$headers], null, 'A1');

        $lastCol = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$lastCol}1")->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF1E293B'); // Slate 800
        $sheet->getStyle("A1:{$lastCol}1")->getFont()->getColor()->setARGB('FFFFFFFF');

        $rowNum = 2;
        $no = 1;
        foreach ($exams as $exam) {
            $subs = ExamSubmission::where('exam_package_id', $exam->id)
                ->meaningful()
                ->get()
                ->filter(fn($sub) => $sub->isMeaningful());
            $avg = $subs->count() > 0 ? round($subs->avg('total_score'), 2) : 0;
            $passed = $subs->where('is_passed', true)->count();
            $remedial = $subs->count() - $passed;

            $rowData = [
                $no++,
                $exam->title,
                $exam->subject?->name ?? '-',
                $exam->classRoom?->name ?? '-',
                $exam->teacher?->name ?? '-',
                strtoupper($exam->exam_type),
                ucfirst($exam->semester),
                $exam->kkm,
                $exam->total_questions,
                $subs->count(),
                $avg,
                $passed,
                $remedial,
                strtoupper($exam->status),
            ];

            $sheet->fromArray([$rowData], null, "A{$rowNum}");
            $rowNum++;
        }

        foreach ($sheet->getColumnIterator() as $col) {
            $sheet->getColumnDimension($col->getColumnIndex())->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Monitoring_Asesmen_Madrasah_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function buildMergedSettings(): array
    {
        $defaultSettings = [
            'default_kkm' => 75,
            'default_kkm_7' => 75,
            'default_kkm_8' => 75,
            'default_kkm_9' => 75,
            'default_pg_weight' => 70,
            'default_essay_weight' => 30,
            'default_options_count' => 4, // 4: A-D, 5: A-E
            'is_correction_open' => true,
            'correction_deadline' => null,
            'allow_direct_sync' => true,
            'locked_exam_types' => [],
            'active_exam_type' => '',
        ];

        $raw = \App\Models\Setting::where('key', 'exam_correction_settings')->value('value');
        $saved = $raw ? (json_decode($raw, true) ?: []) : [];
        $settings = array_merge($defaultSettings, $saved);

        // Ensure grade-specific KKM fallbacks to general default_kkm if missing
        if (!isset($saved['default_kkm_7'])) $settings['default_kkm_7'] = $settings['default_kkm'];
        if (!isset($saved['default_kkm_8'])) $settings['default_kkm_8'] = $settings['default_kkm'];
        if (!isset($saved['default_kkm_9'])) $settings['default_kkm_9'] = $settings['default_kkm'];

        $settings['locked_exam_types'] = array_values(array_unique(array_filter(
            is_array($settings['locked_exam_types'] ?? null) ? $settings['locked_exam_types'] : [],
            fn($t) => is_string($t) && in_array($t, ['uh', 'sts', 'sas', 'pat', 'am', 'quiz'], true)
        )));
        $settings['active_exam_type'] = in_array($settings['active_exam_type'] ?? '', ['uh', 'sts', 'sas', 'pat', 'am', 'quiz'], true)
            ? $settings['active_exam_type']
            : '';

        return $settings;
    }

    /**
     * Get exam correction master settings for Super Admin & Kurikulum.
     */
    public function getSettings()
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->buildMergedSettings()
        ]);
    }

    /**
     * Save/Update exam correction master settings.
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'default_kkm' => 'nullable|numeric|min:0|max:100',
            'default_kkm_7' => 'required|numeric|min:0|max:100',
            'default_kkm_8' => 'required|numeric|min:0|max:100',
            'default_kkm_9' => 'required|numeric|min:0|max:100',
            'default_pg_weight' => 'required|numeric|min:0|max:100',
            'default_essay_weight' => 'required|numeric|min:0|max:100',
            'default_options_count' => 'required|integer|in:4,5',
            'is_correction_open' => 'required|boolean',
            'correction_deadline' => 'nullable|string',
            'allow_direct_sync' => 'required|boolean',
            'locked_exam_types' => 'nullable|array',
            'locked_exam_types.*' => 'string|in:uh,sts,sas,pat,am,quiz',
            'active_exam_type' => 'nullable|string|in:uh,sts,sas,pat,am,quiz',
        ]);

        if (empty($validated['default_kkm'])) {
            $validated['default_kkm'] = round(($validated['default_kkm_7'] + $validated['default_kkm_8'] + $validated['default_kkm_9']) / 3, 1);
        }

        $validated['locked_exam_types'] = array_values(array_unique($validated['locked_exam_types'] ?? []));
        $validated['active_exam_type'] = $validated['active_exam_type'] ?? '';

        \App\Models\Setting::updateOrCreate(
            ['key' => 'exam_correction_settings'],
            ['value' => json_encode($validated)]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan modul asesmen & koreksi berhasil disimpan!',
            'data' => $validated
        ]);
    }

    /**
     * Quick toggle lock/unlock for a specific exam_type or update active exam period.
     */
    public function toggleTypeLock(Request $request)
    {
        $validated = $request->validate([
            'exam_type' => 'nullable|string|in:uh,sts,sas,pat,am,quiz',
            'locked' => 'nullable|boolean',
            'active_exam_type' => 'nullable|string|in:uh,sts,sas,pat,am,quiz',
            'update_active' => 'nullable|boolean',
        ]);

        $settings = $this->buildMergedSettings();
        $lockedTypes = $settings['locked_exam_types'] ?? [];

        if (!empty($validated['exam_type'])) {
            $targetType = $validated['exam_type'];
            $currentlyLocked = in_array($targetType, $lockedTypes, true);
            $shouldLock = array_key_exists('locked', $validated) && $validated['locked'] !== null
                ? (bool) $validated['locked']
                : !$currentlyLocked;

            if ($shouldLock && !$currentlyLocked) {
                $lockedTypes[] = $targetType;
            } elseif (!$shouldLock) {
                $lockedTypes = array_values(array_filter($lockedTypes, fn($t) => $t !== $targetType));
            }
            $settings['locked_exam_types'] = array_values(array_unique($lockedTypes));

            // If locking the currently active exam type, clear active_exam_type unless explicitly set
            if ($shouldLock && ($settings['active_exam_type'] ?? '') === $targetType && !$request->boolean('update_active')) {
                $settings['active_exam_type'] = '';
            }
        }

        if ($request->boolean('update_active')) {
            $newActive = $validated['active_exam_type'] ?? '';
            $settings['active_exam_type'] = $newActive;
            // Ensure active exam type is unlocked automatically when chosen as active period
            if ($newActive !== '') {
                $settings['locked_exam_types'] = array_values(array_filter(
                    $settings['locked_exam_types'],
                    fn($t) => $t !== $newActive
                ));
            }
        }

        \App\Models\Setting::updateOrCreate(
            ['key' => 'exam_correction_settings'],
            ['value' => json_encode($settings)]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan kunci periode ujian berhasil diperbarui.',
            'data' => [
                'locked_exam_types' => $settings['locked_exam_types'],
                'active_exam_type' => $settings['active_exam_type'],
            ],
        ]);
    }

    /**
     * Batch JSON payload for Curriculum multi-subject browser printing.
     */
    public function batchData(Request $request, ExamCorrectionReportService $reportService)
    {
        if (!in_array($request->user()?->role, ['kurikulum', 'admin'], true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fitur cetak massal ini hanya tersedia untuk role Kurikulum atau Admin.',
            ], 403);
        }

        $validated = $request->validate([
            'exam_ids' => 'required|array|min:1',
            'exam_ids.*' => 'integer|exists:exam_packages,id',
            'report_types' => 'nullable|array',
            'report_types.*' => 'string|in:grade_list,adjusted,analysis,recap',
            'include_profile' => 'nullable|boolean',
        ]);

        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $reports = $reportService->buildBatchReports($validated['exam_ids']);
        $includeProfile = !array_key_exists('include_profile', $validated) || (bool) $validated['include_profile'];

        return response()->json([
            'status' => 'success',
            'data' => [
                'school_profile' => $includeProfile ? $reportService->getSchoolProfile() : null,
                'reports' => $reports,
            ],
        ]);
    }

    /**
     * Generate and download a combined multi-subject PDF matching Curriculum paper & orientation settings.
     */
    public function batchPdf(Request $request, ExamCorrectionReportService $reportService)
    {
        if (!in_array($request->user()?->role, ['kurikulum', 'admin'], true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fitur simpan PDF massal ini hanya tersedia untuk role Kurikulum atau Admin.',
            ], 403);
        }

        $validated = $request->validate([
            'exam_ids' => 'required|array|min:1',
            'exam_ids.*' => 'integer|exists:exam_packages,id',
            'report_types' => 'required|array|min:1',
            'report_types.*' => 'string|in:grade_list,adjusted,analysis,recap',
            'paper_size' => 'required|string|in:a4,f4',
            'orientation' => 'required|string|in:portrait,landscape',
            'scope_label' => 'nullable|string|max:80',
        ]);

        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $reports = $reportService->buildBatchReports($validated['exam_ids']);
        if (empty($reports)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada data paket ujian yang valid untuk diekspor.',
            ], 422);
        }

        $paperSize = $validated['paper_size'];
        $orientation = $validated['orientation'];
        $isF4 = $paperSize === 'f4';
        $isPortrait = $orientation === 'portrait';

        $pdfData = [
            'schoolProfile' => $reportService->getSchoolProfile(),
            'reports' => $reports,
            'reportTypes' => array_values(array_unique($validated['report_types'])),
            'paperSize' => $paperSize,
            'orientation' => $orientation,
            'isF4' => $isF4,
            'isPortrait' => $isPortrait,
            'printedDate' => now()->locale('id')->translatedFormat('d F Y'),
        ];

        $paperDef = $isF4 ? [0, 0, 609.45, 935.43] : 'a4';

        $pdf = Pdf::loadView('reports.exam_correction_batch_pdf', $pdfData)
            ->setPaper($paperDef, $orientation)
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'defaultFont' => 'sans-serif',
            ]);

        $typeTags = [
            'grade_list' => 'DaftarNilai',
            'adjusted' => 'NilaiJadi',
            'analysis' => 'AnalisisGrafik',
            'recap' => 'NilaiAsli',
        ];
        $typesLabel = implode('_', array_map(fn ($t) => $typeTags[$t] ?? $t, $pdfData['reportTypes']));
        $paperTag = strtoupper($paperSize) . '_' . ($isPortrait ? 'Potret' : 'Lanskap');
        $scopeRaw = preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string) ($validated['scope_label'] ?? 'SemuaMapel'));
        $scopeClean = trim($scopeRaw, '_') ?: 'SemuaMapel';
        $filename = "Koreksi_{$typesLabel}_{$scopeClean}_{$paperTag}.pdf";

        return $pdf->download($filename);
    }
}

