<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Address;
use App\Models\DeliveryNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DeliveryNote>
 */
class DeliveryNoteFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = DeliveryNote::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'shipping_address_id' => Address::factory(),
            'erpnext_docname' => $this->faker->unique()->regexify('DN-[0-9]{5}'),
            'status' => $this->faker->randomElement(['Draft', 'To Bill', 'Completed', 'Return Issued', 'Cancelled', 'Closed']),
            'delivery_date' => $this->faker->dateTimeBetween('now', '+30 days'),
            'notes' => $this->faker->optional()->sentence(),
        ];
    }
}