<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reg_number' => $this->reg_number,
            'name' => $this->name,
            'gender' => $this->gender,
            'class_arm_id' => $this->class_arm_id,
            'class_label' => $this->class_label,
            'status' => $this->status,
            'parent_name' => $this->parent_name,
            'parent_phone' => $this->parent_phone,
            'avatar_url' => $this->avatar_url,
        ];
    }
}
