<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Address>
 */
class AddressFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = Address::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'erpnext_docname' => $this->faker->unique()->regexify('[A-Z]{4}-[0-9]{3}'),
            'title' => $this->faker->streetAddress(),
            'detail' => $this->faker->streetAddress(),
            'district' => $this->faker->citySuffix(),
            'city' => $this->faker->city(),
            'province' => $this->faker->state(),
            'is_primary' => $this->faker->boolean(20), // 20% chance of being primary
            'contact_phone' => $this->faker->phoneNumber(),
            'coordinates' => [
                'lat' => $this->faker->latitude(-6.3, -6.1), // Jakarta area
                'lng' => $this->faker->longitude(106.7, 106.9), // Jakarta area
            ],
        ];
    }
}