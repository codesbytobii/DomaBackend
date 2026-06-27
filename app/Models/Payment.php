<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['school_id', 'invoice_id', 'amount', 'method', 'reference', 'status', 'paid_at', 'meta'];
    protected function casts(): array { return ['paid_at' => 'datetime', 'meta' => 'array']; }

    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
}
