<?php

namespace App\Services;

use App\Http\Controllers\Teacher\ExamCorrectionController;
use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\ExamPackage;
use App\Models\ExamSubmission;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Collection;

class ExamCorrectionReportService
{
    public const QUESTION_TYPE_LABELS = [
        'pg' => 'PG Biasa',
        'pg_complex' => 'PG Kompleks',
        'true_false' => 'Benar / Salah',
        'agree_disagree' => 'Setuju / Tidak',
        'matching' => 'Menjodohkan',
        'short_answer' => 'Isian Singkat',
        'essay' => 'Uraian / Essay',
    ];

    public const EXAM_TYPE_LABELS = [
        'uh' => 'Penilaian Harian (UH)',
        'sts' => 'Asesmen Sumatif Tengah Semester (ASTS)',
        'sas' => 'Asesmen Sumatif Akhir Semester (ASAS)',
        'asts' => 'Asesmen Sumatif Tengah Semester (ASTS)',
        'asas' => 'Asesmen Sumatif Akhir Semester (ASAS)',
        'pat' => 'Penilaian Akhir Tahun (PAT)',
        'am' => 'Asesmen Madrasah (AM)',
        'quiz' => 'Kuis / Latihan Harian',
    ];

    /**
     * Build institutional profile with a base64 logo data URI safe for both browser print and DomPDF.
     */
    public function getSchoolProfile(): array
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $principalId = $settings['principal_teacher_id'] ?? null;
        $principal = $principalId ? Teacher::find($principalId) : null;

        $logoUrl = null;
        $logoDataUri = null;
        if (!empty($settings['app_logo'])) {
            $logoPath = ltrim(preg_replace('/^(\/?storage\/)+/', '', (string) $settings['app_logo']), '/');
            $logoUrl = asset('storage/' . $logoPath);
            $logoDataUri = $this->resolveImageDataUri($logoPath);
        }
        if (!$logoDataUri) {
            $logoDataUri = $this->resolveImageDataUri('logo.png', true);
        }

        $tagline = preg_replace('/^portal\s+/i', '', $settings['app_tagline'] ?? 'Madrasah Tsanawiyah Al - Hasanah Ciomas');

