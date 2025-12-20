<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryNoteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'customer' => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'erpnext_docname' => $this->customer->erpnext_docname,
            ],
            'shipping_address_id' => $this->shipping_address_id,
            'shipping_address' => [
                'id' => $this->shippingAddress->id,
                'title' => $this->shippingAddress->title,
                'type' => $this->shippingAddress->type,
                'detail' => $this->shippingAddress->detail,
                'district' => $this->shippingAddress->district,
                'city' => $this->shippingAddress->city,
                'province' => $this->shippingAddress->province,
                'contact_name' => $this->shippingAddress->contact_name,
                'contact_phone' => $this->shippingAddress->contact_phone,
            ],
            'erpnext_docname' => $this->erpnext_docname,
            'status' => $this->status,
            'formatted_status' => $this->formatted_status,
            'delivery_date' => $this->delivery_date->format('Y-m-d'),
            'notes' => $this->notes,
            'items' => DeliveryNoteItemResource::collection($this->whenLoaded('deliveryNoteItems')),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}