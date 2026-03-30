<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\TenantUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validates that authenticated user is a member of the resolved tenant.
 *
 * This middleware:
 * 1. Executes AFTER authentication and TenantContextMiddleware
 * 2. Verifies the authenticated user has an active membership in the tenant
 * 3. Loads the user's role for this tenant from pivot table
 * 4. Stores both in request context for authorization
 * 5. Denies access if user is not a member
 */
class ValidateTenantMembership
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip if user is not authenticated
        if (! $request->user()) {
            return $next($request);
        }

        /** @var Tenant|null $tenant */
        $tenant = $request->attributes->get('tenant');

        if (! $tenant) {
            $resolvedTenant = tenant();
            if ($resolvedTenant instanceof Tenant) {
                $tenant = $resolvedTenant;
                $request->attributes->set('tenant', $tenant);
                $request->attributes->set('tenant_id', $tenant->id);
            }
        }

        if (! $tenant) {
            Log::channel('tenancy')->warning('No tenant in request during membership validation');

            return response()->json([
                'success' => false,
                'message' => 'Tenant not found',
            ], 404);
        }

        try {
            // Find tenant user membership
            $tenantUser = TenantUser::where('user_id', $request->user()->id)
                ->where('tenant_id', $tenant->id)
                ->active()
                ->first();

            if (! $tenantUser) {
                Log::channel('tenancy')->info('User not member of tenant', [
                    'user_id' => $request->user()->id,
                    'tenant_id' => $tenant->id,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'You do not have access to this tenant',
                ], 403);
            }

            // Store tenant role in request context
            $request->attributes->set('tenant_role', $tenantUser->role);
            $request->attributes->set('tenant_user', $tenantUser);

            Log::channel('tenancy')->info('Tenant membership validated', [
                'user_id' => $request->user()->id,
                'tenant_id' => $tenant->id,
                'role' => $tenantUser->role,
            ]);

            return $next($request);
        } catch (\Exception $e) {
            Log::channel('tenancy')->error('Error validating tenant membership', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()->id,
                'tenant_id' => $tenant->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
            ], 500);
        }
    }
}
