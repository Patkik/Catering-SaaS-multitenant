<?php

declare(strict_types=1);

namespace Tests\Stubs;

use App\Jobs\TenantJob;
use Illuminate\Contracts\Queue\ShouldQueue;

class TestTenantJob implements ShouldQueue
{
    use TenantJob;

    public ?bool $testResult = null;

    public function handle(): void
    {
        $this->testResult = true;
    }
}
