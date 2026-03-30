<?php

declare(strict_types=1);

use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Middleware\RequireTenantContext;
use App\Http\Middleware\ResolveTenantFromRequest;
use App\Http\Middleware\SafeDomainTenantInitialization;
use App\Http\Middleware\ValidateTenantMembership;
use Illuminate\Support\Facades\Route;

/**
 * Tenant Routes - Database-per-Tenant Architecture
 *
 * All routes here are prefixed with /tenant/{tenant} and use path-based
 * tenant resolution. The ResolveTenantFromRequest middleware:
 * 1. Resolves tenant from route parameter
 * 2. Validates tenant is provisioned and ready
 * 3. Switches database connection to tenant's database
 * 4. Stores tenant in request context
 * 5. Resets connection after request completes
 *
 * Example URL: http://localhost:8000/tenant/acme/dashboard
 *
 * Route parameter expectations:
 * - {tenant}: Tenant ID, company name, or slug identifier
 */
Route::prefix('tenant/{tenant}')
    ->middleware([
        'web',
        ResolveTenantFromRequest::class,
    ])
    ->group(function () {
        /**
         * Health check - accessible without authentication
         * Used for monitoring systems to verify tenant availability
         *
         * Response: { success: true, tenant_id: "...", status: "ready" }
         */
        Route::get('/health', function () {
            $tenant = request()->attributes->get('tenant');

            if (! $tenant) {
                return response()->json([
                    'success' => false,
                    'tenant_id' => null,
                    'status' => 'unavailable',
                ], 503);
            }

            return response()->json([
                'success' => true,
                'tenant_id' => $tenant->id,
                'status' => 'ready',
            ], 200);
        })->name('tenant.health');

        /**
         * Tenant root endpoint
         * Welcome page indicating successful tenant context initialization
         */
        Route::get('/', function () {
            $tenant = request()->attributes->get('tenant');

            if (! $tenant) {
                return response()->json([
                    'message' => 'Tenant context not initialized',
                    'tenant_id' => null,
                    'company_name' => null,
                ], 404);
            }

            return response()->json([
                'message' => 'Welcome to tenant context!',
                'tenant_id' => $tenant->id,
                'company_name' => $tenant->company_name,
            ], 200);
        })->name('tenant.root');

        /**
         * Protected routes - require authentication (defined in auth middleware)
         */
        Route::middleware(['auth', 'verified', ValidateTenantMembership::class])->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('tenant.dashboard');
            Route::view('/profile', 'profile')->name('tenant.profile');

            // CRM Module Routes
            Route::get('/crm/clients', function () {
                return view('livewire.tenant.clients');
            })->name('tenant.crm.clients');

            Route::get('/crm/packages', function () {
                return view('livewire.tenant.packages');
            })->name('tenant.crm.packages');

            Route::get('/crm/events', function () {
                return view('livewire.tenant.events');
            })->name('tenant.crm.events');

            Route::get('/crm/dashboard', function () {
                return view('livewire.tenant.crm-dashboard');
            })->name('tenant.crm.dashboard');
        });
    });

// Domain-Based Tenant Routes
// Only registered in non-test environments
if (! app()->runningUnitTests() && ! defined('PHPUNIT_COMPOSER_INSTALL')) {
    Route::domain('{tenantDomain}')
        ->where([
            'tenantDomain' => '^(?!(?:localhost|127\\.0\\.0\\.1)$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z0-9-]{2,63}$',
        ])
        ->middleware(['web', SafeDomainTenantInitialization::class])
        ->group(function () {
            Route::get('/health', function () {
                $tenant = tenant();
                if (! $tenant) {
                    return response()->json(['success' => false, 'tenant_id' => null, 'status' => 'unavailable'], 503);
                }

                return response()->json(['success' => true, 'tenant_id' => $tenant->id, 'status' => 'ready'], 200);
            })->name('tenant.domain.health');

            Route::get('/', function () {
                $tenant = tenant();
                if (! $tenant) {
                    return response()->json(['message' => 'Tenant context not initialized', 'tenant_id' => null, 'company_name' => null], 404);
                }

                return response()->json(['message' => 'Welcome to tenant context!', 'tenant_id' => $tenant->id, 'company_name' => $tenant->company_name], 200);
            })->name('tenant.domain.root');

            Route::middleware(['auth', 'verified', RequireTenantContext::class, ValidateTenantMembership::class])->group(function () {
                Route::get('/dashboard', [DashboardController::class, 'index'])->name('tenant.domain.dashboard');
                Route::view('/profile', 'profile')->name('tenant.domain.profile');
                Route::get('/crm/clients', fn () => view('livewire.tenant.clients'))->name('tenant.domain.crm.clients');
                Route::get('/crm/packages', fn () => view('livewire.tenant.packages'))->name('tenant.domain.crm.packages');
                Route::get('/crm/events', fn () => view('livewire.tenant.events'))->name('tenant.domain.crm.events');
                Route::get('/crm/dashboard', fn () => view('livewire.tenant.crm-dashboard'))->name('tenant.domain.crm.dashboard');
            });
        });
}
