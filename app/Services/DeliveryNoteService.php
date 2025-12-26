<?php

namespace App\Services;

use App\Repositories\DeliveryNoteRepository;

class DeliveryNoteService extends BaseService
{
    public function __construct(DeliveryNoteRepository $repository)
    {
        parent::__construct($repository);
    }

    public function createWithItems(array $deliveryNoteData, array $itemsData): array
    {
        $deliveryNote = $this->repository->create($deliveryNoteData);

        foreach ($itemsData as $itemData) {
            $deliveryNote->deliveryNoteItems()->create($itemData);
        }

        return $deliveryNote->load('deliveryNoteItems')->toArray();
    }

    public function updateWithItems(int $id, array $deliveryNoteData, array $itemsData): array
    {
        $deliveryNote = $this->repository->findOrFail($id);
        $deliveryNote->update($deliveryNoteData);

        $deliveryNote->deliveryNoteItems()->delete();
        foreach ($itemsData as $itemData) {
            $deliveryNote->deliveryNoteItems()->create($itemData);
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
            'customers' => \App\Models\Customer::orderBy('name')->get()->toArray(),
            'addresses' => \App\Models\Address::with('customer')->get()->toArray(),
            'items' => \App\Models\Item::orderBy('name')->get()->toArray(),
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