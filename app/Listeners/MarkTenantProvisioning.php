<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\Tenant;
use Stancl\Tenancy\Events\TenantCreated;

class MarkTenantProvisioning
{
    public function handle(TenantCreated $event): void
    {
        $event->tenant->update([
            'database_name' => 'tenant_'.$event->tenant->id,
            'provisioning_status' => Tenant::STATUS_PROVISIONING,
            'provisioning_error' => null,
        ]);
    }
}
