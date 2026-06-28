<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TermResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'academic_session_id' => $this->academic_session_id,
            'name'                => $this->name,
            'is_current'          => (bool) $this->is_current,
            'is_open'             => (bool) $this->is_open,
        ];
    }
}