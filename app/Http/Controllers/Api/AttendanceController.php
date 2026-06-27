<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ClassArm;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    /** Mark a class for a date (bulk upsert). Admin or the class's teacher. */
    public function mark(Request $request)
    {
        $data = $request->validate([
            'class_arm_id' => ['required', 'integer', 'exists:class_arms,id'],
            'date' => ['required', 'date'],
            'marks' => ['required', 'array', 'min:1'],
            'marks.*.student_id' => ['required', 'integer'],
            'marks.*.status' => ['required', 'in:present,late,absent'],
        ]);
        $this->ensureCanMark($request, (int) $data['class_arm_id']);

        DB::transaction(function () use ($data, $request) {
            foreach ($data['marks'] as $m) {
                Attendance::updateOrCreate(
                    ['student_id' => $m['student_id'], 'date' => $data['date']],
                    ['class_arm_id' => $data['class_arm_id'], 'status' => $m['status'], 'marked_by' => $request->user()->id]
                );
            }
        });

        return response()->json(['data' => ['message' => 'Attendance saved']]);
    }

    /** Admin: per-class present/late/absent counts for a date (defaults today). */
    public function summary(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $date = $request->input('date', now()->toDateString());

        $rows = Attendance::selectRaw('class_arm_id, status, COUNT(*) c')
            ->where('date', $date)->groupBy('class_arm_id', 'status')->get()
            ->groupBy('class_arm_id');

        return response()->json(['data' => $rows]);
    }

    /** Per-student history + rate (parent sees their child only). */
    public function studentHistory(Request $request, Student $student)
    {
        $this->authorize('view', $student);

        $records = $student->attendances()->latest('date')->limit(30)->get(['date', 'status']);
        $total = $records->count();
        $present = $records->where('status', 'present')->count();

        return response()->json(['data' => [
            'rate' => $total ? round($present / $total * 100) : 0,
            'present' => $present,
            'late' => $records->where('status', 'late')->count(),
            'absent' => $records->where('status', 'absent')->count(),
            'log' => $records->map(fn ($r) => [$r->date->format('D d M'), ucfirst($r->status)]),
        ]]);
    }

    private function ensureCanMark(Request $request, int $classArmId): void
    {
        $user = $request->user();
        if ($user->isSchoolAdmin() || $user->isSuperAdmin()) return;
        $isFormTeacher = ClassArm::where('id', $classArmId)->where('form_teacher_id', $user->id)->exists();
        $teaches = $user->teachingAssignments()->where('class_arm_id', $classArmId)->exists();
        abort_unless($user->isTeacher() && ($isFormTeacher || $teaches), 403, 'You cannot mark attendance for this class.');
    }
}
