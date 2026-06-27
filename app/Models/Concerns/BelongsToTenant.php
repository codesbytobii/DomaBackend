<?php

namespace App\Models\Concerns;

use App\Models\School;
use App\Models\Scopes\TenantScope;
use App\Support\Tenancy;

/**
 * BelongsToTenant — add `use BelongsToTenant;` to any model that stores a
 * school's data (Student, Invoice, Result, Attendance, …). It does two things:
 *
 *   1. Registers the global TenantScope so reads are auto-filtered by school.
 *   2. On create, auto-stamps the current school_id so you never have to set it
 *      by hand (and can't set it to the wrong school).
 *
 * The matching migration must include a `school_id` foreign key.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function ($model) {
            $tenancy = app(Tenancy::class);
            if ($tenancy->check() && empty($model->school_id)) {
                $model->school_id = $tenancy->id();
            }
        });
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }
}
