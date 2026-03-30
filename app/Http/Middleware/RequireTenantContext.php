<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTenantContext
{
    /**
     * Handle an incoming request.
     *
     * Ensures tenant context is initialized before proceeding.
     * Returns 404 JSON response if tenant is missing or null.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();

        if ($tenant === null) {
            return response()->json([
                'success' => false,
                'message' => 'Tenant context not initialized',
            ], 404);
        }

        return $next($request);
    }
}