        return [
            'school_name' => $settings['app_name'] ?? 'MADRASAH TSANAWIYAH AL - HASANAH',
            'school_foundation' => $settings['school_foundation'] ?? 'YAYASAN PENDIDIKAN ISLAM AL-HASANAH',
            'school_tagline' => trim((string) $tagline) ?: 'Madrasah Tsanawiyah Al - Hasanah Ciomas',
            'school_address' => $settings['school_address'] ?? 'Jl. Ciapus Sukamakmur No.05, Desa Sukamakmur, Kec. Ciomas, Kab. Bogor, Prov. Jawa Barat 16610',
            'school_phone' => $settings['school_phone'] ?? '081617666017',
            'school_email' => $settings['school_email'] ?? 'mtsalhasanah.ciomas@gmail.com',
            'school_accreditation' => $settings['school_accreditation'] ?? 'TERAKREDITASI A',
            'app_logo' => $settings['app_logo'] ?? null,
            'app_logo_url' => $logoUrl,
            'app_logo_data_uri' => $logoDataUri,
            'principal_name' => $principal ? ($principal->full_name ?? $principal->name) : 'Kepala Madrasah',
            'principal_nip' => $principal ? ($principal->nip ?? '-') : '-',
        ];
    }

    /**
     * Load consolidated report data for multiple exam packages in display order.
     *
     * @param array<int, int|string> $examIds
     * @return array<int, array<string, mixed>>
     */
    public function buildBatchReports(array $examIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $examIds))));
        if (empty($ids)) {
            return [];
        }

        $activeYear = AcademicYear::where('is_active', true)->first()
            ?? AcademicYear::orderBy('id', 'desc')->first();

        $exams = ExamPackage::with(['classRoom', 'subject', 'academicYear', 'teacher', 'questions'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy([
                fn (ExamPackage $e) => strtolower((string) ($e->subject?->name ?? 'zzzz')),
                fn (ExamPackage $e) => strtolower((string) ($e->classRoom?->name ?? 'zzzz')),
                fn (ExamPackage $e) => (int) $e->id,
            ])
            ->values();

        if ($exams->isEmpty()) {
            return [];
        }

        $submissionsByExam = ExamSubmission::whereIn('exam_package_id', $exams->pluck('id')->all())
            ->meaningful()
            ->get()
            ->filter(fn (ExamSubmission $sub) => $sub->isMeaningful())
            ->groupBy('exam_package_id');

        $reports = [];
        foreach ($exams as $exam) {
            if (!$exam->academicYear && $activeYear) {
                $exam->setRelation('academicYear', $activeYear);
            }
            $subs = $submissionsByExam->get($exam->id, collect());
            $reports[] = $this->buildSingleReport($exam, $subs);
        }

        return $reports;
    }

    /**
     * Build both raw frontend-compatible payload and precomputed report summaries for one exam.
     */
    public function buildSingleReport(ExamPackage $exam, Collection $submissions): array
    {
        $students = $this->resolveExamStudents($exam);
        $subsByStudent = $submissions->keyBy('student_id');
        $questions = $exam->questions->sortBy('question_number')->values();
        $kkm = (float) ($exam->kkm ?? 75);

        $questionTypes = $this->groupQuestionTypes($questions);

        $studentsData = [];
        $statsAcc = [
            'participated' => 0,
            'passed_pure' => 0,
            'passed_remedial' => 0,
            'remedial_count' => 0,
            'score_sum' => 0.0,
            'max_score' => -1.0,
            'min_score' => 999.0,
        ];
        $adjAcc = [
            'orig_sum' => 0.0,
            'orig_count' => 0,
            'orig_passed' => 0,
            'adj_sum' => 0.0,
            'adj_count' => 0,
            'adj_passed' => 0,
        ];

        foreach ($students as $student) {
            /** @var ExamSubmission|null $sub */
            $sub = $subsByStudent->get($student->id);
            $hasSubmitted = $sub !== null;
            $studentAnswers = $sub ? ($sub->student_answers ?? []) : [];
            $essayScores = $sub ? ($sub->essay_scores ?? []) : [];
            $totalScore = $sub ? $sub->total_score : null;
            $remedialScore = $sub ? $sub->remedial_score : null;

            $isCounted = $hasSubmitted || !empty($studentAnswers) || $totalScore !== null;
            $typeScores = [];
            foreach ($questionTypes as $typeObj) {
                $typeScores[$typeObj['key']] = $this->calculateStudentTypeScore(
                    $isCounted,
                    $studentAnswers,
                    $essayScores,
                    $typeObj
                );
            }

            $remVal = ($remedialScore !== null && $remedialScore !== '') ? (float) $remedialScore : null;
            $initVal = $totalScore !== null ? (float) $totalScore : 0.0;

            if ($isCounted) {
                $finalGrade = $remVal !== null ? max($initVal, $remVal) : $initVal;
                $effectiveGrade = ($remVal !== null && $remVal >= $kkm) ? $remVal : $initVal;

                if ($remVal !== null && $remVal >= $kkm && $initVal < $kkm) {
                    $status = 'TUNTAS (REM)';
                    $statsAcc['passed_remedial']++;
                } elseif ($initVal >= $kkm) {
                    $status = 'TUNTAS';
                    $statsAcc['passed_pure']++;
                } else {
                    $status = 'REMEDIAL';
                    $statsAcc['remedial_count']++;
                }

                $statsAcc['participated']++;
                $statsAcc['score_sum'] += $effectiveGrade;
                $statsAcc['max_score'] = max($statsAcc['max_score'], $effectiveGrade);
                $statsAcc['min_score'] = min($statsAcc['min_score'], $effectiveGrade);
            } else {
                $finalGrade = '-';
                $status = 'Belum Ujian';
            }

            $rawScore = ($totalScore !== null && $totalScore !== '') ? (float) $totalScore : null;
            $adjVal = $remVal !== null ? $remVal : $rawScore;
            $adjDisplay = $adjVal !== null ? $this->formatNumeric($adjVal) : '-';
            $adjPredicate = $this->getGradePredicate($adjVal ?? 0);
            $adjHasRecord = $hasSubmitted || $rawScore !== null || $remVal !== null;
            $adjPassed = $adjHasRecord && (($adjVal ?? 0) >= $kkm);

            if ($rawScore !== null) {
                $adjAcc['orig_sum'] += $rawScore;
                $adjAcc['orig_count']++;
                if ($rawScore >= $kkm) {
                    $adjAcc['orig_passed']++;
                }
            }
            if ($adjVal !== null) {
                $adjAcc['adj_sum'] += $adjVal;
                $adjAcc['adj_count']++;
                if ($adjVal >= $kkm) {
                    $adjAcc['adj_passed']++;
                }
            }

            $studentsData[] = [
                'id' => $student->id,
                'nisn' => $student->nisn,
                'name' => $student->full_name ?? $student->name ?? '-',
                'gender' => $student->gender,
                'total_score' => $totalScore,
                'remedial_score' => $remedialScore,
                'has_submitted' => $hasSubmitted,
                'type_scores' => $typeScores,
                'final_grade' => is_numeric($finalGrade) ? $this->formatNumeric((float) $finalGrade) : '-',
                'status' => $status,
                'adjusted_grade' => $adjDisplay,
                'adjusted_predicate' => $adjPredicate,
                'adjusted_has_record' => $adjHasRecord,
                'adjusted_passed' => $adjPassed,
            ];
        }

        $totalPassed = $statsAcc['passed_pure'] + $statsAcc['passed_remedial'];
        $participated = $statsAcc['participated'];
        $stats = [
            'total' => count($studentsData),
            'participated' => $participated,
            'passed_pure' => $statsAcc['passed_pure'],
            'passed_remedial' => $statsAcc['passed_remedial'],
            'total_passed' => $totalPassed,
            'remedial_count' => $statsAcc['remedial_count'],
            'avg_score' => $participated > 0 ? number_format($statsAcc['score_sum'] / $participated, 1, '.', '') : '0',
            'max_score' => $statsAcc['max_score'] >= 0 ? $this->formatNumeric($statsAcc['max_score']) : 0,
            'min_score' => ($statsAcc['min_score'] <= 100 && $statsAcc['min_score'] >= 0) ? $this->formatNumeric($statsAcc['min_score']) : 0,
            'pass_percentage' => $participated > 0 ? (int) round(($totalPassed / $participated) * 100) : 0,
        ];

        $adjCount = $adjAcc['adj_count'];
        $origCount = $adjAcc['orig_count'];
        $adjustedStats = [
            'total_students' => count($studentsData),
            'completed_students' => $adjCount,
            'counted' => $origCount ?: count($studentsData),
            'original_avg' => $origCount > 0 ? round($adjAcc['orig_sum'] / $origCount, 1) : 0,
            'original_pass_pct' => $origCount > 0 ? (int) round(($adjAcc['orig_passed'] / $origCount) * 100) : 0,
            'adjusted_avg' => $adjCount > 0 ? round($adjAcc['adj_sum'] / $adjCount, 1) : 0,
            'adjusted_pass_pct' => $adjCount > 0 ? (int) round(($adjAcc['adj_passed'] / $adjCount) * 100) : 0,
            'adjusted_passed_count' => $adjAcc['adj_passed'],
            'adjusted_rem_count' => $adjCount - $adjAcc['adj_passed'],
        ];

        $analysisData = $this->buildAnalysisData($exam, $questions, $submissions);

        $examPayload = [
            'id' => $exam->id,
            'title' => $exam->title,
            'exam_type' => $exam->exam_type,
            'exam_type_full' => self::EXAM_TYPE_LABELS[$exam->exam_type] ?? 'Asesmen Pembelajaran',
            'semester_label' => $this->formatSemester($exam->semester ?? $exam->academicYear?->semester),
            'academic_year_label' => $exam->academicYear?->year ?? $exam->academicYear?->name ?? '2026/2027',
            'kkm' => $exam->kkm,
            'pg_weight' => $exam->pg_weight,
            'essay_weight' => $exam->essay_weight,
            'total_questions' => $exam->total_questions,
            'subject' => ['name' => $exam->subject?->name ?? '-'],
            'class_room' => ['name' => $exam->classRoom?->name ?? '-'],
            'teacher' => [
                'full_name' => $exam->teacher?->full_name ?? $exam->teacher?->name ?? '-',
                'name' => $exam->teacher?->name ?? '-',
            ],
        ];

        $compactTypes = array_map(fn ($item) => [
            'key' => $item['key'],
            'label' => $item['label'],
            'count' => $item['count'],
            'max_score' => $item['max_score'],
        ], $questionTypes);

        return [
            'exam' => $examPayload,
            'question_types' => $compactTypes,
            'students' => $studentsData,
            'stats' => $stats,
            'adjusted_stats' => $adjustedStats,
            'analysis_data' => $analysisData,
        ];
    }

    /**
     * Resolve all active students participating in an exam package.
     */
    private function resolveExamStudents(ExamPackage $exam): Collection
    {
        $targetClass = $exam->classRoom;
        $isLokalClass = false;
        if ($targetClass) {
            $name = trim((string) $targetClass->name);
            $lower = strtolower($name);
            $isClass9A = in_array($name, ['9A', '9a', '9-A', '9-a'], true) || in_array($lower, ['kelas 9a', 'kelas 9-a', 'ix-a', 'ix a'], true);
            $isClass9B = in_array($name, ['9B', '9b', '9-B', '9-b'], true) || in_array($lower, ['kelas 9b', 'kelas 9-b', 'ix-b', 'ix b'], true);
            $isLokalClass = in_array($name, ['7', '8'], true) || in_array($lower, ['kelas 7', 'kelas 8'], true) ||
                $isClass9A || $isClass9B ||
                str_contains($lower, 'lokal') || str_starts_with($lower, 'l-') || str_starts_with($lower, 'lok-');
        }

        if ($exam->target_grade) {
            $classIds = ClassRoom::where('grade_level', $exam->target_grade)->pluck('id');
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
     * Group questions by question type preserving encounter order.
     */
    private function groupQuestionTypes(Collection $questions): array
    {
        $typeMap = [];
        foreach ($questions as $q) {
            $t = $q->question_type ?: 'pg';
            if (!isset($typeMap[$t])) {
                $typeMap[$t] = [
                    'key' => $t,
                    'label' => self::QUESTION_TYPE_LABELS[$t] ?? $t,
                    'count' => 0,
                    'max_score' => 0.0,
                    'questions' => [],
                ];
            }
            $typeMap[$t]['count']++;
            $typeMap[$t]['max_score'] += (float) ($q->score_weight ?: 1);
            $typeMap[$t]['questions'][] = $q;
        }

        return array_values(array_map(function ($item) {
            $item['max_score'] = $this->formatNumeric($item['max_score']);
            return $item;
        }, $typeMap));
    }

    /**
     * Calculate per-student score breakdown for a given question type.
     */
    private function calculateStudentTypeScore(bool $isCounted, array $studentAnswers, array $essayScores, array $typeObj): array
    {
        $max = (float) ($typeObj['max_score'] ?: 1);
        if (!$isCounted) {
            return [
                'earned' => 0,
                'max' => $typeObj['max_score'],
                'percentage' => 0,
            ];
        }

        $earned = 0.0;
        foreach ($typeObj['questions'] as $q) {
            $qNum = (string) $q->question_number;
            $qType = $q->question_type;

            if ($qType === 'essay') {
                $sScore = (float) ($essayScores[$qNum] ?? 0);
                $cap = (float) ($q->score_weight ?: 10);
                $earned += min(max(0.0, $sScore), $cap);
            } elseif ($qType === 'short_answer') {
                $cap = (float) ($q->score_weight ?: 2);
                $sScore = $essayScores[$qNum] ?? null;
                if ($sScore !== null && $sScore !== '') {
                    $earned += min(max(0.0, (float) $sScore), $cap);
                } else {
                    $ans = $studentAnswers[$qNum] ?? null;
                    if ($ans !== null && $q->correct_answer !== null && ExamCorrectionController::checkAnswerCorrectness($qType, $ans, $q->correct_answer)) {
                        $earned += $cap;
                    }
                }
            } else {
                $ans = $studentAnswers[$qNum] ?? null;
                if ($ans !== null && $q->correct_answer !== null && ExamCorrectionController::checkAnswerCorrectness($qType, $ans, $q->correct_answer)) {
                    $earned += (float) ($q->score_weight ?: 1);
                }
            }
        }

        return [
            'earned' => round($earned, 1),
            'max' => $typeObj['max_score'],
            'percentage' => (int) round(($earned / max(1.0, $max)) * 100),
        ];
    }

    /**
     * Build item analysis metrics & difficulty distribution matching single-exam analysis output.
     */
    private function buildAnalysisData(ExamPackage $exam, Collection $questions, Collection $submissions): array
    {
        $totalSubmissions = $submissions->count();
        if ($totalSubmissions === 0) {
            return [
                'summary' => [
                    'total_students' => 0,
                    'avg_score' => 0,
                    'max_score' => 0,
                    'min_score' => 0,
                    'passed_count' => 0,
                    'remedial_count' => 0,
                    'pass_percentage' => 0,
                ],
                'questions_analysis' => [],
                'difficulty_distribution' => [
                    'mudah' => 0,
                    'sedang' => 0,
                    'sukar' => 0,
                    'mudah_pct' => 0,
                    'sedang_pct' => 0,
                    'sukar_pct' => 0,
                    'hard_questions' => [],
                ],
            ];
        }

        $avgScore = round((float) $submissions->avg('total_score'), 2);
        $maxScore = $submissions->max('total_score');
        $minScore = $submissions->min('total_score');
        $passedCount = $submissions->where('is_passed', true)->count();
        $remedialCount = $totalSubmissions - $passedCount;
        $passPercentage = round(($passedCount / $totalSubmissions) * 100, 1);

        $sortedSubs = $submissions->sortByDesc('total_score')->values();
        $groupSize = max(1, (int) round($totalSubmissions * 0.27));
        $upperGroup = $sortedSubs->take($groupSize);
        $lowerGroup = $sortedSubs->slice(-$groupSize);

        $questionsAnalysis = [];
        $mudah = 0;
        $sedang = 0;
        $sukar = 0;
        $hardQuestions = [];

        foreach ($questions as $q) {
            $qNum = (string) $q->question_number;
            $correctAns = $q->correct_answer;

            $correctCount = $this->countQuestionCorrect($q, $qNum, $correctAns, $submissions);
            $upperCorrect = $this->countQuestionCorrect($q, $qNum, $correctAns, $upperGroup);
            $lowerCorrect = $this->countQuestionCorrect($q, $qNum, $correctAns, $lowerGroup);

            $difficultyIndex = round($correctCount / $totalSubmissions, 2);
            if ($difficultyIndex < 0.30) {
                $difficultyCategory = 'Sukar / Sulit';
                $sukar++;
                $hardQuestions[] = $q->question_number;
            } elseif ($difficultyIndex >= 0.70) {
                $difficultyCategory = 'Mudah';
                $mudah++;
            } else {
                $difficultyCategory = 'Sedang';
                $sedang++;
            }

            $discriminationIndex = round(($upperCorrect - $lowerCorrect) / $groupSize, 2);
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
                'question_type_label' => self::QUESTION_TYPE_LABELS[$q->question_type] ?? ($q->question_type ?? '-'),
                'correct_answer' => $correctAns,
                'chart_key' => $this->formatAnalysisChartKey($q->question_type, $correctAns),
                'table_key' => $this->formatAnalysisTableKey($q->question_type, $correctAns),
                'correct_count' => round($correctCount, 1),
                'wrong_count' => round($totalSubmissions - $correctCount, 1),
                'difficulty_index' => $difficultyIndex,
                'difficulty_pct' => (int) round($difficultyIndex * 100),
                'difficulty_category' => $difficultyCategory,
                'discrimination_index' => $discriminationIndex,
                'discrimination_category' => $discriminationCategory,
            ];
        }

        $qTotal = max(1, count($questionsAnalysis));

        return [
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
            'difficulty_distribution' => [
                'mudah' => $mudah,
                'sedang' => $sedang,
                'sukar' => $sukar,
                'mudah_pct' => (int) round(($mudah / $qTotal) * 100),
                'sedang_pct' => (int) round(($sedang / $qTotal) * 100),
                'sukar_pct' => (int) round(($sukar / $qTotal) * 100),
                'hard_questions' => $hardQuestions,
            ],
        ];
    }

    private function countQuestionCorrect($q, string $qNum, $correctAns, Collection $subs): float
    {
        $correct = 0.0;
        foreach ($subs as $sub) {
            $ans = $sub->student_answers[$qNum] ?? null;
            $eScore = $sub->essay_scores[$qNum] ?? null;

            if (in_array($q->question_type, ['short_answer', 'matching'], true)) {
                if ($eScore !== null && $eScore !== '') {
                    if ((float) $eScore >= (float) $q->score_weight) {
                        $correct += 1.0;
                    }
                } elseif ($correctAns !== null && $ans !== null && ExamCorrectionController::checkAnswerCorrectness($q->question_type, $ans, $correctAns)) {
                    $correct += 1.0;
                }
            } elseif ($q->question_type === 'essay') {
                if ($eScore !== null && $eScore !== '' && (float) $eScore > 0) {
                    $correct += ((float) $eScore / max(1.0, (float) $q->score_weight));
                }
            } else {
                if ($correctAns !== null && $ans !== null && ExamCorrectionController::checkAnswerCorrectness($q->question_type, $ans, $correctAns)) {
                    $correct += 1.0;
                }
            }
        }

        return $correct;
    }

    private function formatAnalysisChartKey(?string $type, $raw): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', str_replace('&nbsp;', ' ', strip_tags((string) $raw))));
        if ($type === 'essay') {
            return 'Esai';
        }
        if ($clean === '') {
            return '-';
        }
        if ($type === 'short_answer') {
            return mb_strlen($clean) <= 5 ? $clean : 'Isian';
        }
        if ($type === 'matching') {
            $compact = preg_replace('/\s+/', '', $clean);
            return mb_strlen($compact) <= 6 ? $compact : 'Jodoh';
        }
        if ($type === 'pg_complex') {
            $compact = preg_replace('/\s+/', '', $clean);
            if (mb_strlen($compact) <= 6) {
                return $compact;
            }
            $stripped = str_replace(',', '', $compact);
            return mb_strlen($stripped) <= 6 ? $stripped : mb_substr($stripped, 0, 5) . '…';
        }

        return mb_strlen($clean) <= 6 ? $clean : mb_substr($clean, 0, 5) . '…';
    }

    private function formatAnalysisTableKey(?string $type, $raw): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', str_replace('&nbsp;', ' ', strip_tags((string) $raw))));
        if ($clean === '') {
            return $type === 'essay' ? 'Rubrik Esai' : '-';
        }
        if (mb_strlen($clean) > 70) {
            return rtrim(mb_substr($clean, 0, 67)) . '…';
        }

        return $clean;
    }

    private function getGradePredicate(float $score): array
    {
        if ($score >= 90) {
            return ['pred' => 'A', 'label' => 'Sangat Baik'];
        }
        if ($score >= 80) {
            return ['pred' => 'B', 'label' => 'Baik'];
        }
        if ($score >= 70) {
            return ['pred' => 'C', 'label' => 'Cukup'];
        }
        if ($score >= 60) {
            return ['pred' => 'D', 'label' => 'Kurang'];
        }

        return ['pred' => 'E', 'label' => 'Perlu Bimbingan'];
    }

    private function formatSemester(?string $sem): string
    {
        if (!$sem) {
            return 'GANJIL';
        }
        $s = strtolower(trim($sem));
        if (in_array($s, ['odd', 'ganjil', '1'], true)) {
            return 'GANJIL';
        }
        if (in_array($s, ['even', 'genap', '2'], true)) {
            return 'GENAP';
        }

        return strtoupper($s);
    }

    private function formatNumeric(float $val): int|float|string
    {
        $rounded = round($val, 2);
        return (int) $rounded == $rounded ? (int) $rounded : $rounded;
    }

    private function resolveImageDataUri(string $relativePath, bool $isPublicRoot = false): ?string
    {
        $fullPath = $isPublicRoot
            ? public_path($relativePath)
            : storage_path('app/public/' . ltrim($relativePath, '/'));

        if (!is_file($fullPath) || !is_readable($fullPath)) {
            $altPath = public_path('storage/' . ltrim($relativePath, '/'));
            if (is_file($altPath) && is_readable($altPath)) {
                $fullPath = $altPath;
            } else {
                return null;
            }
        }

        $bytes = @file_get_contents($fullPath);
        if ($bytes === false || $bytes === '') {
            return null;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };

        return "data:{$mime};base64," . base64_encode($bytes);
    }
}
