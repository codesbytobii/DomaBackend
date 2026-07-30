<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * SubscriptionPlan — the catalog super_admin manages under Platform > Subscriptions.
 * Schools pick one at onboarding (or get reassigned later) instead of a
 * one-off name/price typed in per school.
 */
class SubscriptionPlan extends Model
{
    protected $fillable = ['name', 'description', 'mrr', 'features', 'is_active'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function schools(): HasMany
    {
        return $this->hasMany(School::class);
    }
}