<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicSession extends Model
{
    use BelongsToTenant;

    protected $fillable = ['school_id', 'name', 'start_date', 'end_date', 'is_current'];
    protected function casts(): array { return ['is_current' => 'boolean', 'start_date' => 'date', 'end_date' => 'date']; }

    public function terms(): HasMany { return $this->hasMany(Term::class); }
}
