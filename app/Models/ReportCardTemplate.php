<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportCardTemplate extends Model
{
    protected $fillable = ['key', 'name', 'description', 'base', 'packages', 'is_active'];
    protected function casts(): array { return ['packages' => 'array', 'is_active' => 'boolean']; }

    public function availableFor(string $plan): bool
    {
        return in_array($plan, $this->packages ?? []);
    }
}
