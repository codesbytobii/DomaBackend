<?php

namespace App\Support;

/**
 * Tenancy — holds the "current school" for the lifetime of one request.
 *
 * Registered as a singleton (see AppServiceProvider) so any model or scope can
 * ask "which school are we acting as?" without threading it through every call.
 * It is set by the IdentifyTenant middleware from the authenticated user.
 *
 * When schoolId is null we are NOT inside a tenant (e.g. the Super Admin / a
 * platform endpoint), and the global TenantScope simply does nothing.
 */
class Tenancy
{
    protected ?int $schoolId = null;

    public function set(?int $schoolId): void
    {
        $this->schoolId = $schoolId;
    }

    public function id(): ?int
    {
        return $this->schoolId;
    }

    /** True when a tenant is active (so the scope should filter). */
    public function check(): bool
    {
        return ! is_null($this->schoolId);
    }
}
