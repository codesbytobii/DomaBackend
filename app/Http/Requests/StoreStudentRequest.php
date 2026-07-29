<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Only staff can add students; parents/teachers-as-parents cannot.
        return in_array($this->user()?->role, ['school_admin', 'super_admin']);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'class_arm_id' => ['nullable', 'integer', 'exists:class_arms,id'],
            'class_label' => ['required', 'string', 'max:40'],
            'gender' => ['nullable', 'in:Male,Female'],
            'reg_number' => ['nullable', 'string', 'max:40'],
            'parent_name' => ['nullable', 'string', 'max:120'],
            'parent_phone' => ['nullable', 'string', 'max:40'],
            // Required — this is where the parent's invite link is sent, so a
            // student can't be created without a way to reach their guardian.
            'parent_email' => ['required', 'email', 'max:160'],
        ];
    }
}