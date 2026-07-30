<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class PlatformSchoolResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'subdomain' => $this->subdomain,
            'plan' => $this->plan, 'subscription_plan_id' => $this->subscription_plan_id,
            'status' => $this->status, 'mrr' => $this->mrr,
            'students' => $this->when(isset($this->students_count), fn () => $this->students_count),
            'owner' => $this->when(isset($this->owner_name), fn () => $this->owner_name),
            'renews_at' => $this->renews_at?->toDateString(),
        ];
    }
}