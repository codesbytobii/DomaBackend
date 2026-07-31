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
    // How many months one billing cycle covers — used to (a) compute a
    // school's renews_at from a chosen duration, and (b) normalize price
    // to a monthly-equivalent for aggregate reporting on the Subscriptions
    // page (summing a ₦900,000 annual plan and a ₦35,000 monthly plan
    // directly would be meaningless otherwise).
    public const CYCLE_MONTHS = [
        'monthly' => 1,
        'quarterly' => 3,
        'biannual' => 6,
        'annual' => 12,
    ];

    protected $fillable = ['name', 'description', 'mrr', 'billing_cycle', 'features', 'is_active'];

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

    public function cycleMonths(): int
    {
        return self::CYCLE_MONTHS[$this->billing_cycle] ?? 1;
    }

    public function monthlyEquivalent(): int
    {
        return (int) round($this->mrr / $this->cycleMonths());
    }
}