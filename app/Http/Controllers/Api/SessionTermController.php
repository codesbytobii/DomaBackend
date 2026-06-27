<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SessionResource;
use App\Models\AcademicSession;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionTermController extends Controller
{
    public function index()
    {
        return SessionResource::collection(AcademicSession::with('terms')->latest('id')->get());
    }

    public function setCurrentTerm(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $data = $request->validate(['term_id' => ['required', 'integer', 'exists:terms,id']]);

        DB::transaction(function () use ($data) {
            Term::query()->update(['is_current' => false]);     // scoped to school by global scope
            $term = Term::findOrFail($data['term_id']);
            $term->update(['is_current' => true]);
            AcademicSession::query()->update(['is_current' => false]);
            AcademicSession::whereKey($term->academic_session_id)->update(['is_current' => true]);
        });

        return response()->json(['data' => ['message' => 'Current term updated']]);
    }
}
