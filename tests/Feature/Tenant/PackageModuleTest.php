<?php

namespace Tests\Feature\Tenant;

use App\Models\CaterPackage;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $adminUser;
    private User $managerUser;
    private User $staffUser;
    private User $cashierUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::factory()->create();
        $this->adminUser = User::factory()->create();
        $this->managerUser = User::factory()->create();
        $this->staffUser = User::factory()->create();
        $this->cashierUser = User::factory()->create();

        $this->app->instance('tenant', $this->tenant);

        foreach ([
            ['user' => $this->adminUser, 'role' => TenantUser::ROLE_ADMIN],
            ['user' => $this->managerUser, 'role' => TenantUser::ROLE_MANAGER],
            ['user' => $this->staffUser, 'role' => TenantUser::ROLE_STAFF],
            ['user' => $this->cashierUser, 'role' => TenantUser::ROLE_CASHIER],
        ] as $membership) {
            TenantUser::factory()->create([
                'user_id' => $membership['user']->id,
                'tenant_id' => $this->tenant->id,
                'role' => $membership['role'],
            ]);
        }
    }

    public function test_all_roles_can_view_packages(): void
    {
        foreach ([$this->adminUser, $this->managerUser, $this->staffUser, $this->cashierUser] as $user) {
            $this->actingAs($user);
            $this->assertTrue($user->can('viewAny', CaterPackage::class));
        }
    }

    public function test_only_admin_and_manager_can_create_packages(): void
    {
        $this->actingAs($this->adminUser);
        $this->assertTrue($this->adminUser->can('create', CaterPackage::class));

        $this->actingAs($this->managerUser);
        $this->assertTrue($this->managerUser->can('create', CaterPackage::class));

        $this->actingAs($this->staffUser);
        $this->assertFalse($this->staffUser->can('create', CaterPackage::class));

        $this->actingAs($this->cashierUser);
        $this->assertFalse($this->cashierUser->can('create', CaterPackage::class));
    }

    public function test_package_calculation(): void
    {
        $package = CaterPackage::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price_per_head' => 50.00,
            'min_guests' => 20,
        ]);

        $this->assertEquals(1000.00, $package->calculateCost(20));
        $this->assertEquals(1250.00, $package->calculateCost(25));
        $this->assertEquals(1000.00, $package->calculateCost(10)); // Uses minimum
    }

    public function test_only_admin_can_delete_package(): void
    {
        $package = CaterPackage::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAs($this->adminUser);
        $this->assertTrue($this->adminUser->can('delete', $package));

        $this->actingAs($this->managerUser);
        $this->assertFalse($this->managerUser->can('delete', $package));
    }

    public function test_package_with_staff_including_enabled(): void
    {
        $package = CaterPackage::factory()->create([
            'tenant_id' => $this->tenant->id,
            'includes_staffing' => true,
        ]);

        $this->assertTrue($package->includes_staffing);
    }
}
