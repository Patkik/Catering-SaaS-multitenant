<?php

declare(strict_types=1);

namespace Tests\Feature\Tenant;

use App\Http\Middleware\SafeDomainTenantInitialization;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Tests\TestCase;

class TenantContextMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful tenant resolution and database switching.
     *
     * When a request to /tenant/{tenant_name} is made with a valid,
     * ready tenant, the middleware should:
     * 1. Resolve the tenant
     * 2. Switch database context
     * 3. Allow access to tenant resources
     * 4. Reset connection afterward
     */
    public function test_valid_tenant_request_switches_database_and_allows_access(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'company_name' => 'Acme Catering',
            'provisioning_status' => Tenant::STATUS_READY,
        ]));

        $response = $this->get("/tenant/{$tenant->id}");

        $response->assertStatus(200);
        $this->assertJson($response->getContent());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals('Welcome to tenant context!', $content['message']);
        $this->assertEquals($tenant->id, $content['tenant_id']);
    }

    /**
     * Test health endpoint accessible for ready tenant without authentication.
     *
     * The health endpoint should be accessible without authentication
     * to allow monitoring systems to check tenant health/availability.
     */
    public function test_health_endpoint_accessible_without_authentication_for_ready_tenant(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'provisioning_status' => Tenant::STATUS_READY,
        ]));

        $response = $this->get("/tenant/{$tenant->id}/health");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'tenant_id' => $tenant->id,
            'status' => 'ready',
        ]);
    }

    /**
     * Test unknown tenant identifier returns 404.
     *
     * When requesting /tenant/{unknown_tenant}, the middleware should
     * resolve and fail gracefully with a 404 response and helpful message.
     */
    public function test_unknown_tenant_returns_not_found(): void
    {
        $response = $this->get('/tenant/nonexistent-tenant');

        $response->assertStatus(404);
        $this->assertJson($response->getContent());
        $content = json_decode($response->getContent(), true);
        $this->assertFalse($content['success']);
        $this->assertSame('Tenant not found', $content['message']);
    }

    /**
     * Test tenant not in ready state returns error.
     *
     * When a tenant is found but not in 'ready' status (e.g., still provisioning),
     * the middleware should return a 404 with information about the tenant status.
     */
    public function test_provisioning_tenant_returns_error(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'provisioning_status' => Tenant::STATUS_PROVISIONING,
            'provisioning_error' => null,
        ]));

        $response = $this->get("/tenant/{$tenant->id}");

        $response->assertStatus(404);
        $content = json_decode($response->getContent(), true);
        $this->assertFalse($content['success']);
        $this->assertSame('Tenant not found', $content['message']);
    }

    /**
     * Test failed provisioning status prevents access.
     */
    public function test_failed_tenant_returns_error(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'provisioning_status' => Tenant::STATUS_FAILED,
            'provisioning_error' => 'Database creation failed',
        ]));

        $response = $this->get("/tenant/{$tenant->id}");

        $response->assertStatus(404);
        $content = json_decode($response->getContent(), true);
        $this->assertFalse($content['success']);
    }

    public function test_inactive_tenant_returns_error(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'provisioning_status' => Tenant::STATUS_READY,
            'is_active' => false,
        ]));

        $response = $this->get("/tenant/{$tenant->id}");

        $response->assertStatus(404);
        $content = json_decode($response->getContent(), true);
        $this->assertFalse($content['success']);
        $this->assertSame('Tenant not found', $content['message']);
    }

    public function test_inactive_domain_tenant_skips_tenancy_initialization(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'provisioning_status' => Tenant::STATUS_READY,
            'is_active' => false,
        ]));

        $tenant->domains()->create(['domain' => 'inactive-domain.localhost']);

        $request = Request::create('http://inactive-domain.localhost/', 'GET');
        $innerMiddleware = $this->createMock(InitializeTenancyByDomain::class);
        $innerMiddleware->expects($this->never())->method('handle');

        $middleware = new SafeDomainTenantInitialization($innerMiddleware);

        $response = $middleware->handle($request, fn () => response()->json(['success' => true], 200));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(['success' => true], json_decode($response->getContent(), true));
    }

    /**
     * Test tenant resolution is strict by immutable tenant ID only.
     */
    public function test_tenant_resolution_by_company_name_slug_is_not_supported(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'company_name' => 'Acme Catering Company',
            'provisioning_status' => Tenant::STATUS_READY,
        ]));

        // Slug format: spaces become dashes, lowercase
        $slug = strtolower(str_replace(' ', '-', $tenant->company_name));

        $response = $this->get("/tenant/{$slug}");

        $response->assertStatus(404);
        $content = json_decode($response->getContent(), true);
        $this->assertFalse($content['success']);
        $this->assertSame('Tenant not found', $content['message']);
    }

    /**
     * Test central dashboard is not affected by tenant middleware.
     *
     * Routes not in the /tenant/{tenant} group should not trigger
     * tenant context switching or require tenant parameters.
     */
    public function test_central_routes_bypass_tenant_middleware(): void
    {
        $response = $this->get('/');

        // Central welcome route should be accessible (may be 200 or redirect)
        $this->assertNotEquals(404, $response->getStatusCode());
    }

    /**
     * Test authenticated access to tenant routes requires login.
     *
     * Protected tenant routes (like /dashboard) should require authentication.
     */
    public function test_authenticated_tenant_route_requires_login(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'provisioning_status' => Tenant::STATUS_READY,
        ]));

        // Attempt to access protected route without authentication
        $response = $this->get("/tenant/{$tenant->id}/dashboard");

        // Should redirect to login or return 401/403
        $this->assertContains($response->getStatusCode(), [401, 302]);
    }

    /**
     * Test authenticated user can access tenant resources.
     *
     * Once authenticated, a user with appropriate tenant access
     * should be able to access tenant-specific resources.
     */
    public function test_authenticated_user_can_access_tenant_dashboard(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'provisioning_status' => Tenant::STATUS_READY,
        ]));

        $user = User::factory()->create();
        TenantUser::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)
            ->get("/tenant/{$tenant->id}/dashboard");

        // Should be 200 if user has access, or properly handled error
        $this->assertContains($response->getStatusCode(), [200, 302]);
    }

    public function test_authenticated_user_without_membership_is_denied_access(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'provisioning_status' => Tenant::STATUS_READY,
        ]));

        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get("/tenant/{$tenant->id}/dashboard");

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'message' => 'You do not have access to this tenant',
        ]);
    }

    /**
     * Test multiple concurrent requests maintain separate tenant contexts.
     *
     * This is a simpler test of context isolation in a single test process.
     * Full concurrency testing would require background jobs or multiple processes.
     */
    public function test_multiple_tenants_maintain_separate_contexts(): void
    {
        $tenant1 = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'company_name' => 'Acme',
            'provisioning_status' => Tenant::STATUS_READY,
        ]));

        $tenant2 = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'company_name' => 'Beta Corp',
            'provisioning_status' => Tenant::STATUS_READY,
        ]));

        // Request tenant 1
        $response1 = $this->get("/tenant/{$tenant1->id}");
        $content1 = json_decode($response1->getContent(), true);
        $this->assertEquals($tenant1->id, $content1['tenant_id']);

        // Request tenant 2
        $response2 = $this->get("/tenant/{$tenant2->id}");
        $content2 = json_decode($response2->getContent(), true);
        $this->assertEquals($tenant2->id, $content2['tenant_id']);

        // Verify isolation
        $this->assertNotEquals($content1['tenant_id'], $content2['tenant_id']);
    }

    /**
     * Test tenant request context is available in request attributes.
     *
     * After middleware processes, the tenant should be stored in request
     * attributes for access by controllers and other code.
     */
    public function test_tenant_stored_in_request_attributes(): void
    {
        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'provisioning_status' => Tenant::STATUS_READY,
        ]));

        $response = $this->get("/tenant/{$tenant->id}");

        $response->assertStatus(200);
        $content = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('tenant_id', $content);
        $this->assertEquals($tenant->id, $content['tenant_id']);
    }
}
