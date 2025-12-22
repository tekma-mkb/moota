<?php

namespace Database\Factories;

use App\Models\ShipmentStop;
use App\Models\Customer;
use App\Models\Address;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShipmentStop>
 */
class ShipmentStopFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = ShipmentStop::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'address_id' => Address::factory(),
            'delivery_note_id' => null, // Will be set in states
            'contact_person' => fake()->optional(0.5)->name(),
            'contact_phone' => fake()->optional(0.5)->phoneNumber(),
            'sequence' => 1, // Will be set in relationship
            'type' => 'pickup', // Will be set in relationship or states
            'status' => fake()->randomElement(['pending', 'picked up', 'delivered', 'canceled']),
            'actual_arrival_time' => fake()->optional(0.6)->dateTimeBetween('-1 week', 'now'),
            'stop_notes' => fake()->optional(0.4)->sentence(),
        ];
    }

    /**
     * Indicate that stop is a pickup.
     */
    public function pickup(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'pickup',
            'status' => fake()->randomElement(['pending', 'picked up', 'canceled']),
        ]);
    }

    /**
     * Indicate that stop is a drop-off.
     */
    public function dropoff(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'drop-off',
            'status' => fake()->randomElement(['pending', 'delivered', 'canceled']),
        ]);
    }

    /**
     * Indicate that stop is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'actual_arrival_time' => null,
        ]);
    }

    /**
     * Indicate that stop is completed (picked up or delivered based on type).
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $attributes['type'] === 'pickup' ? 'picked up' : 'delivered',
            'actual_arrival_time' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that stop is canceled.
     */
    public function canceled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'canceled',
        ]);
    }

    /**
     * Indicate that stop has a delivery note.
     */
    public function withDeliveryNote(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_note_id' => \App\Models\DeliveryNote::factory(),
        ]);
    }

    /**
     * Create a stop with items.
     */
    public function withItems(int $itemCount = 3): static
    {
        return $this->has(
            \App\Models\ShipmentStopItem::factory()
                ->count($itemCount)
                ->sequence(function ($sequence) {
                    return [
                        'action' => fn($attributes) => $attributes['type'] === 'pickup' ? 'pickup' : 'dropoff',
                    ];
                }),
            'items'
        );
    }

    /**
     * Create a stop for a specific customer.
     */
    public function forCustomer(Customer|int $customer): static
    {
        $customerId = $customer instanceof Customer ? $customer->id : $customer;
        
        return $this->state(fn (array $attributes) => [
            'customer_id' => $customerId,
            'address_id' => Address::factory()->create(['customer_id' => $customerId]),
        ]);
    }

    /**
     * Create a stop with specific sequence.
     */
    public function withSequence(int $sequence): static
    {
        return $this->state(fn (array $attributes) => [
            'sequence' => $sequence,
        ]);
    }

    /**
     * Create a complex stop with delivery note and items.
     */
    public function complex(): static
    {
        return $this
            ->withDeliveryNote()
            ->withItems(rand(3, 8));
    }
}
