<?php

declare(strict_types=1);

namespace Tests\Feature\Central;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TenantManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_is_protected_by_auth()
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_dashboard_requires_super_admin_role()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertForbidden(); // Spatie returns 403
    }

    public function test_super_admin_can_access_dashboard()
    {
        $role = Role::create(['name' => 'Super Admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertOk();
    }

    public function test_tenant_manager_requires_valid_tenant_id(): void
    {
        $role = Role::create(['name' => 'Super Admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        Livewire::actingAs($user)
            ->test('central.tenant-manager')
            ->set('tenantId', 'Invalid ID With Spaces')
            ->set('domain', 'test.localhost')
            ->call('createTenant')
            ->assertHasErrors('tenantId');
    }

    public function test_tenant_manager_normalizes_tenant_id_to_lowercase(): void
    {
        $role = Role::create(['name' => 'Super Admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        Livewire::actingAs($user)
            ->test('central.tenant-manager')
            ->set('tenantId', 'TestTenant')
            ->set('domain', 'test.localhost')
            ->call('createTenant');

        $tenant = Tenant::query()->whereRaw('LOWER(id) = ?', ['testtenant'])->first();

        $this->assertNotNull($tenant);
        $this->assertSame('testtenant', $tenant->id);
    }

    public function test_tenant_manager_ensures_unique_tenant_id(): void
    {
        $role = Role::create(['name' => 'Super Admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        // Create first tenant
        Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create(['id' => 'existing-tenant']));

        // Attempt to create duplicate
        Livewire::actingAs($user)
            ->test('central.tenant-manager')
            ->set('tenantId', 'existing-tenant')
            ->set('domain', 'newdomain.localhost')
            ->call('createTenant')
            ->assertHasErrors('tenantId');
    }

    public function test_tenant_manager_normalizes_domain_to_lowercase(): void
    {
        $role = Role::create(['name' => 'Super Admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        Livewire::actingAs($user)
            ->test('central.tenant-manager')
            ->set('tenantId', 'newdomain')
            ->set('domain', 'NewDomain.Localhost')
            ->call('createTenant');

        $tenant = Tenant::where('id', 'newdomain')->first();
        $this->assertEquals('newdomain.localhost', $tenant->domains->first()->domain);
    }

    public function test_tenant_manager_validates_domain_format(): void
    {
        $role = Role::create(['name' => 'Super Admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        Livewire::actingAs($user)
            ->test('central.tenant-manager')
            ->set('tenantId', 'valid-id')
            ->set('domain', 'invalid-domain')  // Missing TLD
            ->call('createTenant')
            ->assertHasErrors('domain');
    }

    public function test_tenant_manager_successfully_creates_tenant(): void
    {
        $role = Role::create(['name' => 'Super Admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $tenantId = 'brand-new-tenant-'.uniqid();
        $domain = $tenantId.'.localhost';

        Livewire::actingAs($user)
            ->test('central.tenant-manager')
            ->set('tenantId', $tenantId)
            ->set('domain', $domain)
            ->call('createTenant')
            ->assertHasNoErrors()
            ->assertSee($tenantId)
            ->assertSee($domain);

        $this->assertTrue(Tenant::where('id', $tenantId)->exists());
        $tenant = Tenant::where('id', $tenantId)->first();
        $this->assertEquals($domain, $tenant->domains->first()->domain);
        $this->assertTrue(
            in_array($tenant->provisioning_status, ['pending', 'provisioning', 'ready']),
            "Tenant status should be pending, provisioning, or ready, got {$tenant->provisioning_status}"
        );
    }

    public function test_tenant_manager_can_deactivate_tenant(): void
    {
        $role = Role::create(['name' => 'Super Admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'is_active' => true,
        ]));

        Livewire::actingAs($user)
            ->test('central.tenant-manager')
            ->call('deactivateTenant', $tenant->id)
            ->assertHasNoErrors()
            ->assertSee('Disabled');

        $this->assertFalse(Tenant::query()->findOrFail($tenant->id)->isActive());
    }

    public function test_tenant_manager_can_activate_tenant(): void
    {
        $role = Role::create(['name' => 'Super Admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'is_active' => false,
        ]));

        Livewire::actingAs($user)
            ->test('central.tenant-manager')
            ->call('activateTenant', $tenant->id)
            ->assertHasNoErrors()
            ->assertSee('Active');

        $this->assertTrue(Tenant::query()->findOrFail($tenant->id)->isActive());
    }

    public function test_admin_tenant_status_endpoint_exposes_activation_state(): void
    {
        $role = Role::create(['name' => 'Super Admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $tenant = Tenant::withoutEvents(fn (): Tenant => Tenant::factory()->create([
            'is_active' => false,
        ]));

        $response = $this->actingAs($user)->getJson(route('admin.tenant.status', $tenant));

        $response->assertOk();
        $response->assertJson([
            'id' => $tenant->id,
            'is_active' => false,
            'is_available_for_requests' => false,
        ]);
    }
}
