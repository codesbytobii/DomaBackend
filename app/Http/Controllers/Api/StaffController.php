<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\School;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $staff = User::where('school_id', $request->user()->school_id)
            ->whereIn('role', ['school_admin', 'teacher', 'accountant'])
            ->orderBy('name')->get();
        return UserResource::collection($staff);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'in:school_admin,teacher,accountant'],
            'subject' => ['nullable', 'string', 'max:80'],
            'form_class' => ['nullable', 'string', 'max:40'],
        ]);
        // Unusable random password — the real one is set via the invite link.
        $data['password'] = Str::random(32);
        $data['school_id'] = $request->user()->school_id;

        $user = DB::transaction(function () use ($data) {
            // Row-lock the school for the duration of this transaction so two
            // staff created at the same moment can't both compute the same
            // "next" number — the second request waits for the first to
            // commit, then counts again and gets the next one up.
            School::whereKey($data['school_id'])->lockForUpdate()->first();

            $existing = User::where('school_id', $data['school_id'])
                ->whereNotNull('staff_number')->count();
            $data['staff_number'] = sprintf('STF/%d/%03d', now()->year, $existing + 1);

            return User::create($data);
        });

        $token = Password::createToken($user);
        $user->notify(new SetPasswordNotification($token, isInvite: true, schoolSlug: $request->user()->school->subdomain));

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function update(Request $request, User $staff)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        abort_unless($staff->school_id === $request->user()->school_id, 404); // no cross-tenant edits
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'role' => ['sometimes', 'in:school_admin,teacher,accountant'],
            'subject' => ['nullable', 'string', 'max:80'],
            'form_class' => ['nullable', 'string', 'max:40'],
        ]);
        $staff->update($data);
        return new UserResource($staff);
    }

    /** Assign a teacher to teach a subject in a class they're already assigned to */
    public function assignTeaching(Request $request)
    {
        abort_unless(
            $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
            403
        );

        $data = $request->validate([
            'teacher_id'   => ['required', 'integer', 'exists:users,id'],
            'subject_id'   => ['required', 'integer', 'exists:subjects,id'],
            'class_arm_id' => ['required', 'integer', 'exists:class_arms,id'],
        ]);

        // Confirm the subject has been assigned to this class first
        $subjectInClass = \App\Models\ClassSubject::where('class_arm_id', $data['class_arm_id'])
            ->where('subject_id', $data['subject_id'])
            ->where('school_id', $request->user()->school_id)
            ->exists();

        if (! $subjectInClass) {
            return response()->json([
                'message' => 'This subject has not been assigned to the selected class. Assign the subject to the class first.',
            ], 422);
        }

        $assignment = \App\Models\TeachingAssignment::firstOrCreate($data);

        return response()->json(['data' => ['id' => $assignment->id]], 201);
    }

    /** List all teaching assignments for this school */
public function teachingAssignments(Request $request)
{
    $assignments = \App\Models\TeachingAssignment::with([
        'teacher:id,name',
        'subject:id,name',
        'classArm:id,label',
    ])
    ->where('school_id', $request->user()->school_id)
    ->get();

    return response()->json([
        'data' => $assignments->map(fn ($a) => [
            'id'           => $a->id,
            'teacher_id'   => $a->teacher_id,
            'teacher_name' => $a->teacher?->name,
            'subject_id'   => $a->subject_id,
            'subject_name' => $a->subject?->name,
            'class_arm_id' => $a->class_arm_id,
            'class_label'  => $a->classArm?->label,
        ]),
    ]);
}

/** Remove a teaching assignment */
public function removeTeaching(Request $request, \App\Models\TeachingAssignment $assignment)
{
    abort_unless(
        $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
        403
    );

    // Confirm it belongs to this school
    abort_unless($assignment->school_id === $request->user()->school_id, 404);

    $assignment->delete();

    return response()->json(['data' => ['message' => 'Assignment removed.']]);
}
}