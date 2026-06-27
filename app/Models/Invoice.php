<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'school_id', 'student_id', 'term_id', 'invoice_no',
        'total_amount', 'paid_amount', 'balance', 'status', 'due_date',
    ];
    protected function casts(): array { return ['due_date' => 'date']; }

    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }

    /** Recompute paid/balance/status from successful payments. Call inside a txn. */
    public function recalculate(): void
    {
        $paid = $this->payments()->where('status', 'success')->sum('amount');
        $this->paid_amount = $paid;
        $this->balance = $this->total_amount - $paid;
        $this->status = $this->balance <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');
        $this->save();
    }
}
