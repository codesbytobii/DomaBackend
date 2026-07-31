<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriptionPlanResource;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The subscription catalog super_admin manages under Platform > Subscriptions.
 * Plans are created here once, then picked from a list at school onboarding
 * (SchoolController::store) — not typed in fresh per school.
 */
class SubscriptionPlanController extends Controller
{
    // Module slugs a plan can grant — mirrors the module catalogue schools
    // actually have (results, fees, attendance, etc.). Kept here as the one
    // source of truth; the frontend mirrors these labels for display.
    public const MODULES = [
        'results' => 'Results Management',
        'fees' => 'Fees & Finance',
        'attendance' => 'Attendance',
        'parent_portal' => 'Parent Portal',
        'communication' => 'Communication (SMS/Email)',
        'timetable' => 'Timetable',
        'hr_payroll' => 'HR & Payroll',
        'lms' => 'LMS',
        'library' => 'Library',
        'hostel' => 'Hostel / Boarding',
        'analytics' => 'Analytics Dashboard',
    ];

    public function index()
    {
        $plans = SubscriptionPlan::withCount('schools')->orderBy('mrr')->get();
        return SubscriptionPlanResource::collection($plans);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $plan = SubscriptionPlan::create($data);
        return (new SubscriptionPlanResource($plan))->response()->setStatusCode(201);
    }

    public function update(Request $request, SubscriptionPlan $subscriptionPlan)
    {
        $data = $this->validated($request, $subscriptionPlan->id);
        $subscriptionPlan->update($data);
        return new SubscriptionPlanResource($subscriptionPlan);
    }

    /**
     * Blocked while any school is actively subscribed — deactivate instead
     * of deleting a plan schools still reference. (The FK is nullOnDelete so
     * this wouldn't corrupt anything if forced, but a plan quietly
     * disappearing out from under a paying school is a billing-clarity
     * problem, not just a data-integrity one.)
     */
    public function destroy(SubscriptionPlan $subscriptionPlan)
    {
        $inUse = $subscriptionPlan->schools()->count();
        if ($inUse > 0) {
            throw ValidationException::withMessages([
                'plan' => ["{$inUse} school(s) are currently on this plan. Deactivate it or move them to a different plan first."],
            ]);
        }

        SubscriptionPlan::destroy($subscriptionPlan->id);
        return response()->json(['data' => ['message' => 'Plan deleted']]);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'mrr' => ['required', 'integer', 'min:0'],
            'features' => ['required', 'array', 'min:1'],
            'features.*' => ['string', 'in:' . implode(',', array_keys(self::MODULES))],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return $data;
    }
}