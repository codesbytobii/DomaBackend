<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'invoice_no' => $this->invoice_no,
            'student_id' => $this->student_id,
            'student_name' => $this->whenLoaded('student', fn () => $this->student?->name),
            'class_label' => $this->whenLoaded('student', fn () => $this->student?->class_label),
            'total_amount' => $this->total_amount, 'paid_amount' => $this->paid_amount,
            'balance' => $this->balance, 'status' => $this->status,
            'due_date' => $this->due_date?->toDateString(),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
        ];
    }
}
