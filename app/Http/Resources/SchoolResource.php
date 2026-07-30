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
            // The current plan's module features — drives which nav items the
            // frontend shows. The backend enforces this independently via
            // EnsureModuleEnabled; this is just so the UI doesn't show a link
            // that would 403.
            'plan_features' => $this->subscriptionPlan?->features ?? [],
            'status' => $this->status,
            'motto' => $this->motto,
            'address' => $this->address,
            'default_template_id' => $this->default_template_id,
        ];
    }
}