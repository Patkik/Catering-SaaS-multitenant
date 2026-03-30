<?php

namespace Database\Factories;

use App\Models\CaterEvent;
use App\Models\CaterPackage;
use App\Models\Client;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CaterEvent>
 */
class CaterEventFactory extends Factory
{
    protected $model = CaterEvent::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'client_id' => Client::factory(),
            'package_id' => CaterPackage::factory(),
            'title' => fake()->sentence(3),
            'event_date' => fake()->dateTimeBetween('-1 month', '+3 months'),
            'location' => fake()->address(),
            'guest_count' => fake()->numberBetween(10, 300),
            'status' => CaterEvent::STATUS_PENDING,
            'total_amount' => fake()->randomFloat(2, 1000, 50000),
            'downpayment_amount' => fake()->randomFloat(2, 0, 5000),
            'payment_status' => CaterEvent::PAYMENT_UNPAID,
        ];
    }
}
