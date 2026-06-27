<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaystackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Public endpoint (no auth) — Paystack calls it server-to-server. Security comes
 * from verifying the HMAC signature over the RAW body. Processing is idempotent:
 * a duplicated webhook for an already-successful payment is a no-op.
 *
 * Note: this route is NOT tenant-scoped (no logged-in user); we resolve the
 * school from the payment record and bypass the global scope explicitly.
 */
class PaystackWebhookController extends Controller
{
    public function __construct(private PaystackService $paystack) {}

    public function handle(Request $request)
    {
        if (! $this->paystack->isValidWebhook($request->getContent(), $request->header('x-paystack-signature'))) {
            abort(401, 'Invalid signature');
        }

        $event = $request->input('event');
        $reference = data_get($request->all(), 'data.reference');

        if ($event === 'charge.success' && $reference) {
            // withoutGlobalScopes: no authenticated tenant on a webhook.
            $payment = Payment::withoutGlobalScopes()->where('reference', $reference)->first();

            if ($payment && $payment->status !== 'success') {
                DB::transaction(function () use ($payment) {
                    $payment->update(['status' => 'success', 'paid_at' => now()]);
                    $invoice = $payment->invoice()->withoutGlobalScopes()->first();
                    if ($invoice) $invoice->recalculate();
                });
            }
        }

        return response()->json(['status' => 'ok']); // always 200 so Paystack stops retrying
    }
}
