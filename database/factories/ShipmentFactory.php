<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shipment>
 */
class ShipmentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = Shipment::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'awb' => fn() => Shipment::generateUniqueAwb(),
            'status' => fake()->randomElement(['Draft', 'In Progress', 'Completed', 'Cancelled']),
            'shipping_date' => fake()->dateTimeBetween('now', '+30 days'),
            'total_items' => 0, // Will be calculated
            'total_weight' => 0, // Will be calculated
            'total_dimension' => null, // Will be calculated
            'notes' => fake()->optional(0.7)->sentence(),
            'created_by' => User::factory(),
        ];
    }

    /**
     * Indicate that the shipment is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'Draft',
        ]);
    }

    /**
     * Indicate that the shipment is in progress.
     */
    public function inProgress(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'In Progress',
        ]);
    }

    /**
     * Indicate that the shipment is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'Completed',
        ]);
    }

    /**
     * Indicate that the shipment is cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'Cancelled',
        ]);
    }

    /**
     * Create a shipment with stops.
     */
    public function withStops(int $stopCount = 2): static
    {
        return $this->has(
            \App\Models\ShipmentStop::factory()
                ->count($stopCount)
                ->sequence(function ($sequence) {
                    $isFirst = $sequence->index === 0;
                    return [
                        'type' => $isFirst ? 'pickup' : 'drop-off',
                        'sequence' => $sequence->index + 1,
                    ];
                }),
            'stops'
        );
    }
}
