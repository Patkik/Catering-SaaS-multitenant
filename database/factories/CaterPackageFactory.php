<?php

namespace Database\Factories;

use App\Models\CaterPackage;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CaterPackage>
 */
class CaterPackageFactory extends Factory
{
    protected $model = CaterPackage::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'price_per_head' => fake()->randomFloat(2, 10, 500),
            'min_guests' => fake()->numberBetween(1, 100),
            'includes_staffing' => fake()->boolean(),
        ];
    }
}
