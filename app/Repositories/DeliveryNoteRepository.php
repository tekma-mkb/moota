<?php

namespace App\Repositories;

use App\Models\DeliveryNote;
use Illuminate\Database\Eloquent\Collection;

class DeliveryNoteRepository extends BaseRepository
{
    public function __construct(DeliveryNote $model)
    {
        parent::__construct($model);
    }

    public function withRelations(): self
    {
        return $this->with([
            'customer',
            'shippingAddress',
            'deliveryNoteItems.item'
        ]);
    }

    public function withCustomerAndAddress(): self
    {
        return $this->with(['customer', 'shippingAddress']);
    }

    public function searchForAutocomplete(string $search = '', ?int $customerId = null): Collection
    {
        return $this->model->with(['customer:id,name', 'shippingAddress:id,title,customer_id'])
            ->select(['id', 'customer_id', 'shipping_address_id', 'posting_date', 'status'])
            ->where('status', '!=', 'Cancelled')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('id', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($customerQuery) use ($search) {
                            $customerQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($customerId, function ($query) use ($customerId) {
                return $query->where('customer_id', $customerId);
            })
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();
    }
}