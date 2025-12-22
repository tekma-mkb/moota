<?php

namespace Database\Factories;

use App\Models\ShipmentStopItem;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShipmentStopItem>
 */
class ShipmentStopItemFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = ShipmentStopItem::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'item_id' => Item::factory(),
            'qty' => fake()->numberBetween(1, 10),
            'action' => 'pickup', // Will be set in relationship or states
            'status' => 'pending', // Will be set in states
            'item_notes' => fake()->optional(0.3)->sentence(),
        ];
    }

    /**
     * Indicate that item action is pickup.
     */
    public function pickup(): static
    {
        return $this->state(fn (array $attributes) => [
            'action' => 'pickup',
            'status' => fake()->randomElement(['pending', 'completed', 'canceled']),
        ]);
    }

    /**
     * Indicate that item action is drop-off.
     */
    public function dropoff(): static
    {
        return $this->state(fn (array $attributes) => [
            'action' => 'dropoff',
            'status' => fake()->randomElement(['pending', 'completed', 'canceled']),
        ]);
    }

    /**
     * Indicate that item action is transfer.
     */
    public function transfer(): static
    {
        return $this->state(fn (array $attributes) => [
            'action' => 'transfer',
            'status' => fake()->randomElement(['pending', 'completed', 'canceled']),
        ]);
    }

    /**
     * Indicate that item is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
        ]);
    }

    /**
     * Indicate that item is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
        ]);
    }

    /**
     * Indicate that item is canceled.
     */
    public function canceled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'canceled',
        ]);
    }

    /**
     * Create item for specific item.
     */
    public function forItem(Item|int $item): static
    {
        $itemId = $item instanceof Item ? $item->id : $item;
        
        return $this->state(fn (array $attributes) => [
            'item_id' => $itemId,
        ]);
    }

    /**
     * Create item with specific quantity.
     */
    public function withQuantity(int $quantity): static
    {
        return $this->state(fn (array $attributes) => [
            'qty' => $quantity,
        ]);
    }

    /**
     * Create item with small quantity (1-3).
     */
    public function smallQuantity(): static
    {
        return $this->state(fn (array $attributes) => [
            'qty' => fake()->numberBetween(1, 3),
        ]);
    }

    /**
     * Create item with medium quantity (4-7).
     */
    public function mediumQuantity(): static
    {
        return $this->state(fn (array $attributes) => [
            'qty' => fake()->numberBetween(4, 7),
        ]);
    }

    /**
     * Create item with large quantity (8-15).
     */
    public function largeQuantity(): static
    {
        return $this->state(fn (array $attributes) => [
            'qty' => fake()->numberBetween(8, 15),
        ]);
    }

    /**
     * Create item with notes.
     */
    public function withNotes(): static
    {
        return $this->state(fn (array $attributes) => [
            'item_notes' => fake()->sentence(),
        ]);
    }

    /**
     * Create a complex item with notes and specific quantity.
     */
    public function complex(): static
    {
        return $this
            ->withQuantity(fake()->numberBetween(2, 8))
            ->withNotes();
    }
}
