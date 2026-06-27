<?php

namespace App\Http\Middleware;

use App\Support\Tenancy;
use Closure;
use Illuminate\Http\Request;

/**
 * IdentifyTenant — runs after auth:sanctum on tenant routes. It reads the
 * authenticated user's school_id and pins it as the current tenant, so the
 * global TenantScope filters every query for the rest of the request.
 *
 * Super Admins have no school, so the tenant stays null (they use the separate
 * /platform endpoints which intentionally see across all schools).
 *
 * Defence-in-depth: deriving the tenant from the *authenticated user* — never
 * from a client-supplied id or URL slug — means a logged-in school can't request
 * another school's data by changing the URL.
 */
class IdentifyTenant
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && ! $user->isSuperAdmin()) {
            app(Tenancy::class)->set($user->school_id);
        }

        return $next($request);
    }
}
