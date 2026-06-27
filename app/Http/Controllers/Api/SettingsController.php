<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SchoolResource;
use App\Models\GradeScale;
use App\Models\ReportCardTemplate;
use App\Services\GradingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function updateSchool(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $school = $request->user()->school;
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:140'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string', 'max:200'],
            'motto' => ['nullable', 'string', 'max:140'],
        ]);
        $school->update($data);
        return new SchoolResource($school);
    }

    public function gradeScale(Request $request)
    {
        $scale = app(GradingService::class)->scaleFor($request->user()->school_id);
        return response()->json(['data' => $scale]);
    }

    public function updateGradeScale(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'bands' => ['required', 'array', 'min:1'],
            'bands.*.grade' => ['required', 'string', 'max:4'],
            'bands.*.min' => ['required', 'integer', 'min:0', 'max:100'],
            'bands.*.max' => ['required', 'integer', 'min:0', 'max:100'],
            'bands.*.remark' => ['nullable', 'string', 'max:40'],
        ]);

        DB::transaction(function () use ($request, $data) {
            GradeScale::query()->delete(); // scoped to this school
            foreach ($data['bands'] as $b) {
                GradeScale::create($b + ['school_id' => $request->user()->school_id]);
            }
        });
        GradingService::flush($request->user()->school_id);

        return response()->json(['data' => ['message' => 'Grading scale updated']]);
    }

    /** Templates this school may use, with availability + current default flagged. */
    public function templates(Request $request)
    {
        $plan = $request->user()->school->plan;
        $default = $request->user()->school->default_template_id;

        $templates = ReportCardTemplate::where('is_active', true)->get()->map(fn ($t) => [
            'id' => $t->key, 'name' => $t->name, 'desc' => $t->description, 'base' => $t->base,
            'available' => $t->availableFor($plan),
            'is_default' => $t->key === $default,
        ]);

        return response()->json(['data' => ['plan' => $plan, 'templates' => $templates]]);
    }

    public function setDefaultTemplate(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $data = $request->validate(['template_id' => ['required', 'string']]);

        $template = ReportCardTemplate::where('key', $data['template_id'])->firstOrFail();
        // Enforce plan gating server-side — never trust the client to respect it.
        abort_unless($template->availableFor($request->user()->school->plan), 403,
            'This template is not available on your plan.');

        $request->user()->school->update(['default_template_id' => $template->key]);
        return response()->json(['data' => ['message' => 'Default template set']]);
    }
}
