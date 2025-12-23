<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\ShipmentStop;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShipmentStopItemFactory extends Factory
{
    protected $model = \App\Models\ShipmentStopItem::class;

    public function definition(): array
    {
        return [
            'shipment_stop_id' => ShipmentStop::factory(),
            'item_id' => Item::factory(),
            'qty' => fake()->numberBetween(1, 10),
            'action' => fake()->randomElement(['pickup', 'dropoff', 'transfer']),
            'status' => fake()->randomElement(['pending', 'completed', 'canceled']),
            'item_notes' => fake()->optional()->sentence(),
        ];
    }
}