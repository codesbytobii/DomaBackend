<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard: ->middleware('module:fees')
 *
 * Blocks the request unless the logged-in user's school is on a
 * subscription plan whose `features` array includes this module slug. This
 * is the actual enforcement behind what a plan's feature checklist shows on
 * the Subscriptions page — that checklist was previously just descriptive;
 * this is what makes it real.
 *
 * Deliberately fails CLOSED: a school with no plan, or whose plan was
 * deleted out from under them (subscription_plan_id nulled), is denied
 * rather than let through — same posture as IdentifyTenant deriving tenancy
 * only from the authenticated user, never trusting an absent/ambiguous
 * state as "fine".
 *
 * Downgrades never touch data: this only gates the route, so a school
 * moved off a module and later back onto it sees the exact same records
 * they had before, untouched.
 */
class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();

        // super_admin doesn't hit tenant-scoped module routes at all (they
        // live under the separate /platform group), but guard anyway rather
        // than assume.
        if (! $user || $user->isSuperAdmin()) {
            return $next($request);
        }

        $features = $user->school?->subscriptionPlan?->features ?? [];

        if (! in_array($module, $features, true)) {
            abort(403, "Your school's current plan doesn't include this feature. Ask your school admin to upgrade the subscription.");
        }

        return $next($request);
    }
}