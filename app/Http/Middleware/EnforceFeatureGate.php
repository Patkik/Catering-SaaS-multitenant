<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * EnforceFeatureGate Middleware
 *
 * Loads and enforces feature entitlements based on tenant's subscription plan.
 * Attaches entitlements to request context for use in controllers and views.
 */
class EnforceFeatureGate
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $request->attributes->get('tenant');

        if ($tenant) {
            try {
                // Get billing service and load entitlements
                $billingService = app('App\Services\BillingService');
                $entitlements = $billingService->getTenantEntitlements($tenant);

                // Attach to request for access in controller
                $request->attributes->set('entitlements', $entitlements);
                $request->attributes->set('plan', $tenant->plan ?? 'free');

                Log::channel('tenancy')->debug('Feature entitlements loaded', [
                    'tenant_id' => $tenant->id,
                    'plan' => $tenant->plan ?? 'free',
                    'features_count' => count($entitlements['features'] ?? []),
                ]);
            } catch (\Exception $e) {
                Log::channel('tenancy')->warning('Failed to load entitlements', [
                    'tenant_id' => $tenant->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $next($request);
    }
}
