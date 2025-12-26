<?php

namespace App\Services;

use App\Repositories\DeliveryNoteRepository;

class DeliveryNoteService extends BaseService
{
    protected DeliveryNoteRepository $repository;

    public function __construct(DeliveryNoteRepository $repository)
    {
        $this->repository = $repository;
    }

    public function prepareDeliveryNoteData(array $validatedData): array
    {
        $itemsData = $validatedData['items'] ?? [];
        unset($validatedData['items']);

        return [
            'delivery_note_data' => $validatedData,
            'items_data' => $itemsData,
        ];
    }

    public function createWithItems(array $deliveryNoteData, array $itemsData): array
    {
        $deliveryNote = $this->repository->create($deliveryNoteData);

        if (!empty($itemsData)) {
            $deliveryNote->deliveryNoteItems()->createMany($itemsData);
        }

        return $deliveryNote->load('deliveryNoteItems')->toArray();
    }

    public function updateWithItems(int $id, array $deliveryNoteData, array $itemsData): array
    {
        $deliveryNote = $this->repository->findOrFail($id);
        $deliveryNote->update($deliveryNoteData);

        $deliveryNote->deliveryNoteItems()->delete();

        if (!empty($itemsData)) {
            $deliveryNote->deliveryNoteItems()->createMany($itemsData);
        }

        return $deliveryNote->load('deliveryNoteItems')->toArray();
    }

    public function getDeliveryNoteWithRelations(int $id): array
    {
        $deliveryNote = $this->repository->withRelations()->findOrFail($id);
        return $deliveryNote->toArray();
    }

    public function getFormData(): array
    {
        return [
            'customers' => \App\Models\Customer::select(['id', 'name'])->orderBy('name')->get()->toArray(),
            'addresses' => \App\Models\Address::select(['id', 'title', 'customer_id', 'city'])
                ->with('customer:id,name')
                ->get()->toArray(),
            'items' => \App\Models\Item::select(['id', 'name', 'uom'])->orderBy('name')->get()->toArray(),
            'statuses' => ['Draft', 'To Bill', 'Completed', 'Return Issued', 'Cancelled', 'Closed'],
        ];
    }

    public function searchForAutocomplete(string $search = '', ?int $customerId = null): array
    {
        $deliveryNotes = $this->repository->searchForAutocomplete($search, $customerId);

        return $deliveryNotes->map(fn ($dn) => [
            'id' => $dn->id,
            'name' => "DN-{$dn->id} - {$dn->customer->name}",
            'customer' => $dn->customer->toArray(),
            'shipping_address' => $dn->shippingAddress->toArray(),
            'posting_date' => $dn->posting_date?->format('Y-m-d'),
            'status' => $dn->status,
        ])->toArray();
    }
}