<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\SchoolResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * AuthController — token-based auth via Sanctum.
 *
 * login()  -> verifies credentials, issues a personal access token, returns the
 *             user + school + token. The frontend stores the token and sends it
 *             as `Authorization: Bearer <token>` on every request (see the
 *             frontend lib/axios.js interceptor).
 * me()     -> returns the current user (used to rehydrate the session on reload).
 * logout() -> revokes just the token used for this request.
 *
 * Response envelope is always { data: ... } to match the frontend.
 */
class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->input('email'))->first();
        $slug = $request->input('school_slug');

        // Same generic message for every failure mode below — invalid
        // credentials, wrong school, and a tenant user hitting the bare
        // /login page all look identical from the outside. This is what
        // makes the slug check actually strict rather than cosmetic: typing
        // a valid OTHER school's correctly-spelled slug, or the platform
        // login, with someone else's real credentials still fails here.
        $invalid = fn () => throw ValidationException::withMessages([
            'email' => ['Invalid email or password'],
        ]);

        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            $invalid();
        }

        if ($user->isSuperAdmin()) {
            // Super Admin only ever logs in via the bare, non-tenant /login —
            // never through a school's /{slug}/login page.
            if ($slug) {
                $invalid();
            }
        } else {
            // Every tenant role (school_admin, teacher, parent, student,
            // accountant) must log in through their own school's slug —
            // the bare /login page is no longer valid for them, and neither
            // is a different (even correctly-spelled) school's slug.
            if (! $slug || ! $user->school || strtolower($slug) !== strtolower($user->school->subdomain)) {
                $invalid();
            }
        }

        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'data' => [
                'user' => new UserResource($user),
                'school' => $user->school ? new SchoolResource($user->school) : null,
                'token' => $token,
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'user' => new UserResource($user),
                'school' => $user->school ? new SchoolResource($user->school) : null,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['data' => ['message' => 'Logged out']]);
    }
}