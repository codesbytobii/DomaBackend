<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class ResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'student_name' => $this->whenLoaded('student', fn () => $this->student?->name),
            'reg_number' => $this->whenLoaded('student', fn () => $this->student?->reg_number),
            'subject_id' => $this->subject_id,
            'ca1' => $this->ca1, 'ca2' => $this->ca2, 'exam' => $this->exam,
            'total' => $this->total, 'grade' => $this->grade, 'position' => $this->position,
            'status' => $this->status,
        ];
    }
}
