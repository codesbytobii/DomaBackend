<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlatformSchoolResource;
use App\Models\School;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class SchoolController extends Controller
{
    public function index(Request $request)
    {
        $schools = School::withCount('students')
            ->with(['users' => fn ($q) => $q->where('role', 'school_admin')->limit(1)])
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->string('q') . '%'))
            ->orderBy('name')->get()
            ->each(fn ($s) => $s->owner_name = $s->users->first()?->name);

        return PlatformSchoolResource::collection($schools);
    }

    public function show(School $school)
    {
        $school->loadCount('students');
        $school->owner_name = $school->users()->where('role', 'school_admin')->first()?->name;
        return new PlatformSchoolResource($school);
    }

    /** Onboard a school + its first admin atomically. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'subdomain' => ['required', 'alpha_dash', 'max:40', 'unique:schools,subdomain', 'not_in:platform,api,www,app'],
            // Selected from the catalog super_admin manages under
            // Platform > Subscriptions — no more typing a plan name/price
            // in fresh at onboarding time.
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            // Number of billing cycles this term runs for — e.g. an annual
            // plan with duration=2 runs for 2 years. Replaces the old fixed
            // 14-day trial, which nothing actually enforced anyway.
            'duration' => ['required', 'integer', 'min:1', 'max:60'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'unique:users,email'],
        ]);

        $plan = SubscriptionPlan::findOrFail($data['subscription_plan_id']);
        $months = $plan->cycleMonths() * $data['duration'];

        // Returning both records from the transaction (instead of assigning
        // $owner by reference from inside the closure) keeps them typed as
        // School/User directly, rather than starting as `null` and only
        // possibly becoming an object — which is what triggered the
        // "Expected type object, found null" warning on $owner->notify(...)
        // below.
        [$school, $owner] = DB::transaction(function () use ($data, $plan, $months) {
            $school = School::create([
                'name' => $data['name'],
                'slug' => $data['subdomain'],
                'subdomain' => $data['subdomain'],
                // name/mrr are a snapshot at signup time — editing the
                // catalog plan later doesn't retroactively change what this
                // school is shown as paying.
                'plan' => $plan->name,
                'mrr' => $plan->mrr,
                'subscription_plan_id' => $plan->id,
                // No more trial status — a school onboarded here has an
                // actual agreed term (duration x billing cycle), not an
                // unenforced free trial.
                'status' => 'active',
                'renews_at' => now()->addMonths($months),
            ]);

            // Password is an unusable random string — the owner sets their real
            // one via the invite link sent below.
            $owner = User::create([
                'school_id' => $school->id,
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => Str::random(32),
                'role' => 'school_admin',
            ]);

            return [$school, $owner];
        });

        // Sent after the transaction commits so we never email an invite for a
        // school that ends up rolled back.
        $token = Password::createToken($owner);
        $owner->notify(new SetPasswordNotification($token, isInvite: true, schoolSlug: $school->subdomain));

        return (new PlatformSchoolResource($school))->response()->setStatusCode(201);
    }

    /**
     * Reassigns a school to a different catalog plan and/or a new term
     * length. Like onboarding, this picks from the catalog rather than
     * accepting a free-form name/price — plan creation happens once, in the
     * catalog, not per school. This is also how a school on the old
     * trial status gets moved onto a real term: picking a plan + duration
     * here always sets status to active with a computed renews_at.
     */
    public function updatePlan(Request $request, School $school)
    {
        $data = $request->validate([
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'duration' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $plan = SubscriptionPlan::findOrFail($data['subscription_plan_id']);
        $months = $plan->cycleMonths() * $data['duration'];

        $school->update([
            'subscription_plan_id' => $plan->id,
            'plan' => $plan->name,
            'mrr' => $plan->mrr,
            'status' => $school->status === 'suspended' ? 'suspended' : 'active',
            'renews_at' => now()->addMonths($months),
        ]);

        return new PlatformSchoolResource($school);
    }

    public function suspend(School $school)
    {
        $school->update(['status' => 'suspended']);
        return response()->json(['data' => ['message' => 'School suspended']]);
    }

    /**
     * Permanently deletes a school and everything under it. Every tenant
     * table (students, results, fees, attendance, etc.) already cascades at
     * the DB level via school_id foreign keys — the one exception is
     * `users`, whose school_id is nullOnDelete (not cascade), so it's
     * cleared explicitly here first. Otherwise deleted-school staff/parent
     * accounts would linger with no school and permanently lock their email
     * addresses from ever being used again.
     *
     * This is irreversible — there is no soft-delete/undo. The frontend
     * should require typing the school's name to confirm before calling this.
     */
    public function destroy(School $school)
    {
        DB::transaction(function () use ($school) {
            $school->users()->update(['school_id' => null]);
            School::destroy($school->getKey());
        });

        return response()->json(['data' => ['message' => 'School deleted']]);
    }
}