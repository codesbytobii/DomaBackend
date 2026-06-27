<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchoolResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'subdomain' => $this->subdomain,
            'plan' => $this->plan,
            'status' => $this->status,
            'motto' => $this->motto,
            'address' => $this->address,
            'default_template_id' => $this->default_template_id,
        ];
    }
}
