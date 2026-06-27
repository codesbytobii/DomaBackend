<?php

namespace App\Services;

use App\Models\Result;
use Illuminate\Support\Facades\DB;

/**
 * Handles bulk score entry and the submit step that COMPUTES totals, grades and
 * class positions once, then stores them. Reads (report cards, broadsheets) are
 * then plain indexed lookups — no recompute under load.
 */
class ResultService
{
    public function __construct(private GradingService $grading) {}

    /**
     * Upsert a batch of scores for one (class, subject, term).
     * $rows: [['student_id'=>1,'ca1'=>..,'ca2'=>..,'exam'=>..], ...]
     */
    public function upsertScores(int $schoolId, int $classArmId, int $subjectId, int $termId, int $teacherId, array $rows): void
    {
        DB::transaction(function () use ($schoolId, $classArmId, $subjectId, $termId, $teacherId, $rows) {
            foreach ($rows as $r) {
                $total = (int) $r['ca1'] + (int) $r['ca2'] + (int) $r['exam'];
                $g = $this->grading->grade($schoolId, $total);
                Result::updateOrCreate(
                    ['student_id' => $r['student_id'], 'subject_id' => $subjectId, 'term_id' => $termId],
                    [
                        'school_id' => $schoolId, 'class_arm_id' => $classArmId, 'teacher_id' => $teacherId,
                        'ca1' => $r['ca1'], 'ca2' => $r['ca2'], 'exam' => $r['exam'],
                        'total' => $total, 'grade' => $g['grade'], 'status' => 'draft',
                    ]
                );
            }
        });
    }

    /** Submit a sheet: lock it and compute positions within the class+subject. */
    public function submitSheet(int $schoolId, int $classArmId, int $subjectId, int $termId): void
    {
        DB::transaction(function () use ($schoolId, $classArmId, $subjectId, $termId) {
            $results = Result::where('class_arm_id', $classArmId)
                ->where('subject_id', $subjectId)
                ->where('term_id', $termId)
                ->orderByDesc('total')
                ->lockForUpdate()
                ->get();

            $position = 0; $prevTotal = null; $seen = 0;
            foreach ($results as $r) {
                $seen++;
                if ($r->total !== $prevTotal) { $position = $seen; $prevTotal = $r->total; }
                $r->position = $position;
                $r->status = 'submitted';
                $r->save();
            }
        });
    }
}
