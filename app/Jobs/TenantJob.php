<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Tenant;
use App\Services\TenantConnectionManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Trait for jobs that need to execute within a tenant context.
 *
 * This trait:
 * - Automatically captures the current tenant during job dispatch
 * - Restores tenant context when the job executes
 * - Ensures the job runs against the correct tenant database
 * - Cleans up tenant context after execution
 *
 * Usage:
 *   class MyTenantJob implements ShouldQueue
 *   {
 *       use TenantJob;
 *       // ... job code ...
 *   }
 */
trait TenantJob
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The tenant ID this job should execute within.
     */
    public ?string $tenantId = null;

    /**
     * Capture tenant context when job is dispatched.
     *
     * Override the standard middleware() method to pass current tenant to queue workers.
     */
    public function middleware(): array
    {
        // Capture current tenant when job is enqueued (if not already set)
        if (! $this->tenantId) {
            try {
                $tenant = tenant();
                if ($tenant && $tenant instanceof Tenant) {
                    $this->tenantId = $tenant->id;
                    Log::channel('tenancy')->info('Tenant job queued with context', [
                        'job' => static::class,
                        'tenant_id' => $this->tenantId,
                    ]);
                }
            } catch (\Exception $e) {
                Log::channel('tenancy')->debug('No tenant context when queuing job', [
                    'job' => static::class,
                    'reason' => $e->getMessage(),
                ]);
            }
        }

        return [];
    }

    /**
     * Handle the job within tenant context.
     *
     * This method is called by Laravel's queue worker. It restores the tenant context
     * before the job's handle() method is called, then cleans up afterward.
     *
     * This is called by the job dispatcher before job-specific handle() method.
     */
    public function __invoke(): void
    {
        if (! $this->tenantId) {
            Log::channel('tenancy')->warning('Tenant job executed without tenant context', [
                'job' => static::class,
            ]);
            $this->handle();

            return;
        }

        // Find and initialize tenant context
        $tenant = Tenant::query()->findOrFail($this->tenantId);
        $connectionManager = app(TenantConnectionManager::class);

        try {
            // Switch to tenant database
            $connectionManager->switchToTenant($tenant);

            Log::channel('tenancy')->info('Tenant job executing with context', [
                'job' => static::class,
                'tenant_id' => $this->tenantId,
            ]);

            // Call the job's actual handle method
            $this->handle();
        } catch (\Exception $e) {
            Log::channel('tenancy')->error('Tenant job failed', [
                'job' => static::class,
                'tenant_id' => $this->tenantId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        } finally {
            // Always clean up tenant context
            $connectionManager->resetToCentral();

            Log::channel('tenancy')->debug('Tenant job context cleaned up', [
                'job' => static::class,
            ]);
        }
    }

    /**
     * Abstract method that child classes must implement.
     * This is called by __invoke() within tenant context.
     */
    abstract public function handle(): void;
}
