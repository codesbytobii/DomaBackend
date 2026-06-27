<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ResultResource;
use App\Models\ClassArm;
use App\Models\Result;
use App\Models\Student;
use App\Services\GradingService;
use App\Services\ResultService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ResultController extends Controller
{
    public function __construct(private ResultService $results, private GradingService $grading) {}

    /** The score sheet for one class+subject+term. */
    public function index(Request $request)
    {
        $data = $request->validate([
            'class_arm_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'term_id' => ['required', 'integer'],
        ]);
        $this->ensureCanTeach($request, (int) $data['subject_id'], (int) $data['class_arm_id']);

        $rows = Result::with('student:id,name,reg_number')
            ->where('class_arm_id', $data['class_arm_id'])
            ->where('subject_id', $data['subject_id'])
            ->where('term_id', $data['term_id'])
            ->get();

        return ResultResource::collection($rows);
    }

    /** Bulk save scores (draft). */
    public function bulkUpsert(Request $request)
    {
        $data = $request->validate([
            'class_arm_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'term_id' => ['required', 'integer'],
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.student_id' => ['required', 'integer'],
            'scores.*.ca1' => ['required', 'integer', 'min:0', 'max:20'],
            'scores.*.ca2' => ['required', 'integer', 'min:0', 'max:20'],
            'scores.*.exam' => ['required', 'integer', 'min:0', 'max:60'],
        ]);
        $this->ensureCanTeach($request, (int) $data['subject_id'], (int) $data['class_arm_id']);

        $this->results->upsertScores(
            $request->user()->school_id, (int) $data['class_arm_id'], (int) $data['subject_id'],
            (int) $data['term_id'], $request->user()->id, $data['scores']
        );

        return response()->json(['data' => ['message' => 'Scores saved']]);
    }

    /** Submit for approval — computes grades + positions and locks the sheet. */
    public function submit(Request $request)
    {
        $data = $request->validate([
            'class_arm_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'term_id' => ['required', 'integer'],
        ]);
        $this->ensureCanTeach($request, (int) $data['subject_id'], (int) $data['class_arm_id']);

        $this->results->submitSheet($request->user()->school_id, (int) $data['class_arm_id'], (int) $data['subject_id'], (int) $data['term_id']);

        return response()->json(['data' => ['message' => 'Submitted for approval']]);
    }

    /** Admin approves a submitted sheet. */
    public function approve(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'class_arm_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
            'term_id' => ['required', 'integer'],
        ]);
        Result::where('class_arm_id', $data['class_arm_id'])->where('subject_id', $data['subject_id'])
            ->where('term_id', $data['term_id'])->update(['status' => 'approved', 'approved_at' => now()]);

        return response()->json(['data' => ['message' => 'Results approved']]);
    }

    /** Assembled report card for one student + term (parent or staff). */
    public function reportCard(Request $request, Student $student)
    {
        $this->authorize('view', $student);
        $termId = (int) $request->integer('term_id');

        $rows = Result::with('subject:id,name')
            ->where('student_id', $student->id)
            ->where('term_id', $termId)
            ->get();

        $avg = $rows->count() ? round($rows->avg('total'), 1) : 0;

        return response()->json([
            'data' => [
                'student' => ['id' => $student->id, 'name' => $student->name, 'class' => $student->class_label, 'reg_number' => $student->reg_number],
                'subjects' => $rows->map(fn ($r) => [
                    'subject' => $r->subject?->name, 'ca1' => $r->ca1, 'ca2' => $r->ca2,
                    'exam' => $r->exam, 'total' => $r->total, 'grade' => $r->grade, 'position' => $r->position,
                ]),
                'average' => $avg,
            ],
        ]);
    }

    private function ensureCanTeach(Request $request, int $subjectId, int $classArmId): void
    {
        $user = $request->user();
        if ($user->isSchoolAdmin() || $user->isSuperAdmin()) return;
        // A teacher may only touch a (subject, class) pair they're assigned to.
        abort_unless($user->isTeacher() && $user->teaches($subjectId, $classArmId), 403,
            'You are not assigned to teach this subject in this class.');
    }
}
