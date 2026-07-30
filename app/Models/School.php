<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * School = tenant root. NOT tenant-scoped itself (managed by Super Admin).
 */
class School extends Model
{
    protected $fillable = [
        'name', 'slug', 'subdomain', 'plan', 'subscription_plan_id', 'status',
        'phone', 'email', 'address', 'motto', 'logo_url',
        'default_template_id', 'trial_ends_at', 'renews_at', 'mrr',
    ];

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime', 'renews_at' => 'datetime'];
    }

    public function users(): HasMany { return $this->hasMany(User::class); }
    public function students(): HasMany { return $this->hasMany(Student::class); }
    public function classArms(): HasMany { return $this->hasMany(ClassArm::class); }
    public function subjects(): HasMany { return $this->hasMany(Subject::class); }
    public function terms(): HasMany { return $this->hasMany(Term::class); }
    public function subscriptionPlan(): BelongsTo { return $this->belongsTo(SubscriptionPlan::class); }
}