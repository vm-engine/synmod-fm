<?php

declare(strict_types=1);

namespace VmEngine\Fm\Traits;

/*
 * With vm-engine/synapps-tenancy installed its TenantAware trait supplies the tenant
 * connection (Mode 3), the tenant_id stamp and the owner scope; without it this is empty.
 */
if (trait_exists(\VmEngine\Tenancy\Traits\TenantAware::class)) {
    trait TenantAware
    {
        use \VmEngine\Tenancy\Traits\TenantAware;
    }
} else {
    trait TenantAware {}
}
