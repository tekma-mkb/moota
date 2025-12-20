<?php

namespace Database\Seeders;

use App\Models\DeliveryNote;
use App\Models\DeliveryNoteItem;
use Illuminate\Database\Seeder;

class DeliveryNoteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DeliveryNote::factory()
            ->count(10)
            ->create()
            ->each(function ($deliveryNote) {
                DeliveryNoteItem::factory()
                    ->count(rand(1, 5))
                    ->create(['delivery_note_id' => $deliveryNote->id]);
            });
    }
}