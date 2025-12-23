<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        return [
            'awb' => Shipment::generateUniqueAWB(),
            'status' => fake()->randomElement(['Draft', 'In Progress', 'Completed', 'Cancelled']),
            'shipping_date' => fake()->date(),
            'total_items' => fake()->numberBetween(1, 100),
            'total_weight' => fake()->randomFloat(3, 0, 1000),
            'total_dimension' => null,
            'notes' => fake()->optional()->sentence(),
            'created_by' => User::factory(),
            'updated_by' => User::factory(),
        ];
    }
}