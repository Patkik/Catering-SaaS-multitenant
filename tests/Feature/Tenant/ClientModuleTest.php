<?php

namespace Tests\Feature\Tenant;

use App\Models\Client;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientModuleTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $adminUser;
    private User $managerUser;
    private User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::factory()->create();
        $this->adminUser = User::factory()->create();
        $this->managerUser = User::factory()->create();
        $this->staffUser = User::factory()->create();

        $this->app->instance('tenant', $this->tenant);

        TenantUser::factory()->create([
            'user_id' => $this->adminUser->id,
            'tenant_id' => $this->tenant->id,
            'role' => TenantUser::ROLE_ADMIN,
        ]);

        TenantUser::factory()->create([
            'user_id' => $this->managerUser->id,
            'tenant_id' => $this->tenant->id,
            'role' => TenantUser::ROLE_MANAGER,
        ]);

        TenantUser::factory()->create([
            'user_id' => $this->staffUser->id,
            'tenant_id' => $this->tenant->id,
            'role' => TenantUser::ROLE_STAFF,
        ]);
    }

    public function test_admin_can_view_clients(): void
    {
        $this->actingAs($this->adminUser);
        Client::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->assertTrue($this->adminUser->can('viewAny', Client::class));
    }

    public function test_manager_can_view_clients(): void
    {
        $this->actingAs($this->managerUser);
        $this->assertTrue($this->managerUser->can('viewAny', Client::class));
    }

    public function test_staff_can_view_clients(): void
    {
        $this->actingAs($this->staffUser);
        $this->assertTrue($this->staffUser->can('viewAny', Client::class));
    }

    public function test_admin_can_create_client(): void
    {
        $this->actingAs($this->adminUser);
        $this->assertTrue($this->adminUser->can('create', Client::class));
    }

    public function test_manager_can_create_client(): void
    {
        $this->actingAs($this->managerUser);
        $this->assertTrue($this->managerUser->can('create', Client::class));
    }

    public function test_staff_cannot_create_client(): void
    {
        $this->actingAs($this->staffUser);
        $this->assertFalse($this->staffUser->can('create', Client::class));
    }

    public function test_admin_can_update_client(): void
    {
        $this->actingAs($this->adminUser);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->assertTrue($this->adminUser->can('update', $client));
    }

    public function test_manager_can_update_client(): void
    {
        $this->actingAs($this->managerUser);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->assertTrue($this->managerUser->can('update', $client));
    }

    public function test_staff_cannot_update_client(): void
    {
        $this->actingAs($this->staffUser);
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->assertFalse($this->staffUser->can('update', $client));
    }

    public function test_only_admin_can_delete_client(): void
    {
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->actingAs($this->adminUser);
        $this->assertTrue($this->adminUser->can('delete', $client));

        $this->actingAs($this->managerUser);
        $this->assertFalse($this->managerUser->can('delete', $client));

        $this->actingAs($this->staffUser);
        $this->assertFalse($this->staffUser->can('delete', $client));
    }

    public function test_client_can_be_created_with_valid_data(): void
    {
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '123-456-7890',
            'notes' => 'VIP Client',
        ];

        $client = Client::create([
            'tenant_id' => $this->tenant->id,
            ...$data,
        ]);

        $this->assertDatabaseHas('clients', $data);
        $this->assertEquals('John Doe', $client->name);
    }

    public function test_client_has_many_events(): void
    {
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $client->events()->createMany([
            ['title' => 'Event 1', 'event_date' => now(), 'location' => 'Venue', 'guest_count' => 50, 'status' => 'Completed'],
            ['title' => 'Event 2', 'event_date' => now(), 'location' => 'Venue', 'guest_count' => 75, 'status' => 'Pending'],
        ]);

        $this->assertCount(2, $client->events);
    }

    public function test_client_get_completed_events_count(): void
    {
        $client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $client->events()->createMany([
            ['title' => 'Event 1', 'event_date' => now(), 'location' => 'Venue', 'guest_count' => 50, 'status' => 'Completed'],
            ['title' => 'Event 2', 'event_date' => now(), 'location' => 'Venue', 'guest_count' => 75, 'status' => 'Pending'],
        ]);

        $this->assertEquals(1, $client->getCompletedEventsCount());
    }
}
