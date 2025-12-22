<?php

namespace App\Http\Resources;

use App\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentStopResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_id' => $this->shipment_id,
            'customer_id' => $this->customer_id,
            'customer' => $this->whenLoaded('customer', function () {
                return [
                    'id' => $this->customer?->id,
                    'name' => $this->customer?->name,
                    'phone' => $this->customer?->phone,
                ];
            }),
            'address_id' => $this->address_id,
            'address' => $this->whenLoaded('address', function () {
                return [
                    'id' => $this->address?->id,
                    'customer_id' => $this->address?->customer_id,
                    'title' => $this->address?->title,
                    'type' => $this->address?->type,
                    'address' => $this->address?->address,
                    'contact_name' => $this->address?->contact_name,
                    'contact_phone' => $this->address?->contact_phone,
                ];
            }),
            'delivery_note_id' => $this->delivery_note_id,
            'delivery_note' => $this->whenLoaded('deliveryNote', function () {
                return [
                    'id' => $this->deliveryNote?->id,
                    'docname' => $this->deliveryNote?->docname,
                    'customer_id' => $this->deliveryNote?->customer_id,
                ];
            }),
            'responsible_name' => $this->when(
                $this->responsible_name || $this->getResponsiblePerson(),
                $this->responsible_name ?: $this->getResponsiblePerson()
            ),
            'responsible_phone' => $this->when(
                $this->responsible_phone || $this->getResponsiblePhone(),
                $this->responsible_phone ?: $this->getResponsiblePhone()
            ),
            'sequence' => $this->sequence,
            'type' => $this->type,
            'type_label' => $this->when($this->type, $this->getTypeLabel()),
            'type_color' => $this->when($this->type, $this->getTypeColor()),
            'status' => $this->status,
            'status_label' => $this->when($this->status, $this->getStatusLabel()),
            'status_color' => $this->when($this->status, $this->getStatusColor()),
            'scheduled_arrival_time' => $this->scheduled_arrival_time,
            'actual_arrival_time' => $this->actual_arrival_time,
            'notes' => $this->notes,
            'items' => $this->whenLoaded('items', function () {
                return ShipmentStopItemResource::collection($this->items);
            }),
            'items_count' => $this->when($this->items_count !== null, $this->items_count),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * Get responsible person name with smart fallback.
     */
    protected function getResponsiblePerson(): ?string
    {
        // Priority: Address contact -> Customer name
        if ($this->address?->contact_name) {
            return $this->address->contact_name;
        }
        
        if ($this->customer?->name) {
            return $this->customer->name;
        }
        
        return null;
    }

    /**
     * Get responsible person phone with smart fallback.
     */
    protected function getResponsiblePhone(): ?string
    {
        // Priority: Address contact phone -> Customer phone
        if ($this->address?->contact_phone) {
            return $this->address->contact_phone;
        }
        
        if ($this->customer?->phone) {
            return $this->customer->phone;
        }
        
        return null;
    }

    /**
     * Get type label.
     */
    protected function getTypeLabel(): string
    {
        return match($this->type) {
            'pickup' => 'Pickup',
            'drop-off' => 'Drop-off',
            default => ucfirst($this->type),
        };
    }

    /**
     * Get type color for UI.
     */
    protected function getTypeColor(): string
    {
        return match($this->type) {
            'pickup' => 'blue',
            'drop-off' => 'green',
            default => 'gray',
        };
    }

    /**
     * Get formatted status label.
     */
    protected function getStatusLabel(): string
    {
        return ShipmentService::getStopStatusOptions()[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Get status color for UI.
     */
    protected function getStatusColor(): string
    {
        return ShipmentService::getStopStatusColor($this->status);
    }
}
