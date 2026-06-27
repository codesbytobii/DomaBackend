<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaystackService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Parent-initiated online payment. We create a PENDING payment with a unique
 * reference (idempotency key) BEFORE redirecting to Paystack; the webhook later
 * flips it to success. Never mark paid from the browser callback alone.
 */
class PaymentController extends Controller
{
    public function __construct(private PaystackService $paystack) {}

    public function initialize(Request $request, Invoice $invoice)
    {
        $this->authorize('view', $invoice); // must be the parent's own child's invoice
        abort_if($invoice->balance <= 0, 422, 'This invoice is already settled.');

        $reference = 'SMB-' . Str::upper(Str::random(12));
        $payment = Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => $invoice->balance,
            'method' => 'paystack',
            'reference' => $reference,
            'status' => 'pending',
        ]);

        $res = $this->paystack->initialize(
            $request->user()->email,
            $invoice->balance,
            $reference,
            ['invoice_id' => $invoice->id, 'payment_id' => $payment->id]
        );

        return response()->json(['data' => [
            'reference' => $reference,
            'authorization_url' => $res['data']['authorization_url'] ?? null,
        ]]);
    }
}
