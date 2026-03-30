<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Stancl\Tenancy\Database\DatabaseManager;
use Stancl\Tenancy\Jobs\CreateDatabase;
use Stancl\Tenancy\Jobs\MigrateDatabase;

class TenantSeeder extends Seeder
{
    /**
     * Seed sample tenants into the database.
     */
    public function run(): void
    {
        $databaseManager = app(DatabaseManager::class);

        $tenants = [
            [
                'id' => 'acmecorp',
                'company_name' => 'ACME Corporation',
                'domain' => 'acmecorp.localhost',
            ],
            [
                'id' => 'foodies-catering',
                'company_name' => 'Foodies Catering Co.',
                'domain' => 'foodies.localhost',
            ],
            [
                'id' => 'elite-events',
                'company_name' => 'Elite Events Catering',
                'domain' => 'elite-events.localhost',
            ],
        ];

        foreach ($tenants as $tenantData) {
            $domain = $tenantData['domain'];
            unset($tenantData['domain']);

            // Create tenant through the model to fire TenantCreated event.
            // This triggers Stancl's provisioning pipeline (create + migrate DB).
            $tenant = Tenant::firstOrCreate(
                ['id' => $tenantData['id']],
                [
                    'company_name' => $tenantData['company_name'],
                    'provisioning_status' => Tenant::STATUS_PENDING,
                    'plan' => Tenant::PLAN_BASIC,
                ]
            );

            // Create domain for tenant
            $tenant->domains()->firstOrCreate([
                'domain' => $domain,
            ]);

            // If tenant exists but its DB is missing, provision it now.
            $databaseName = $tenant->database()->getName();
            $databaseExists = $tenant->database()->manager()->databaseExists($databaseName);

            if (! $databaseExists) {
                (new CreateDatabase($tenant))->handle($databaseManager);
                (new MigrateDatabase($tenant))->handle();

                $tenant->update([
                    'database_name' => $databaseName,
                    'provisioning_status' => Tenant::STATUS_READY,
                    'provisioned_at' => now(),
                    'provisioning_error' => null,
                ]);
            }
        }
    }
}
