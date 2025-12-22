<?php

namespace Database\Seeders;

use App\Models\Shipment;
use App\Models\ShipmentStop;
use App\Models\ShipmentStopItem;
use App\Models\Customer;
use App\Models\Address;
use App\Models\DeliveryNote;
use App\Models\Item;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding shipments...');

        // Get existing data or create sample data
        $customers = Customer::take(5)->get() ?? Customer::factory()->count(5)->create();
        $addresses = Address::take(10)->get() ?? Address::factory()->count(10)->create();
        $deliveryNotes = DeliveryNote::take(10)->get() ?? DeliveryNote::factory()->count(10)->create();
        $items = Item::take(20)->get() ?? Item::factory()->count(20)->create();

        // Create different types of shipments
        $this->createDraftShipments($customers, $addresses, $items);
        $this->createInProgressShipments($customers, $addresses, $deliveryNotes, $items);
        $this->createCompletedShipments($customers, $addresses, $deliveryNotes, $items);
        $this->createComplexShipments($customers, $addresses, $deliveryNotes, $items);

        $this->command->info('Shipments seeded successfully!');
    }

    /**
     * Create draft shipments.
     */
    private function createDraftShipments($customers, $addresses, $items): void
    {
        // Simple draft shipments
        for ($i = 0; $i < 3; $i++) {
            $shipment = Shipment::factory()
                ->draft()
                ->create();

            // Create one pickup and one drop-off stop
            $pickupStop = ShipmentStop::factory()
                ->pickup()
                ->pending()
                ->forCustomer($customers->random())
                ->withSequence(1)
                ->create([
                    'shipment_id' => $shipment->id,
                ]);

            $dropoffStop = ShipmentStop::factory()
                ->dropoff()
                ->pending()
                ->forCustomer($customers->random())
                ->withSequence(2)
                ->create([
                    'shipment_id' => $shipment->id,
                ]);

            // Add items to stops
            $this->addItemsToStop($pickupStop, $items, 'pickup', 2);
            $this->addItemsToStop($dropoffStop, $items, 'dropoff', 2);
        }
    }

    /**
     * Create in-progress shipments.
     */
    private function createInProgressShipments($customers, $addresses, $deliveryNotes, $items): void
    {
        // Shipments with delivery notes
        for ($i = 0; $i < 4; $i++) {
            $shipment = Shipment::factory()
                ->inProgress()
                ->create();

            // Create pickup stop with delivery note
            $pickupStop = ShipmentStop::factory()
                ->pickup()
                ->pending()
                ->forCustomer($customers->random())
                ->withSequence(1)
                ->create([
                    'shipment_id' => $shipment->id,
                    'delivery_note_id' => $deliveryNotes->random()->id,
                ]);

            // Create drop-off stop
            $dropoffStop = ShipmentStop::factory()
                ->dropoff()
                ->pending()
                ->forCustomer($customers->random())
                ->withSequence(2)
                ->create([
                    'shipment_id' => $shipment->id,
                ]);

            // Auto-populate items from delivery note for pickup
            $pickupStop->autoPopulateFromDeliveryNote();

            // Add matching items to drop-off
            $this->copyItemsToStop($dropoffStop, $pickupStop->items, 'dropoff');
        }
    }

    /**
     * Create completed shipments.
     */
    private function createCompletedShipments($customers, $addresses, $deliveryNotes, $items): void
    {
        // Completed shipments with history
        for ($i = 0; $i < 5; $i++) {
            $shipment = Shipment::factory()
                ->completed()
                ->create();

            // Create completed pickup stop
            $pickupStop = ShipmentStop::factory()
                ->pickup()
                ->completed()
                ->forCustomer($customers->random())
                ->withSequence(1)
                ->create([
                    'shipment_id' => $shipment->id,
                ]);

            // Create completed drop-off stop
            $dropoffStop = ShipmentStop::factory()
                ->dropoff()
                ->completed()
                ->forCustomer($customers->random())
                ->withSequence(2)
                ->create([
                    'shipment_id' => $shipment->id,
                ]);

            // Add items to stops
            $this->addItemsToStop($pickupStop, $items, 'pickup', 3);
            $this->addItemsToStop($dropoffStop, $items, 'dropoff', 3);

            // Mark items as completed
            $pickupStop->items()->update(['status' => 'completed']);
            $dropoffStop->items()->update(['status' => 'completed']);
        }
    }

    /**
     * Create complex multi-stop shipments.
     */
    private function createComplexShipments($customers, $addresses, $deliveryNotes, $items): void
    {
        // Multi-stop shipments (3-4 stops)
        for ($i = 0; $i < 3; $i++) {
            $stopCount = rand(3, 4);
            $shipment = Shipment::factory()
                ->inProgress()
                ->create();

            $pickupCustomer = $customers->random();
            $dropoffCustomers = $customers->random($stopCount - 1);

            // Create pickup stop
            $pickupStop = ShipmentStop::factory()
                ->pickup()
                ->pending()
                ->forCustomer($pickupCustomer)
                ->withSequence(1)
                ->create([
                    'shipment_id' => $shipment->id,
                    'delivery_note_id' => $deliveryNotes->random()->id,
                ]);

            $pickupStop->autoPopulateFromDeliveryNote();

            // Create multiple drop-off stops
            foreach ($dropoffCustomers as $index => $customer) {
                $dropoffStop = ShipmentStop::factory()
                    ->dropoff()
                    ->pending()
                    ->forCustomer($customer)
                    ->withSequence($index + 2)
                    ->create([
                        'shipment_id' => $shipment->id,
                    ]);

                // Distribute items across drop-off stops
                $itemCount = ceil($pickupStop->items->count() / $dropoffCustomers->count());
                $this->addItemsToStop($dropoffStop, $items, 'dropoff', $itemCount);
            }
        }
    }

    /**
     * Add items to a stop.
     */
    private function addItemsToStop($stop, $items, string $action, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            ShipmentStopItem::factory()->create([
                'shipment_stop_id' => $stop->id,
                'item_id' => $items->random()->id,
                'qty' => rand(1, 5),
                'action' => $action,
                'status' => 'pending',
            ]);
        }
    }

    /**
     * Copy items from one stop to another with different action.
     */
    private function copyItemsToStop($targetStop, $sourceItems, string $action): void
    {
        foreach ($sourceItems as $sourceItem) {
            ShipmentStopItem::factory()->create([
                'shipment_stop_id' => $targetStop->id,
                'item_id' => $sourceItem->item_id,
                'qty' => $sourceItem->qty,
                'action' => $action,
                'status' => 'pending',
            ]);
        }
    }
}
