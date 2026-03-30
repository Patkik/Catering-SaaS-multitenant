<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\TenantConnectionManager;
use App\Services\TenantResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Resolves and switches to tenant database context for each request.
 *
 * This middleware executes FIRST in the chain to establish the tenant context
 * before any authentication, authorization, or business logic runs.
 * It must run before the auth middleware.
 */
class TenantContextMiddleware
{
    /**
     * Create a new middleware instance.
     */
    public function __construct(
        private TenantResolver $resolver,
        private TenantConnectionManager $connectionManager,
    ) {}

    /**
     * Handle the incoming request.
     *
     * @param  Request  $request  The incoming HTTP request
     * @param  Closure  $next  The next middleware in the stack
     * @return Response The HTTP response
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            // Resolve tenant from route parameter
            $tenant = $this->resolver->resolveFromRequest($request);

            // Switch to tenant database
            $this->connectionManager->switchToTenant($tenant);

            // Store tenant in request for access in controllers/services
            $request->attributes->set('tenant', $tenant);
            $request->attributes->set('tenant_id', $tenant->id);

            Log::channel('tenancy')->info('Tenant context established', [
                'tenant_id' => $tenant->id,
                'path' => $request->path(),
            ]);
        } catch (RuntimeException $e) {
            Log::channel('tenancy')->error('Tenant resolution failed', [
                'error' => $e->getMessage(),
                'path' => $request->path(),
            ]);

            // Return 404 for unknown tenant
            return response()->json(
                ['message' => 'Tenant not found or invalid'],
                404
            );
        } catch (\Exception $e) {
            Log::channel('tenancy')->critical('Unexpected error in tenant middleware', [
                'error' => $e->getMessage(),
                'path' => $request->path(),
            ]);

            return response()->json(
                ['message' => 'Server error'],
                500
            );
        }

        try {
            return $next($request);
        } finally {
            // Reset connection back to central database after request
            $this->connectionManager->resetToCentral();

            Log::channel('tenancy')->debug('Tenant context reset', [
                'tenant_id' => $request->attributes->get('tenant_id'),
            ]);
        }
    }
}
