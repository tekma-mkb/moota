<?php

namespace App\Services;

use App\Repositories\DeliveryNoteRepository;

class DeliveryNoteService extends BaseService
{
    public function __construct(DeliveryNoteRepository $repository)
    {
        parent::__construct($repository);
    }

    public function getDeliveryNoteWithRelations(int $id): array
    {
        $deliveryNote = $this->repository->withRelations()->findOrFail($id);
        return $deliveryNote->toArray();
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