<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\TenantConnectionManager;
use App\Services\TenantResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves tenant from request route parameter and switches database context.
 *
 * This middleware:
 * 1. Executes EARLY in the middleware chain (before authentication)
 * 2. Identifies tenant from {tenant} route parameter
 * 3. Validates tenant is provisioned and ready
 * 4. Switches database connection to tenant's database
 * 5. Stores tenant in request for later access
 * 6. Resets connection after request completes
 *
 * Non-tenant routes (e.g., /central, /, /admin) should not trigger this middleware.
 * Use route group middleware to apply this selectively.
 */
class ResolveTenantFromRequest
{
    private TenantResolver $resolver;

    private TenantConnectionManager $connectionManager;

    public function __construct(
        TenantResolver $resolver,
        TenantConnectionManager $connectionManager
    ) {
        $this->resolver = $resolver;
        $this->connectionManager = $connectionManager;
    }

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            try {
                // Resolve tenant from route parameter
                $tenant = $this->resolver->resolveFromRequest($request);

                // Switch to tenant's database connection
                $this->connectionManager->switchToTenant($tenant);

                // Store tenant in request context for later access
                $request->attributes->set('tenant', $tenant);
                $request->attributes->set('tenant_id', $tenant->id);

                Log::channel('tenancy')->info('Tenant context initialized', [
                    'tenant_id' => $tenant->id,
                    'path' => $request->path(),
                    'method' => $request->method(),
                ]);
            } catch (RuntimeException $e) {
                Log::channel('tenancy')->warning('Tenant resolution failed', [
                    'error' => $e->getMessage(),
                    'path' => $request->path(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Tenant not found',
                ], 404);
            } catch (\Exception $e) {
                Log::channel('tenancy')->error('Unexpected error during tenant resolution', [
                    'error' => $e->getMessage(),
                    'path' => $request->path(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Tenant service temporarily unavailable',
                ], 503);
            }

            // Process the request with tenant context active
            return $next($request);
        } finally {
            // Always reset to central database connection after request completes
            // This prevents connection leakage between requests
            $this->connectionManager->resetToCentral();

            Log::channel('tenancy')->debug('Tenant context cleaned up');
        }
    }
}
