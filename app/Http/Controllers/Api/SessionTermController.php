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
    /** List all sessions with their terms for this school */
    public function index()
    {
        $sessions = AcademicSession::with('terms')
            ->latest('id')
            ->get();

        return SessionResource::collection($sessions);
    }

    /** Create a new academic session */
    public function storeSession(Request $request)
    {
        abort_unless(
            $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
            403
        );

        $data = $request->validate([
            'name'       => ['required', 'string', 'max:20'],
            'start_date' => ['nullable', 'date'],
            'end_date'   => ['nullable', 'date'],
        ]);

        $session = AcademicSession::create([
            'school_id'  => $request->user()->school_id,
            'name'       => $data['name'],
            'start_date' => $data['start_date'] ?? null,
            'end_date'   => $data['end_date'] ?? null,
            'is_current' => false,
        ]);

        return response()->json([
            'data' => [
                'id'         => $session->id,
                'name'       => $session->name,
                'is_current' => $session->is_current,
                'terms'      => [],
            ],
        ], 201);
    }

    /** Create a new term inside a session */
    public function storeTerm(Request $request, AcademicSession $session)
    {
        abort_unless(
            $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
            403
        );

        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
        ]);

        $term = Term::create([
            'school_id'          => $request->user()->school_id,
            'academic_session_id' => $session->id,
            'name'               => $data['name'],
            'is_current'         => false,
            'is_open'            => false,
        ]);

        return response()->json([
            'data' => [
                'id'                  => $term->id,
                'name'                => $term->name,
                'is_current'          => $term->is_current,
                'is_open'             => $term->is_open,
                'academic_session_id' => $term->academic_session_id,
            ],
        ], 201);
    }

    /** Set a term as the current active term (for attendance, fees, etc.) */
    public function setCurrentTerm(Request $request)
    {
        abort_unless(
            $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
            403
        );

        $data = $request->validate([
            'term_id' => ['required', 'integer', 'exists:terms,id'],
        ]);

        DB::transaction(function () use ($data) {
            Term::query()->update(['is_current' => false]);
            $term = Term::findOrFail($data['term_id']);
            $term->update(['is_current' => true]);

            AcademicSession::query()->update(['is_current' => false]);
            AcademicSession::whereKey($term->academic_session_id)
                ->update(['is_current' => true]);
        });

        return response()->json(['data' => ['message' => 'Current term updated.']]);
    }

    /** Open a term so teachers can enter results */
    public function openTerm(Request $request, Term $term)
    {
        abort_unless(
            $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
            403
        );

        $term->update(['is_open' => true]);

        return response()->json([
            'data' => ['message' => "{$term->name} is now open for result entry."],
        ]);
    }

    /** Close a term to lock result entry */
    public function closeTerm(Request $request, Term $term)
    {
        abort_unless(
            $request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(),
            403
        );

        $term->update(['is_open' => false]);

        return response()->json([
            'data' => ['message' => "{$term->name} has been closed. Results are now locked."],
        ]);
    }
}