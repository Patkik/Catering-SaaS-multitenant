<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

final class AppRoute
{
    public static function dashboardName(?Request $request = null): string
    {
        $candidates = self::isTenantDomainRequest($request)
            ? ['tenant.domain.dashboard', 'dashboard']
            : ['dashboard', 'tenant.domain.dashboard'];

        foreach ($candidates as $name) {
            if (Route::has($name)) {
                return $name;
            }
        }

        return 'dashboard';
    }

    public static function profileName(?Request $request = null): string
    {
        $candidates = self::isTenantDomainRequest($request)
            ? ['tenant.domain.profile', 'profile']
            : ['profile', 'tenant.domain.profile'];

        foreach ($candidates as $name) {
            if (Route::has($name)) {
                return $name;
            }
        }

        return 'profile';
    }

    public static function isTenantDomainRequest(?Request $request = null): bool
    {
        $request ??= request();

        if (! $request) {
            return false;
        }

        $host = $request->getHost();
        if (! $host) {
            return false;
        }

        return ! in_array($host, config('tenancy.central_domains', []), true);
    }
}
