<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentStopResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_id' => $this->shipment_id,
            'customer_id' => $this->customer_id,
            'customer' => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'erpnext_docname' => $this->customer->erpnext_docname,
            ],
            'address_id' => $this->address_id,
            'address' => [
                'id' => $this->address->id,
                'title' => $this->address->title,
                'type' => $this->address->type,
                'detail' => $this->address->detail,
                'district' => $this->address->district,
                'city' => $this->address->city,
                'province' => $this->address->province,
            ],
            'delivery_note_id' => $this->delivery_note_id,
            'contact_person' => $this->contact_person,
            'contact_phone' => $this->contact_phone,
            'responsible_person' => $this->responsible_person,
            'responsible_phone' => $this->responsible_phone,
            'sequence' => $this->sequence,
            'is_origin' => $this->is_origin,
            'is_origin_label' => $this->is_origin_label,
            'status' => $this->status,
            'formatted_status' => $this->formatted_status,
            'actual_arrival_time' => $this->actual_arrival_time?->format('Y-m-d H:i:s'),
            'stop_notes' => $this->stop_notes,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            'items' => ShipmentStopItemResource::collection($this->whenLoaded('shipmentStopItems')),
        ];
    }
}