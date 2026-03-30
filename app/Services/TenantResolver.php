<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Resolves tenant from route parameters and validates tenant existence.
 *
 * Implements path-based tenant resolution: `/tenant/{tenant_name}`.
 * Validates tenant is provisioned and accessible before initialization.
 */
class TenantResolver
{
    /**
     * Resolve tenant from request route parameter.
     *
     * Looks for 'tenant' route parameter and validates the tenant exists
     * in the central database and is in 'ready' provisioning state.
     *
     * @param  Request  $request  The HTTP request
     * @return Tenant The resolved tenant model
     *
     * @throws RuntimeException If tenant not found, not ready, or invalid
     */
    public function resolveFromRequest(Request $request): Tenant
    {
        $tenantIdentifier = $request->route('tenant');

        if (! $tenantIdentifier) {
            Log::channel('tenancy')->warning('No tenant identifier in route');
            throw new RuntimeException('No tenant identifier provided in route');
        }

        $tenant = $this->findTenantById($tenantIdentifier);

        if (! $tenant) {
            Log::channel('tenancy')->warning('Tenant not found', [
                'identifier' => $tenantIdentifier,
            ]);
            throw new RuntimeException(sprintf('Tenant "%s" not found', $tenantIdentifier));
        }

        if (! $tenant->isAvailableForRequests()) {
            Log::channel('tenancy')->warning('Tenant not ready for use', [
                'tenant_id' => $tenant->id,
                'status' => $tenant->provisioning_status,
                'is_active' => $tenant->is_active,
                'identifier' => $tenantIdentifier,
            ]);
            throw new RuntimeException(
                sprintf(
                    'Tenant "%s" is not ready. Current status: %s',
                    $tenantIdentifier,
                    $tenant->provisioning_status
                )
            );
        }

        Log::channel('tenancy')->info('Tenant resolved successfully', [
            'tenant_id' => $tenant->id,
            'identifier' => $tenantIdentifier,
        ]);

        return $tenant;
    }

    /**
     * Find tenant by immutable tenant ID.
     */
    private function findTenantById(string $identifier): ?Tenant
    {
        return Tenant::query()
            ->where('id', $identifier)
            ->first();
    }

}
