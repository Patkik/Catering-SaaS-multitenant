<?php

declare(strict_types=1);

namespace Tests\Stubs;

use App\Jobs\TenantJob;
use Illuminate\Contracts\Queue\ShouldQueue;

class TestTenantJobWithTracking implements ShouldQueue
{
    use TenantJob;

    public bool $handleWasCalled = false;

    public function handle(): void
    {
        $this->handleWasCalled = true;
    }
}
