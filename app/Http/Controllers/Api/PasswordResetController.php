<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    /** POST /auth/forgot-password — request a reset link. */
    public function forgot(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $request->input('email'))->first();

        // Always respond the same way whether or not the email exists,
        // so this endpoint can't be used to enumerate accounts.
        if ($user) {
            $token = Password::createToken($user);
            $user->notify(new SetPasswordNotification($token, isInvite: false, schoolSlug: $user->school?->subdomain));
        }

        return response()->json([
            'data' => ['message' => 'If that email exists, a reset link has been sent.'],
        ]);
    }

    /** POST /auth/reset-password — used for both invite-set and forgot-flow. */
    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $data,
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
                // Revoke any existing tokens so old sessions can't linger
                // alongside a freshly-set password.
                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json(['data' => ['message' => 'Password set successfully']]);
    }
}