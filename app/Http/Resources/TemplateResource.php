<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class TemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->key, 'key' => $this->key, 'name' => $this->name,
            'desc' => $this->description, 'base' => $this->base,
            'packages' => $this->packages, 'is_active' => $this->is_active,
        ];
    }
}
