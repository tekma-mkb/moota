<?php

namespace App\Repositories;

use App\Models\Shipment;
use Illuminate\Database\Eloquent\Collection;

class ShipmentRepository extends BaseRepository
{
    public function __construct(Shipment $model)
    {
        parent::__construct($model);
    }

    public function createWithStops(array $shipmentData, array $stopsData): Shipment
    {
        $shipment = $this->model->create($shipmentData);

        foreach ($stopsData as $stopData) {
            $itemsData = $stopData['items'] ?? [];
            unset($stopData['items'], $stopData['use_delivery_note_items']);

            $stopData['shipment_id'] = $shipment->id;
            $stopData['status'] = $stopData['status'] ?? 'pending';

            $stop = $shipment->shipmentStops()->create($stopData);

            if (!empty($itemsData)) {
                $stopItems = [];
                foreach ($itemsData as $itemData) {
                    $itemData['shipment_stop_id'] = $stop->id;
                    $itemData['status'] = $itemData['status'] ?? 'pending';
                    $stopItems[] = $itemData;
                }
                $stop->shipmentStopItems()->createMany($stopItems);
            }
        }

        return $shipment;
    }

    public function getForForm(): Collection
    {
        return $this->model->with(['customer', 'shippingAddress'])
            ->where('status', '!=', 'Cancelled')
            ->get(['id', 'customer_id', 'shipping_address_id', 'posting_date', 'status']);
    }

    public function getItemsForForm(): Collection
    {
        return \App\Models\Item::select(['id', 'name', 'uom', 'weight', 'dimension'])
            ->orderBy('name')
            ->get();
    }

    public function withRelations(): self
    {
        return $this->with([
            'createdBy',
            'updatedBy',
            'shipmentStops.customer',
            'shipmentStops.address',
            'shipmentStops.deliveryNote',
            'shipmentStops.shipmentStopItems.item'
        ]);
    }

    public function findByAwb(string $awb): ?Shipment
    {
        return $this->model->where('awb', $awb)->first();
    }

    public function findByStatus(string $status): Collection
    {
        return $this->model->where('status', $status)->get();
    }
}