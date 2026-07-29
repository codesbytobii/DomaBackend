<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlatformSchoolResource;
use App\Models\School;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class SchoolController extends Controller
{
    private const PLAN_PRICE = ['Starter' => 35000, 'School Suite' => 90000, 'Full School' => 150000];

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
            'plan' => ['required', 'in:Starter,School Suite,Full School'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'unique:users,email'],
        ]);

        $owner = null;

        $school = DB::transaction(function () use ($data, &$owner) {
            $school = School::create([
                'name' => $data['name'],
                'slug' => $data['subdomain'],
                'subdomain' => $data['subdomain'],
                'plan' => $data['plan'],
                'status' => 'trial',
                'mrr' => self::PLAN_PRICE[$data['plan']] ?? 0,
                'trial_ends_at' => now()->addDays(14),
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

            return $school;
        });

        // Sent after the transaction commits so we never email an invite for a
        // school that ends up rolled back.
        $token = Password::createToken($owner);
        $owner->notify(new SetPasswordNotification($token, isInvite: true, schoolSlug: $school->subdomain));

        return (new PlatformSchoolResource($school))->response()->setStatusCode(201);
    }

    public function updatePlan(Request $request, School $school)
    {
        $data = $request->validate(['plan' => ['required', 'in:Starter,School Suite,Full School']]);
        $school->update(['plan' => $data['plan'], 'mrr' => self::PLAN_PRICE[$data['plan']] ?? 0]);
        return new PlatformSchoolResource($school);
    }

    public function suspend(School $school)
    {
        $school->update(['status' => 'suspended']);
        return response()->json(['data' => ['message' => 'School suspended']]);
    }
}