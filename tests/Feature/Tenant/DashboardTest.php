<?php

namespace Tests\Feature\Tenant;

use App\Livewire\Tenant\Dashboard;
use App\Models\CaterEvent;
use App\Models\Client;
use App\Models\CaterPackage;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $adminUser;
    private Client $client;
    private CaterPackage $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::factory()->create();
        $this->adminUser = User::factory()->create();

        $this->app->instance('tenant', $this->tenant);

        TenantUser::factory()->create([
            'user_id' => $this->adminUser->id,
            'tenant_id' => $this->tenant->id,
            'role' => TenantUser::ROLE_ADMIN,
        ]);

        $this->client = Client::factory()->create(['tenant_id' => $this->tenant->id]);
        $this->package = CaterPackage::factory()->create(['tenant_id' => $this->tenant->id]);
    }

    public function test_dashboard_total_clients_count(): void
    {
        Client::factory()->count(5)->create(['tenant_id' => $this->tenant->id]);

        $this->actingAs($this->adminUser);
        $dashboard = app(Dashboard::class);
        $this->assertEquals(6, $dashboard->getTotalClients());
    }

    public function test_dashboard_total_packages_count(): void
    {
        CaterPackage::factory()->count(3)->create(['tenant_id' => $this->tenant->id]);

        $this->actingAs($this->adminUser);
        $dashboard = app(Dashboard::class);
        $this->assertEquals(4, $dashboard->getTotalPackages());
    }

    public function test_dashboard_monthly_bookings(): void
    {
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'event_date' => now(),
        ]);
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'event_date' => now()->copy()->subMonthNoOverflow(),
        ]);

        $this->actingAs($this->adminUser);
        $dashboard = app(Dashboard::class);
        $this->assertEquals(1, $dashboard->getMonthlyBookings());
    }

    public function test_dashboard_total_revenue(): void
    {
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'total_amount' => 1000.00,
            'payment_status' => 'Fully Paid',
        ]);
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'total_amount' => 500.00,
            'payment_status' => 'Unpaid',
        ]);

        $this->actingAs($this->adminUser);
        $dashboard = app(Dashboard::class);
        $this->assertEquals(1000.00, $dashboard->getTotalRevenue());
    }

    public function test_dashboard_unpaid_events_count(): void
    {
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'payment_status' => 'Unpaid',
        ]);
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'payment_status' => 'Fully Paid',
        ]);

        $this->actingAs($this->adminUser);
        $dashboard = app(Dashboard::class);
        $this->assertEquals(1, $dashboard->getUnpaidEventsCount());
    }

    public function test_dashboard_upcoming_events(): void
    {
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'title' => 'Future Event',
            'event_date' => now()->addDays(3),
        ]);
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'title' => 'Past Event',
            'event_date' => now()->subDays(3),
        ]);

        $this->actingAs($this->adminUser);
        $dashboard = app(Dashboard::class);
        $upcoming = $dashboard->getUpcomingEvents();
        $this->assertCount(1, $upcoming);
        $this->assertEquals('Future Event', $upcoming[0]['title']);
    }

    public function test_dashboard_payment_status_overview(): void
    {
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'payment_status' => 'Fully Paid',
        ]);
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'payment_status' => 'Unpaid',
        ]);
        CaterEvent::factory()->create([
            'tenant_id' => $this->tenant->id,
            'client_id' => $this->client->id,
            'payment_status' => 'Partial',
        ]);

        $this->actingAs($this->adminUser);
        $dashboard = app(Dashboard::class);
        $overview = $dashboard->getPaymentStatusOverview();
        $this->assertCount(3, $overview['labels']);
        $this->assertCount(3, $overview['series']);
    }
}
