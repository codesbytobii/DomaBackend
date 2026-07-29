<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Student::class);

        $perPage = min((int) $request->input('per_page', 20), 100); // cap page size

        $students = Student::query()
            ->when($request->filled('class'), fn ($q) => $q->where('class_label', $request->input('class')))
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->string('q') . '%'))
            ->orderBy('name')
            ->paginate($perPage);

        return StudentResource::collection($students);
    }

    public function store(StoreStudentRequest $request)
    {
        $data = $request->validated();
        $schoolId = $request->user()->school_id;

        // users.email is unique platform-wide (not per-school), so an email
        // already in use elsewhere needs a clear error instead of a raw
        // constraint violation — check this before we touch the database.
        $existing = User::where('email', $data['parent_email'])->first();

        if ($existing && (int) $existing->school_id !== (int) $schoolId) {
            throw ValidationException::withMessages([
                'parent_email' => ['This email is already registered at another school. Please use a different email for the parent.'],
            ]);
        }

        if ($existing && $existing->school_id === $schoolId && $existing->role !== 'parent') {
            throw ValidationException::withMessages([
                'parent_email' => ['This email belongs to a staff account at your school. Please use a different email for the parent.'],
            ]);
        }

        $newParent = null; // only set (and only invited) if we create a brand new parent user

        $student = DB::transaction(function () use ($data, $schoolId, $existing, &$newParent) {
            $student = Student::create($data); // school_id auto-filled by trait

            $parent = $existing;

            if (! $parent) {
                // Unusable random password — the real one is set via the invite link.
                $parent = User::create([
                    'school_id' => $schoolId,
                    'name' => $data['parent_name'] ?: 'Parent/Guardian',
                    'email' => $data['parent_email'],
                    'phone' => $data['parent_phone'] ?? null,
                    'password' => Str::random(32),
                    'role' => 'parent',
                ]);
                $newParent = $parent;
            }

            // firstOrCreate covers the sibling case — same parent, another child —
            // without erroring on the (user_id, student_id) unique constraint.
            Guardian::firstOrCreate([
                'school_id' => $schoolId,
                'user_id' => $parent->id,
                'student_id' => $student->id,
            ], [
                'relationship' => 'Parent',
            ]);

            return $student;
        });

        // Sent after commit so a rolled-back student never triggers a stray invite.
        if ($newParent) {
            $token = Password::createToken($newParent);
            $newParent->notify(new SetPasswordNotification($token, isInvite: true, schoolSlug: $request->user()->school->subdomain));
        }

        return (new StudentResource($student))->response()->setStatusCode(201);
    }

    public function show(Student $student)
    {
        $this->authorize('view', $student); // parents limited to their own children
        return new StudentResource($student);
    }

    public function update(StoreStudentRequest $request, Student $student)
    {
        $this->authorize('update', $student);
        $student->update($request->validated());
        return new StudentResource($student);
    }

    public function destroy(Student $student)
    {
        $this->authorize('delete', $student);
        $student->delete();
        return response()->json(['data' => ['message' => 'Student removed']]);
    }
}