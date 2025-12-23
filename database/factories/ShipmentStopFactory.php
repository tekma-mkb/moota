<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Address;
use App\Models\Shipment;
use App\Models\DeliveryNote;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShipmentStopFactory extends Factory
{
    protected $model = \App\Models\ShipmentStop::class;

    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(),
            'customer_id' => Customer::factory(),
            'address_id' => Address::factory(),
            'delivery_note_id' => DeliveryNote::factory()->nullable(),
            'contact_person' => fake()->optional()->name(),
            'contact_phone' => fake()->optional()->phoneNumber(),
            'sequence' => fake()->numberBetween(1, 10),
            'type' => fake()->randomElement(['pickup', 'drop-off']),
            'status' => fake()->randomElement(['pending', 'picked up', 'delivered', 'canceled']),
            'actual_arrival_time' => fake()->optional()->dateTime(),
            'stop_notes' => fake()->optional()->sentence(),
        ];
    }
}