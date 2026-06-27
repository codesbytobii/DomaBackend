<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Result;
use Illuminate\Http\Request;

/**
 * Parent portal. Every read is constrained to the authenticated parent's
 * children via the guardians relationship — there is no way to address another
 * family's child.
 */
class ParentController extends Controller
{
    public function children(Request $request)
    {
        $children = $request->user()->children()->with('classArm:id,label')->get();

        $data = $children->map(function ($child) {
            $latestTermId = Result::where('student_id', $child->id)->max('term_id');
            $results = $latestTermId
                ? Result::where('student_id', $child->id)->where('term_id', $latestTermId)->get()
                : collect();

            $balance = $child->invoices()->sum('balance');
            $att = $child->attendances()->latest('date')->limit(30)->get();
            $present = $att->where('status', 'present')->count();

            return [
                'id' => $child->id,
                'name' => $child->name,
                'cls' => $child->class_label,
                'average' => $results->count() ? round($results->avg('total'), 1) : null,
                'attendance_rate' => $att->count() ? round($present / $att->count() * 100) : null,
                'fee_balance' => (int) $balance,
            ];
        });

        return response()->json(['data' => $data]);
    }
}
