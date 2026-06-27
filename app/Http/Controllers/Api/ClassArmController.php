<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClassArmResource;
use App\Models\ClassArm;
use Illuminate\Http\Request;

class ClassArmController extends Controller
{
    public function index(Request $request)
    {
        // Teachers see only the classes they teach / are form teacher of.
        $user = $request->user();
        $query = ClassArm::query()->with('formTeacher')->withCount('students');

        if ($user->isTeacher()) {
            $taught = $user->teachingAssignments()->pluck('class_arm_id');
            $query->where(function ($q) use ($user, $taught) {
                $q->whereIn('id', $taught)->orWhere('form_teacher_id', $user->id);
            });
        }

        return ClassArmResource::collection($query->orderBy('label')->get());
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'class_name' => ['required', 'string', 'max:60'],
            'arm' => ['nullable', 'string', 'max:30'],
            'level' => ['required', 'in:Junior,Senior'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
            'form_teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'next_class_label' => ['nullable', 'string', 'max:60'],
        ]);
        $data['label'] = trim(($data['class_name'] ?? '') . ($data['arm'] ?? ''));

        $arm = ClassArm::create($data);
        return (new ClassArmResource($arm))->response()->setStatusCode(201);
    }

    public function update(Request $request, ClassArm $class)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'class_name' => ['sometimes', 'string', 'max:60'],
            'arm' => ['nullable', 'string', 'max:30'],
            'level' => ['sometimes', 'in:Junior,Senior'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
            'form_teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'next_class_label' => ['nullable', 'string', 'max:60'],
        ]);
        if (isset($data['class_name']) || array_key_exists('arm', $data)) {
            $data['label'] = trim(($data['class_name'] ?? $class->class_name) . ($data['arm'] ?? $class->arm));
        }
        $class->update($data);
        return new ClassArmResource($class->fresh('formTeacher')->loadCount('students'));
    }

    public function destroy(Request $request, ClassArm $class)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $class->delete();
        return response()->json(['data' => ['message' => 'Class removed']]);
    }
}
