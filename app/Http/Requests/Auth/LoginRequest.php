<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            // Present when logging in from a tenant-scoped page (/{slug}/login);
            // absent on the bare /login page, which is super_admin-only.
            'school_slug' => ['nullable', 'string', 'max:40'],
        ];
    }
}