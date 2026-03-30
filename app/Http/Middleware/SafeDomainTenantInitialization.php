<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Symfony\Component\HttpFoundation\Response;

/**
 * Safe Domain-Based Tenancy Initialization
 *
 * Extends Stancl's InitializeTenancyByDomain to:
 * 1. Skip initialization for central domains (avoid 500 errors)
 * 2. Gracefully handle unregistered or inactive domains
 * 3. Skip tenancy initialization in test environments after tenant preflight
 *
 * This allows domain-based routing (acmecorp.localhost:8000) while 
 * preventing conflicts with path-based routing and tests.
 */
final class SafeDomainTenantInitialization
{
    private InitializeTenancyByDomain $innerMiddleware;

    public function __construct(InitializeTenancyByDomain $innerMiddleware)
    {
        $this->innerMiddleware = $innerMiddleware;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $domain = $this->extractDomain($request);

        // Skip for central domains
        $centralDomains = config('tenancy.central_domains', []);
        if (in_array($domain, $centralDomains, strict: true)) {
            return $next($request);
        }

        $tenant = $this->findAvailableTenantByDomain($domain);
        if (! $tenant) {
            return $next($request);
        }

        // Skip in test environment after confirming the tenant would be eligible.
        if (app()->runningUnitTests() || defined('PHPUNIT_COMPOSER_INSTALL')) {
            return $next($request);
        }

        // Try to initialize tenancy by domain
        try {
            return $this->innerMiddleware->handle($request, $next);
        } catch (TenantCouldNotBeIdentifiedOnDomainException) {
            // Gracefully skip if domain not found
            return $next($request);
        }
    }

    private function extractDomain(Request $request): string
    {
        $host = $request->getHost();
        return explode(':', $host)[0]; // Remove port
    }

    private function findAvailableTenantByDomain(string $domain): ?Tenant
    {
        $domainModel = Domain::query()
            ->with('tenant')
            ->where('domain', $domain)
            ->first();

        $tenant = $domainModel?->tenant;

        if (! $tenant instanceof Tenant) {
            return null;
        }

        return $tenant->isAvailableForRequests() ? $tenant : null;
    }
}
