<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep central connection schema available for tenancy models during tests.
        Artisan::call('migrate', [
            '--database' => 'central',
            '--force' => true,
        ]);

        // Tenant module models rely on these tenant tables in feature tests.
        Artisan::call('migrate', [
            '--path' => database_path('migrations/tenant/2024_01_01_000002_create_catering_tables.php'),
            '--realpath' => true,
            '--force' => true,
        ]);
    }
}
