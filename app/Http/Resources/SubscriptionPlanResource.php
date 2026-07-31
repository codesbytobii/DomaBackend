<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'mrr' => $this->mrr,
            'billing_cycle' => $this->billing_cycle,
            'monthly_equivalent' => $this->monthlyEquivalent(),
            'features' => $this->features ?? [],
            'is_active' => $this->is_active,
            'schools_count' => $this->when(isset($this->schools_count), fn () => $this->schools_count),
        ];
    }
}