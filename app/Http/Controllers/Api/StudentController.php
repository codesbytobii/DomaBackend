<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use Illuminate\Http\Request;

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
        $student = Student::create($request->validated()); // school_id auto-filled by trait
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
