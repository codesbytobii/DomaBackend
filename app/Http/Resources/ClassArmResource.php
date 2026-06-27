<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassArmResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'class_name' => $this->class_name,
            'arm' => $this->arm,
            'label' => $this->label,
            'level' => $this->level,
            'capacity' => $this->capacity,
            'form_teacher_id' => $this->form_teacher_id,
            'form_teacher' => $this->whenLoaded('formTeacher', fn () => $this->formTeacher?->name),
            'next_class_label' => $this->next_class_label,
            'students' => $this->when(isset($this->students_count), fn () => $this->students_count),
        ];
    }
}
