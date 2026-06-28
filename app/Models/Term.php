<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Term extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'school_id', 'academic_session_id', 'name',
        'is_current', 'is_open', 'starts_on', 'ends_on',
    ];

    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'is_open'    => 'boolean',
            'starts_on'  => 'date',
            'ends_on'    => 'date',
        ];
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}