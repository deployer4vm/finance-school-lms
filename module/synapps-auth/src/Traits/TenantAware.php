<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

/*
 * Every auth model uses this trait. Multi-tenancy is optional: when
 * vm-engine/synapps-tenancy is installed, its TenantAware trait supplies the
 * behaviour (tenant connection, tenant_id stamping and scoping); when it is
 * not, this is an empty trait and the models behave exactly as before.
 * synapps-auth itself contains no tenancy logic.
 */
if (trait_exists(\VmEngine\Tenancy\Traits\TenantAware::class)) {
    trait TenantAware
    {
        use \VmEngine\Tenancy\Traits\TenantAware;
    }
} else {
    trait TenantAware {}
}
