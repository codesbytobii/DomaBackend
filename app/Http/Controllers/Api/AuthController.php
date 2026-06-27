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

        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            // Same generic message whether the email or password is wrong.
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password'],
            ]);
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
