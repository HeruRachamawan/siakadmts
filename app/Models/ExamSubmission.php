<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_package_id',
        'student_id',
        'student_answers',
        'essay_scores',
        'correct_pg_count',
        'wrong_pg_count',
        'pg_score',
        'essay_score',
        'total_score',
        'remedial_score',
        'is_passed',
    ];

    protected $casts = [
        'student_answers' => 'array',
        'essay_scores' => 'array',
        'correct_pg_count' => 'integer',
        'wrong_pg_count' => 'integer',
        'pg_score' => 'float',
        'essay_score' => 'float',
        'total_score' => 'float',
        'remedial_score' => 'float',
        'is_passed' => 'boolean',
    ];

    public function examPackage()
    {
        return $this->belongsTo(ExamPackage::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Determine whether an answer/score payload holds at least one real teacher/student input.
     */
    public static function hasMeaningfulData($answers, $essayScores, $remedialScore): bool
    {
        if (is_array($answers)) {
            foreach ($answers as $val) {
                if ($val !== null && trim((string) $val) !== '') {
                    return true;
                }
            }
        }
        if (is_array($essayScores)) {
            foreach ($essayScores as $val) {
                if ($val !== null && $val !== '' && is_numeric($val)) {
                    return true;
                }
            }
        }

        return $remedialScore !== null && $remedialScore !== '' && is_numeric($remedialScore);
    }

    public function isMeaningful(): bool
    {
        return static::hasMeaningfulData($this->student_answers, $this->essay_scores, $this->remedial_score);
    }

    /**
     * Filter query to submissions containing actual answers, manual scores, or remedial scores.
     */
    public function scopeMeaningful($query)
    {
        return $query->where(function ($q) {
            $q->whereNotNull('remedial_score')
                ->orWhere(function ($ansQ) {
                    $ansQ->whereNotNull('student_answers')
                        ->whereRaw("TRIM(CAST(student_answers AS CHAR)) NOT IN ('', '[]', '{}', 'null')");
                })
                ->orWhere(function ($essayQ) {
                    $essayQ->whereNotNull('essay_scores')
                        ->whereRaw("TRIM(CAST(essay_scores AS CHAR)) NOT IN ('', '[]', '{}', 'null')");
                });
        });
    }

    /**
     * Remove legacy empty (0-score, zero-input) submissions for an exam package and sync status.
     */
    public static function pruneEmptyForExam(ExamPackage $exam): int
    {
        $all = static::where('exam_package_id', $exam->id)->get();
        if ($all->isEmpty()) {
            return 0;
        }

        $emptySubs = $all->reject(fn (self $sub) => $sub->isMeaningful());
        if ($emptySubs->isEmpty()) {
            return 0;
        }

        $emptyIds = $emptySubs->pluck('id')->all();
        $emptyStudentIds = $emptySubs->pluck('student_id')->all();

        static::whereIn('id', $emptyIds)->delete();
        if (!empty($emptyStudentIds)) {
            AstsSubjectScore::where('exam_package_id', $exam->id)
                ->whereIn('student_id', $emptyStudentIds)
                ->delete();
        }

        $hasRemaining = $all->count() > $emptySubs->count();
        if (!$hasRemaining && $exam->status === 'completed') {
            $exam->update(['status' => 'draft']);
        }

        return count($emptyIds);
    }
}
