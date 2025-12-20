<?php

namespace Database\Factories;

use App\Models\DeliveryNote;
use App\Models\Item;
use App\Models\DeliveryNoteItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DeliveryNoteItem>
 */
class DeliveryNoteItemFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = DeliveryNoteItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'delivery_note_id' => DeliveryNote::factory(),
            'item_id' => Item::factory(),
            'erpnext_docname' => fn ($attributes) => Item::find($attributes['item_id'])?->erpnext_docname,
            'quantity' => $this->faker->numberBetween(1, 10),
            'description' => $this->faker->optional()->sentence(),
        ];
    }
}