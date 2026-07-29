<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;

/**
 * PublicSchoolController — the only endpoint a not-yet-logged-in browser can
 * hit to resolve a tenant slug. Used by the tenant-scoped login,
 * forgot-password, and set-password pages to:
 *   1. Confirm the slug in the URL actually corresponds to a real school
 *      (a mistyped slug gets a 404, not a silently-rendered login form).
 *   2. Fetch just enough branding (name, logo) to render that school's page.
 *
 * Deliberately returns the bare minimum — never anything that helps someone
 * enumerate accounts or internal IDs.
 */
class PublicSchoolController extends Controller
{
    public function show(string $slug)
    {
        $school = School::where('subdomain', strtolower($slug))->first();

        if (! $school) {
            return response()->json([
                'message' => 'School not found.',
            ], 404);
        }

        return response()->json([
            'data' => [
                'name' => $school->name,
                'subdomain' => $school->subdomain,
                'logo_url' => $school->logo_url,
                'motto' => $school->motto,
            ],
        ]);
    }
}