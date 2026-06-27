<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Thin Paystack client. Amounts are passed in Naira and converted to kobo here.
 * Webhook signatures are verified with HMAC-SHA512 over the RAW body using the
 * secret key — never trust a webhook without this check.
 */
class PaystackService
{
    private string $secret;

    public function __construct()
    {
        $this->secret = (string) config('services.paystack.secret');
    }

    public function initialize(string $email, int $amountNaira, string $reference, array $metadata = []): array
    {
        $res = Http::withToken($this->secret)
            ->acceptJson()
            ->post('https://api.paystack.co/transaction/initialize', [
                'email' => $email,
                'amount' => $amountNaira * 100, // kobo
                'reference' => $reference,
                'metadata' => $metadata,
                'callback_url' => config('services.paystack.callback_url'),
            ]);

        return $res->json();
    }

    public function verify(string $reference): array
    {
        return Http::withToken($this->secret)->acceptJson()
            ->get("https://api.paystack.co/transaction/verify/{$reference}")
            ->json();
    }

    /** Verify a webhook payload's signature header against the raw request body. */
    public function isValidWebhook(string $rawBody, ?string $signature): bool
    {
        if (! $signature) return false;
        return hash_equals(hash_hmac('sha512', $rawBody, $this->secret), $signature);
    }
}
