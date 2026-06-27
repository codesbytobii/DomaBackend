<?php

namespace App\Jobs;

use App\Services\TermiiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Queued so blasting SMS to hundreds of parents doesn't tie up a web request.
 * Batched in chunks by the caller; retried a few times on transient failures.
 */
class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(public array $recipients, public string $message) {}

    public function handle(TermiiService $termii): void
    {
        foreach ($this->recipients as $phone) {
            if ($phone) $termii->send($phone, $this->message);
        }
    }
}
