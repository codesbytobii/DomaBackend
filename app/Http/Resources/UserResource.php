<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Shapes the user JSON exactly as the frontend store expects (see DEMO_USERS in
 * lib/mockData.js). Keeping the resource as the single source of the response
 * shape means the frontend never has to change when the DB columns do.
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'staff_number' => $this->staff_number,
            'school_id' => $this->school_id,
            'subject' => $this->subject,
            'form_class' => $this->form_class,
            'avatar_url' => $this->avatar_url,
        ];
    }
}