<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Invoice;
use App\Models\Result;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    /** Admin KPIs — cached briefly so a busy dashboard doesn't hammer the DB. */
    public function admin(Request $request)
    {
        $schoolId = $request->user()->school_id;

        $data = Cache::remember("dash:admin:$schoolId", now()->addSeconds(60), function () {
            $fees = Invoice::selectRaw('SUM(total_amount) total, SUM(paid_amount) paid')->first();
            $todays = Attendance::where('date', now()->toDateString())->selectRaw('COUNT(*) total, SUM(status="present") present')->first();
            return [
                'students' => Student::where('status', 'active')->count(),
                'fees_collected' => (int) $fees->paid,
                'fees_expected' => (int) $fees->total,
                'attendance_rate' => $todays->total ? round($todays->present / $todays->total * 100, 1) : null,
                'results_pending' => (int) Result::where('status', 'submitted')
                    ->selectRaw('COUNT(DISTINCT class_arm_id, subject_id, term_id) c')->value('c'),
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function teacher(Request $request)
    {
        $user = $request->user();
        $classIds = $user->teachingAssignments()->pluck('class_arm_id')->unique();
        return response()->json(['data' => [
            'classes' => $classIds->count(),
            'students' => Student::whereIn('class_arm_id', $classIds)->count(),
            'results_pending' => Result::where('teacher_id', $user->id)->where('status', 'draft')->count(),
        ]]);
    }
}
