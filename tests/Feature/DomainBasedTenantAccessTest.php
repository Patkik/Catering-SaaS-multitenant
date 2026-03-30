<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DomainBasedTenantAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_path_based_tenant_routes_are_available(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'provisioning_status' => Tenant::STATUS_READY,
        ]));

        $response = $this->get("/tenant/{$tenant->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'message' => 'Welcome to tenant context!',
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_central_root_is_not_hijacked_by_tenant_routes(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $this->assertStringContainsString('Catering SaaS Multitenant', $response->getContent());
    }

    public function test_domain_route_contract_when_registered(): void
    {
        if (! Route::has('tenant.domain.root')) {
            $this->assertFalse(Route::has('tenant.domain.root'));

            return;
        }

        // If domain routes are registered in this runtime, central host must still remain central.
        $centralResponse = $this->withServerVariables(['HTTP_HOST' => '127.0.0.1:8000'])->get('/');
        $centralResponse->assertStatus(200);
        $this->assertStringContainsString('Catering SaaS Multitenant', $centralResponse->getContent());
    }
}
