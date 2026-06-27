<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Term extends Model
{
    use BelongsToTenant;

    protected $fillable = ['school_id', 'academic_session_id', 'name', 'is_current', 'starts_on', 'ends_on'];
    protected function casts(): array { return ['is_current' => 'boolean', 'starts_on' => 'date', 'ends_on' => 'date']; }

    public function session(): BelongsTo { return $this->belongsTo(AcademicSession::class, 'academic_session_id'); }
}
