<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassArm;
use App\Models\ClassSubject;
use App\Models\Subject;
use Illuminate\Http\Request;

/**
 * Manages which subjects are assigned to a specific class.
 * A subject must be assigned to a class before a teacher can
 * be assigned to teach it there, or results can be entered for it.
 */
class ClassSubjectController extends Controller
{
    /** List all subjects assigned to a class */
    public function index(ClassArm $class)
    {
        $subjects = $class->subjects()->orderBy('name')->get();

        return response()->json([
            'data' => $subjects->map(fn ($s) => [
                'id'   => $s->id,
                'name' => $s->name,
                'code' => $s->code,
            ]),
        ]);
    }

    /** Assign a subject to a class */
    public function store(Request $request, ClassArm $class)
    {
        abort_unless(
            $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
            403,
            'Only school admins can assign subjects to classes.'
        );

        $data = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
        ]);

        // Confirm the subject belongs to this school (tenant scope handles it
        // but explicit check makes the error message cleaner)
        $subject = Subject::findOrFail($data['subject_id']);

        ClassSubject::firstOrCreate([
            'school_id'    => $request->user()->school_id,
            'class_arm_id' => $class->id,
            'subject_id'   => $subject->id,
        ]);

        return response()->json([
            'data' => [
                'message'      => "{$subject->name} assigned to {$class->label}.",
                'subject_id'   => $subject->id,
                'subject_name' => $subject->name,
            ],
        ], 201);
    }

    /** Remove a subject from a class */
    public function destroy(Request $request, ClassArm $class, Subject $subject)
    {
        abort_unless(
            $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
            403
        );

        ClassSubject::where('class_arm_id', $class->id)
            ->where('subject_id', $subject->id)
            ->where('school_id', $request->user()->school_id)
            ->delete();

        return response()->json([
            'data' => ['message' => "{$subject->name} removed from {$class->label}."],
        ]);
    }
}