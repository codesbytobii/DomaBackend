<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    /** Admin: paginated, filterable list + collection summary. */
    public function index(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $perPage = min((int) $request->input('per_page', 20), 100);

        $invoices = Invoice::with('student:id,name,class_label')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('name', 'like', '%' . $request->string('q') . '%')))
            ->latest('id')
            ->paginate($perPage);

        return InvoiceResource::collection($invoices);
    }

    public function summary(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        // Single aggregate query — cheap even with many invoices.
        $agg = Invoice::selectRaw('SUM(total_amount) total, SUM(paid_amount) paid, SUM(balance) outstanding,
            COUNT(*) invoices_count,
            SUM(status="paid") paid_count, SUM(status="partial") partial_count, SUM(status="unpaid") unpaid_count')
            ->first();

        return response()->json(['data' => [
            'total_expected' => (int) $agg->total,
            'total_paid' => (int) $agg->paid,
            'outstanding' => (int) $agg->outstanding,
            'invoices_count' => (int) $agg->invoices_count,
            'paid_count' => (int) $agg->paid_count,
            'partial_count' => (int) $agg->partial_count,
            'unpaid_count' => (int) $agg->unpaid_count,
        ]]);
    }

    public function show(Invoice $invoice)
    {
        $this->authorize('view', $invoice); // parent limited to their child's invoice
        return new InvoiceResource($invoice->load('payments', 'student:id,name,class_label'));
    }

    /** Invoices for one student — used by the parent portal (own children only). */
    public function forStudent(\App\Models\Student $student)
    {
        $this->authorize('view', $student); // StudentPolicy: guardian or staff
        $invoices = $student->invoices()->with('payments')->latest('id')->get();
        return InvoiceResource::collection($invoices);
    }

    /** Admin records an offline payment (cash/transfer/POS). */
    public function recordPayment(Request $request, Invoice $invoice)
    {
        $this->authorize('manage', Invoice::class);
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:' . max(1, $invoice->balance)],
            'method' => ['required', 'in:cash,transfer,pos,ussd,paystack'],
        ]);

        DB::transaction(function () use ($invoice, $data) {
            Payment::create([
                'invoice_id' => $invoice->id,
                'amount' => $data['amount'],
                'method' => $data['method'],
                'reference' => 'MAN-' . Str::upper(Str::random(10)),
                'status' => 'success',
                'paid_at' => now(),
            ]);
            $invoice->recalculate();
        });

        return new InvoiceResource($invoice->fresh('payments'));
    }
}
