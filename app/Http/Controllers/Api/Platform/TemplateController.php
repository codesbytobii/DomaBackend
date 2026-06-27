<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Http\Resources\TemplateResource;
use App\Models\ReportCardTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Super Admin template library. Templates are platform-wide; `packages` controls
 * which subscription plans may use each one.
 */
class TemplateController extends Controller
{
    public function index()
    {
        return TemplateResource::collection(ReportCardTemplate::orderBy('id')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:200'],
            'base' => ['required', 'in:classic,modern,minimal,branded'],
            'packages' => ['required', 'array', 'min:1'],
            'packages.*' => ['in:Starter,School Suite,Full School'],
        ]);
        $data['key'] = Str::slug($data['name']) . '-' . Str::lower(Str::random(4));

        $template = ReportCardTemplate::create($data);
        return (new TemplateResource($template))->response()->setStatusCode(201);
    }

    public function update(Request $request, ReportCardTemplate $template)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:200'],
            'packages' => ['sometimes', 'array', 'min:1'],
            'packages.*' => ['in:Starter,School Suite,Full School'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $template->update($data);
        return new TemplateResource($template);
    }

    public function destroy(ReportCardTemplate $template)
    {
        $template->delete();
        return response()->json(['data' => ['message' => 'Template removed']]);
    }
}
