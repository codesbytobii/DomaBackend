<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Student;
use Illuminate\Http\Request;

/**
 * Platform overview. The request has no tenant (Super Admin), so the global
 * TenantScope is inactive and these counts span every school.
 */
class StatsController extends Controller
{
    public function overview(Request $request)
    {
        return response()->json(['data' => [
            'total_schools' => School::count(),
            'active_subscriptions' => School::where('status', 'active')->count(),
            'mrr' => (int) School::where('status', 'active')->sum('mrr'),
            'students' => Student::count(),
        ]]);
    }
}
