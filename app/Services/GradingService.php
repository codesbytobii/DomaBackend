<?php

namespace App\Services;

use App\Models\GradeScale;
use Illuminate\Support\Facades\Cache;

/**
 * Turns a 0–100 score into a grade + remark using the school's configurable
 * grade scale. The scale is cached per school (it rarely changes) so we don't
 * hit the DB for every one of potentially thousands of result rows.
 */
class GradingService
{
    /** WAEC-style fallback if a school hasn't customised its scale. */
    public const DEFAULT_SCALE = [
        ['grade' => 'A1', 'min' => 75, 'max' => 100, 'remark' => 'Excellent'],
        ['grade' => 'B2', 'min' => 70, 'max' => 74, 'remark' => 'Very Good'],
        ['grade' => 'B3', 'min' => 65, 'max' => 69, 'remark' => 'Good'],
        ['grade' => 'C4', 'min' => 60, 'max' => 64, 'remark' => 'Credit'],
        ['grade' => 'C5', 'min' => 55, 'max' => 59, 'remark' => 'Credit'],
        ['grade' => 'C6', 'min' => 50, 'max' => 54, 'remark' => 'Credit'],
        ['grade' => 'D7', 'min' => 45, 'max' => 49, 'remark' => 'Pass'],
        ['grade' => 'E8', 'min' => 40, 'max' => 44, 'remark' => 'Pass'],
        ['grade' => 'F9', 'min' => 0,  'max' => 39, 'remark' => 'Fail'],
    ];

    public function scaleFor(int $schoolId): array
    {
        return Cache::remember("grade_scale:$schoolId", now()->addHour(), function () use ($schoolId) {
            $rows = GradeScale::where('school_id', $schoolId)->orderByDesc('min')->get();
            if ($rows->isEmpty()) {
                return self::DEFAULT_SCALE;
            }
            return $rows->map(fn ($r) => ['grade' => $r->grade, 'min' => $r->min, 'max' => $r->max, 'remark' => $r->remark])->all();
        });
    }

    public function grade(int $schoolId, int $score): array
    {
        foreach ($this->scaleFor($schoolId) as $band) {
            if ($score >= $band['min'] && $score <= $band['max']) {
                return ['grade' => $band['grade'], 'remark' => $band['remark']];
            }
        }
        return ['grade' => 'F9', 'remark' => 'Fail'];
    }

    public static function flush(int $schoolId): void
    {
        Cache::forget("grade_scale:$schoolId");
    }
}
