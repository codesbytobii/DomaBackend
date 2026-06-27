<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Termii SMS client (Nigerian SMS gateway). Network calls happen inside a queued
 * job (SendSmsJob) so a slow gateway never blocks the request that triggered it.
 */
class TermiiService
{
    public function send(string $to, string $message): void
    {
        $key = config('services.termii.key');
        if (! $key) {
            Log::info("[SMS mock] to=$to msg=$message"); // no key in dev -> just log
            return;
        }

        Http::acceptJson()->post('https://api.ng.termii.com/api/sms/send', [
            'to' => $to,
            'from' => config('services.termii.sender', 'Sembly'),
            'sms' => $message,
            'type' => 'plain',
            'channel' => 'generic',
            'api_key' => $key,
        ]);
    }
}
