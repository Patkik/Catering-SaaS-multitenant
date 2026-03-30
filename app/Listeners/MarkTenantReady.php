<?php

declare(strict_types=1);

namespace App\Listeners;

use Stancl\Tenancy\Events\DatabaseMigrated;

class MarkTenantReady
{
    public function handle(DatabaseMigrated $event): void
    {
        $tenant = $event->tenant;

        if ($tenant) {
            $tenant->markReady();
        }
    }
}
