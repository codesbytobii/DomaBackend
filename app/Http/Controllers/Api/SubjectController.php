<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubjectResource;
use App\Models\Subject;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function index()
    {
        return SubjectResource::collection(Subject::orderBy('name')->get());
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'code' => ['nullable', 'string', 'max:10'],
        ]);
        $subject = Subject::create($data);
        return (new SubjectResource($subject))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, Subject $subject)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $subject->delete();
        return response()->json(['data' => ['message' => 'Subject removed']]);
    }
}
