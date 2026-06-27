<?php

namespace App\Models\Scopes;

use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * TenantScope — automatically adds `where school_id = <current tenant>` to every
 * query on a model that uses the BelongsToTenant trait.
 *
 * This is the safety net of the whole SaaS: even if a developer forgets to scope
 * a query, a school can only ever read its own rows. When there is no active
 * tenant (Super Admin / platform context) the scope is skipped so platform code
 * can see across all schools.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenancy = app(Tenancy::class);

        if ($tenancy->check()) {
            $builder->where($model->getTable() . '.school_id', $tenancy->id());
        }
    }
}
