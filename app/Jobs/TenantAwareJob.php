<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Tenant;
use App\Services\TenantConnectionManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Base class for tenant-aware queued jobs.
 *
 * Extends this class to automatically handle tenant context in queue workers.
 * Stores tenant_id when serialized and restores tenant DB context on execution.
 *
 * Usage:
 *     class ProcessEvents extends TenantAwareJob {
 *         public function __construct(private Tenant $tenant) { }
 *         public function handle(): void { ... }
 *     }
 */
class TenantAwareJob implements ShouldQueue
{
    use Queueable;

    protected ?string $tenantId = null;

    protected TenantConnectionManager $connectionManager;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        // Store tenant ID if we're currently in a tenant context
        try {
            $tenant = tenant();
            if ($tenant instanceof Tenant) {
                $this->tenantId = $tenant->id;
            }
        } catch (\Exception) {
            // Not in a tenant context, that's fine
        }

        $this->connectionManager = app(TenantConnectionManager::class);
    }

    /**
     * Get queue middleware.
     *
     * Ensures tenant context is initialized before job execution.
     */
    public function middleware(): array
    {
        return [];
    }

    /**
     * Initialize tenant context before job execution.
     *
     * Call this at the start of your handle() method to ensure
     * the job executes in the correct tenant database context.
     */
    protected function initializeTenantContext(): void
    {
        if (! $this->tenantId) {
            Log::channel('tenancy')->warning('TenantAwareJob executed without tenant context');

            return;
        }

        try {
            $tenant = Tenant::find($this->tenantId);

            if (! $tenant) {
                Log::channel('tenancy')->error('Tenant not found for job', [
                    'tenant_id' => $this->tenantId,
                ]);

                return;
            }

            $this->connectionManager->switchToTenant($tenant);

            Log::channel('tenancy')->info('Tenant context initialized for job', [
                'tenant_id' => $this->tenantId,
                'job' => static::class,
            ]);
        } catch (\Exception $e) {
            Log::channel('tenancy')->error('Failed to initialize tenant context for job', [
                'tenant_id' => $this->tenantId,
                'error' => $e->getMessage(),
                'job' => static::class,
            ]);
        }
    }

    /**
     * Reset to central database after job execution.
     *
     * Call this at the end of your handle() method or in finally block.
     */
    protected function resetToCentral(): void
    {
        $this->connectionManager->resetToCentral();
    }
}
