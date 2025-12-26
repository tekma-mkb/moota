<?php

namespace App\Repositories;

use App\Models\Shipment;

class ShipmentRepository extends BaseRepository
{
    public function __construct(Shipment $model)
    {
        parent::__construct($model);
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