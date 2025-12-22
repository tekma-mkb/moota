<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentStopItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_stop_id' => $this->shipment_stop_id,
            'item_id' => $this->item_id,
            'item' => $this->whenLoaded('item', function () {
                return [
                    'id' => $this->item?->id,
                    'name' => $this->item?->name,
                    'sku' => $this->item?->sku,
                    'weight' => (float) ($this->item?->weight ?? 0),
                    'dimension' => $this->item?->dimension,
                    'item_group' => $this->item?->item_group,
                ];
            }),
            'qty' => $this->qty,
            'action' => $this->action,
            'action_label' => $this->when($this->action, $this->getActionLabel()),
            'action_color' => $this->when($this->action, $this->getActionColor()),
            'status' => $this->status,
            'status_label' => $this->when($this->status, $this->getStatusLabel()),
            'status_color' => $this->when($this->status, $this->getStatusColor()),
            'item_notes' => $this->item_notes,
            'total_weight' => $this->when($this->item, (float) $this->total_weight),
            'total_volume' => $this->when($this->item, (float) $this->total_volume),
            'is_pickup' => $this->when(isset($this->is_pickup), $this->is_pickup),
            'is_dropoff' => $this->when(isset($this->is_dropoff), $this->is_dropoff),
            'is_transfer' => $this->when(isset($this->is_transfer), $this->is_transfer),
            'is_completed' => $this->when(isset($this->is_completed), $this->is_completed),
            'is_pending' => $this->when(isset($this->is_pending), $this->is_pending),
            'is_canceled' => $this->when(isset($this->is_canceled), $this->is_canceled),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * Get formatted action label.
     */
    protected function getActionLabel(): string
    {
        return match($this->action) {
            'pickup' => 'Pickup',
            'dropoff' => 'Drop-off',
            'transfer' => 'Transfer',
            default => ucfirst($this->action),
        };
    }

    /**
     * Get action color for UI.
     */
    protected function getActionColor(): string
    {
        return match($this->action) {
            'pickup' => 'blue',
            'dropoff' => 'green',
            'transfer' => 'orange',
            default => 'gray',
        };
    }

    /**
     * Get formatted status label.
     */
    protected function getStatusLabel(): string
    {
        return match($this->status) {
            'pending' => 'Pending',
            'completed' => 'Completed',
            'canceled' => 'Canceled',
            default => ucfirst($this->status),
        };
    }

    /**
     * Get status color for UI.
     */
    protected function getStatusColor(): string
    {
        return match($this->status) {
            'pending' => 'yellow',
            'completed' => 'green',
            'canceled' => 'red',
            default => 'gray',
        };
    }
}
