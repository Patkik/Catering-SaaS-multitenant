<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TenantFactory extends Factory
{
    public function definition(): array
    {
        $id = strtolower($this->faker->slug(2));
        $databaseSuffix = Str::lower(Str::random(8));

        return [
            'id' => $id,
            'company_name' => $this->faker->company(),
            'database_name' => 'tenant_'.$id.'_'.$databaseSuffix,
            'is_active' => true,
            'provisioning_status' => 'ready',
            'provisioned_at' => now(),
            'provisioning_error' => null,
            'plan' => 'basic',
        ];
    }
}
