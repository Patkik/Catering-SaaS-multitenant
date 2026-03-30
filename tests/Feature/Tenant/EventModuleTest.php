<?php

namespace Tests\Feature\Tenant;

use App\Models\CaterEvent;
use App\Models\Client;
use App\Models\CaterPackage;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $adminUser;
    private User $managerUser;
    private User $staffUser;
    private User $cashierUser;
    private Client $client;
    private CaterPackage $package;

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

        $this->client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->package = CaterPackage::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    public function test_admin_manager_staff_can_create_events(): void
    {
        foreach ([$this->adminUser, $this->managerUser, $this->staffUser] as $user) {
            $this->actingAs($user);
            $this->assertTrue($user->can('create', CaterEvent::class));
        }

        $this->actingAs($this->cashierUser);
        $this->assertFalse($this->cashierUser->can('create', CaterEvent::class));
    }

    public function test_all_roles_can_view_events(): void
    {
        foreach ([$this->adminUser, $this->managerUser, $this->staffUser, $this->cashierUser] as $user) {
            $this->actingAs($user);
            $this->assertTrue($user->can('viewAny', CaterEvent::class));
        }
    }

    public function test_cashier_cannot_update_event_details(): void
    {
        $event = CaterEvent::factory()->create(['tenant_id' => $this->tenant->id, 'client_id' => $this->client->id]);

        $this->actingAs($this->cashierUser);
        $this->assertFalse($this->cashierUser->can('update', $event));
    }

    public function test_cashier_can_update_payment_fields(): void
    {
        $event = CaterEvent::factory()->create(['tenant_id' => $this->tenant->id, 'client_id' => $this->client->id]);

        $this->actingAs($this->cashierUser);
        $this->assertTrue($this->cashierUser->can('updatePayment', $event));
    }

    public function test_event_remaining_balance_calculation(): void
    {
        $event = CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'total_amount' => 1000.00,
            'downpayment_amount' => 300.00,
        ]);

        $this->assertEquals(700.00, $event->getRemainingBalance());
    }

    public function test_event_payment_overdue_check(): void
    {
        $past = CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'event_date' => now()->subDays(5),
            'payment_status' => 'Partial',
        ]);

        $future = CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'event_date' => now()->addDays(5),
            'payment_status' => 'Partial',
        ]);

        $this->assertTrue($past->isPaymentOverdue());
        $this->assertFalse($future->isPaymentOverdue());
    }

    public function test_event_upcoming_scope(): void
    {
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'event_date' => now()->subDays(5),
            'status' => 'Completed',
        ]);

        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'event_date' => now()->addDays(5),
            'status' => 'Pending',
        ]);

        $upcoming = CaterEvent::upcoming()->count();
        $this->assertEquals(1, $upcoming);
    }

    public function test_event_completed_scope(): void
    {
        CaterEvent::factory()->create(['tenant_id' => $this->tenant->id, 'client_id' => $this->client->id, 'status' => 'Completed']);
        CaterEvent::factory()->create(['tenant_id' => $this->tenant->id, 'client_id' => $this->client->id, 'status' => 'Pending']);

        $this->assertEquals(1, CaterEvent::completed()->count());
    }

    public function test_only_admin_can_delete_events(): void
    {
        $event = CaterEvent::factory()->create(['tenant_id' => $this->tenant->id, 'client_id' => $this->client->id]);

        $this->actingAs($this->adminUser);
        $this->assertTrue($this->adminUser->can('delete', $event));

        $this->actingAs($this->managerUser);
        $this->assertFalse($this->managerUser->can('delete', $event));
    }
}
