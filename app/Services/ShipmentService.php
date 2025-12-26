<?php

namespace App\Services;

use App\Repositories\ShipmentRepository;

class ShipmentService extends BaseService
{
    public function __construct(ShipmentRepository $repository)
    {
        $this->repository = $repository;
    }

    public function createShipmentWithStops(array $shipmentData, array $stopsData): array
    {
        $shipment = $this->repository->createWithStops($shipmentData, $stopsData);
        $shipment->calculateTotals();
        return $shipment->load(['createdBy', 'updatedBy', 'shipmentStops', 'shipmentStops.customer', 'shipmentStops.address'])->toArray();
    }

    public function prepareShipmentData(array $validatedData, int $userId): array
    {
        $stopsData = $validatedData['stops'] ?? [];
        unset($validatedData['stops']);

        $validatedData['created_by'] = $userId;
        $validatedData['updated_by'] = $userId;

        return [
            'shipment_data' => $validatedData,
            'stops_data' => $stopsData,
        ];
    }

    public function prepareUpdateData(array $validatedData, int $userId): array
    {
        $stopsData = $validatedData['stops'] ?? [];
        unset($validatedData['stops']);

        $validatedData['updated_by'] = $userId;

        return [
            'shipment_data' => $validatedData,
            'stops_data' => $stopsData,
        ];
    }

    public function getShipmentWithRelations(int $id): array
    {
        $shipment = $this->repository->withRelations()->findOrFail($id);
        return $shipment->toArray();
    }

    public function getFormData(): array
    {
        return [
            'items' => $this->repository->getItemsForForm()->toArray(),
            'delivery_notes' => $this->getDeliveryNotesForForm(),
            'statuses' => ['Draft', 'In Progress', 'Completed', 'Cancelled'],
        ];
    }

    private function getDeliveryNotesForForm(): array
    {
        return \App\Models\DeliveryNote::with(['customer:id,name', 'shippingAddress:id,title,customer_id'])
            ->select(['id', 'customer_id', 'shipping_address_id', 'posting_date', 'status'])
            ->where('status', '!=', 'Cancelled')
            ->get()
            ->toArray();
    }

    public function updateShipmentWithStops(int $id, array $shipmentData, array $stopsData): array
    {
        $shipment = $this->repository->findOrFail($id);
        $shipment->update($shipmentData);

        $existingStopIds = [];
        foreach ($stopsData as $stopData) {
            $itemsData = $stopData['items'] ?? [];
            unset($stopData['items'], $stopData['use_delivery_note_items']);

            if (isset($stopData['id'])) {
                $stop = $shipment->shipmentStops()->find($stopData['id']);
                $stop->update($stopData);
                $existingStopIds[] = $stop->id;
            } else {
                $stopData['shipment_id'] = $shipment->id;
                $stopData['status'] = $stopData['status'] ?? 'pending';
                $stop = $shipment->shipmentStops()->create($stopData);
                $existingStopIds[] = $stop->id;
            }

            $existingItemIds = [];
            $itemsToCreate = [];
            foreach ($itemsData as $itemData) {
                if (isset($itemData['id'])) {
                    $item = $stop->shipmentStopItems()->find($itemData['id']);
                    $item->update($itemData);
                    $existingItemIds[] = $item->id;
                } else {
                    $itemData['shipment_stop_id'] = $stop->id;
                    $itemData['status'] = $itemData['status'] ?? 'pending';
                    $itemsToCreate[] = $itemData;
                }
            }

            if (!empty($itemsToCreate)) {
                $stop->shipmentStopItems()->createMany($itemsToCreate);
            }

            $stop->shipmentStopItems()
                ->whereNotIn('id', $existingItemIds)
                ->delete();
        }

        $shipment->shipmentStops()
            ->whereNotIn('id', $existingStopIds)
            ->delete();

        $shipment->calculateTotals();
        return $shipment->load(['createdBy', 'updatedBy'])->toArray();
    }
}