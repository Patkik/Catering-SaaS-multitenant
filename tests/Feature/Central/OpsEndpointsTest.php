<?php

declare(strict_types=1);

namespace Tests\Feature\Central;

use App\Models\Tenant;
use App\Models\User;
use App\Services\Ops\TenantBackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Mockery\MockInterface;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OpsEndpointsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // In sqlite :memory: testing, the central connection is isolated and needs migrations.
        Artisan::call('migrate', [
            '--database' => 'central',
            '--force' => true,
        ]);
    }

    public function test_ops_routes_require_authentication(): void
    {
        $tenant = Tenant::factory()->create();

        $this->get('/admin/ops/health')->assertRedirect('/login');
        $this->get('/admin/ops/audit')->assertRedirect('/login');
        $this->post('/admin/ops/backup/central')->assertRedirect('/login');
        $this->post("/admin/ops/backup/tenant/{$tenant->id}")->assertRedirect('/login');
    }

    public function test_ops_routes_require_super_admin_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/ops/health')->assertForbidden();
        $this->actingAs($user)->get('/admin/ops/audit')->assertForbidden();
    }

    public function test_health_endpoint_returns_expected_keys_for_super_admin(): void
    {
        $user = $this->createSuperAdminUser();

        $response = $this->actingAs($user)->get('/admin/ops/health');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'status',
                'checks' => [
                    'central_database' => ['ok', 'message'],
                    'backup_directory' => ['ok', 'path', 'message'],
                ],
            ]);
    }

    public function test_audit_endpoint_returns_metrics_keys_for_super_admin(): void
    {
        $user = $this->createSuperAdminUser();

        Tenant::factory()->create(['provisioning_status' => Tenant::STATUS_READY]);
        Tenant::factory()->create(['provisioning_status' => Tenant::STATUS_FAILED]);

        $response = $this->actingAs($user)->get('/admin/ops/audit');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'status',
                'metrics' => [
                    'tenants_by_provisioning_status',
                    'recent_failed_provisioning_count',
                    'connection_error_count',
                ],
            ]);
    }

    public function test_backup_endpoints_return_success_or_skipped_structure(): void
    {
        $user = $this->createSuperAdminUser();
        $tenant = Tenant::factory()->create();

        $this->mock(TenantBackupService::class, function (MockInterface $mock) use ($tenant): void {
            $mock->shouldReceive('backupCentralDatabase')
                ->once()
                ->andReturn([
                    'status' => 'skipped',
                    'reason' => 'mysqldump command is not available on this host.',
                    'scope' => 'central',
                ]);

            $mock->shouldReceive('backupTenantDatabase')
                ->once()
                ->withArgs(static fn (Tenant $routeTenant): bool => $routeTenant->id === $tenant->id)
                ->andReturn([
                    'status' => 'skipped',
                    'reason' => 'mysqldump command is not available on this host.',
                    'scope' => 'tenants/'.$tenant->id,
                ]);
        });

        $this->actingAs($user)
            ->post('/admin/ops/backup/central')
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'status',
                'result',
            ])
            ->assertJson([
                'success' => true,
                'status' => 'skipped',
            ]);

        $this->actingAs($user)
            ->post("/admin/ops/backup/tenant/{$tenant->id}")
            ->assertOk()
            ->assertJsonStructure([
                'success',
                'status',
                'result',
            ])
            ->assertJson([
                'success' => true,
                'status' => 'skipped',
            ]);
    }

    private function createSuperAdminUser(): User
    {
        Role::firstOrCreate(['name' => 'Super Admin']);

        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }
}
