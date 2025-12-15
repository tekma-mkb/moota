<?php

namespace Database\Factories;

use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Item>
 */
class ItemFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = Item::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->words(3, true),
            'item_group' => $this->faker->randomElement(['Electronics', 'Clothing', 'Furniture', 'Food', 'Books']),
            'uom' => $this->faker->randomElement(['kg', 'pcs', 'm', 'l', 'box']),
                  'weight' => $this->faker->randomFloat(3, 0.1, 1000),
            'dimension' => [
                'length' => $this->faker->randomFloat(2, 1, 100),
                'width' => $this->faker->randomFloat(2, 1, 100),
                'height' => $this->faker->randomFloat(2, 1, 100),
            ],
            'erpnext_docname' => $this->faker->unique()->regexify('[A-Z]{3}-[0-9]{4}'),
        ];
    }
}
