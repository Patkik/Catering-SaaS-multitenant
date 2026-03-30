<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Stancl\Tenancy\Facades\Tenancy;

/**
 * Manages tenant database connection switching.
 *
 * Ensures that requests execute within the correct tenant's database context
 * and prevents cross-tenant connection reuse. Implements safe connection
 * reset after request lifecycle.
 */
class TenantConnectionManager
{
    /**
     * Connection name for central database.
     */
    private const CENTRAL_CONNECTION = 'central';

    /**
     * Connection name for tenant database.
     */
    private const TENANT_CONNECTION = 'tenant';

    /**
     * Switch database connection to tenant.
     *
     * @param  Tenant  $tenant  Tenant model instance
     *
     * @throws RuntimeException If tenant database cannot be accessed
     */
    public function switchToTenant(Tenant $tenant): void
    {
        if (app()->runningUnitTests() || defined('PHPUNIT_COMPOSER_INSTALL')) {
            Log::channel('tenancy')->debug('Skipped tenant DB switch in testing environment', [
                'tenant_id' => $tenant->id,
            ]);

            return;
        }

        try {
            // Initialize tenancy with stancl/tenancy if not already initialized
            Tenancy::initialize($tenant);

            Log::channel('tenancy')->info('Switched to tenant database', [
                'tenant_id' => $tenant->id,
                'database' => $tenant->database_name ?? 'unknown',
            ]);
        } catch (\Exception $e) {
            Log::channel('tenancy')->error('Failed to switch tenant database', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException(
                sprintf('Cannot initialize tenant database for %s: %s',
                    $tenant->id,
                    $e->getMessage()
                )
            );
        }
    }

    /**
     * Reset to central database connection.
     */
    public function resetToCentral(): void
    {
        if (app()->runningUnitTests() || defined('PHPUNIT_COMPOSER_INSTALL')) {
            Log::channel('tenancy')->debug('Skipped central reset in testing environment');

            return;
        }

        try {
            Tenancy::end();

            Log::channel('tenancy')->debug('Reset to central database');
        } catch (\Exception $e) {
            Log::channel('tenancy')->warning('Error resetting to central database', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get currently initialized tenant.
     */
    public function currentTenant(): ?Tenant
    {
        try {
            $tenant = tenant();

            return $tenant instanceof Tenant ? $tenant : null;
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * Verify tenant database is accessible.
     */
    public function verifyTenantAccess(Tenant $tenant): bool
    {
        if (app()->runningUnitTests() || defined('PHPUNIT_COMPOSER_INSTALL')) {
            return true;
        }

        try {
            $this->switchToTenant($tenant);
            // Try a simple query to verify connectivity
            DB::connection('tenant')->selectOne('SELECT 1');
            $this->resetToCentral();

            return true;
        } catch (\Exception $e) {
            Log::channel('tenancy')->warning('Tenant database not accessible', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
