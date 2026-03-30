<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Symfony\Component\HttpFoundation\Response;

class InitializeTenancyByDomainUnlessCenter
{
    public function __construct(private InitializeTenancyByDomain $innerMiddleware)
    {
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get the current host (without port)
        $host = $request->getHost();

        // Check if this is a central domain
        $centralDomains = config('tenancy.central_domains', []);

        foreach ($centralDomains as $centralDomain) {
            if ($host === $centralDomain || str_ends_with($host, '.' . $centralDomain)) {
                // This is a central domain, skip tenancy initialization
                return $next($request);
            }
        }

        // This is a tenant domain, proceed with tenancy initialization
        return $this->innerMiddleware->handle($request, $next);
    }
}

