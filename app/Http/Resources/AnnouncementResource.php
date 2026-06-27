<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class AnnouncementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'title' => $this->title, 'body' => $this->body,
            'channel' => $this->channel, 'audience' => $this->audience,
            'recipients_count' => $this->recipients_count,
            'sent_by' => $this->whenLoaded('sender', fn () => $this->sender?->name),
            'sent_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
