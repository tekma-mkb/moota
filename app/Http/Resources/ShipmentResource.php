<?php

namespace App\Http\Resources;

use App\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'awb' => $this->awb,
            'status' => $this->status,
            'status_label' => $this->when($this->status, $this->getStatusLabel()),
            'status_color' => $this->when($this->status, $this->getStatusColor()),
            'shipping_date' => $this->shipping_date,
            'total_items' => $this->total_items,
            'total_weight' => (float) $this->total_weight,
            'total_dimension' => $this->total_dimension,
            'notes' => $this->notes,
            'created_by' => $this->whenLoaded('createdBy', function () {
                return [
                    'id' => $this->createdBy?->id,
                    'name' => $this->createdBy?->name,
                ];
            }),
            'updated_by' => $this->whenLoaded('updatedBy', function () {
                return [
                    'id' => $this->updatedBy?->id,
                    'name' => $this->updatedBy?->name,
                ];
            }),
            'stops' => $this->whenLoaded('stops', function () {
                return ShipmentStopResource::collection($this->stops);
            }),
            'stops_count' => $this->when($this->stops_count !== null, $this->stops_count),
            'pickup_stops_count' => $this->when($this->pickup_stops_count !== null, $this->pickup_stops_count),
            'dropoff_stops_count' => $this->when($this->dropoff_stops_count !== null, $this->dropoff_stops_count),
            'has_pickup_stops' => $this->when(isset($this->has_pickup_stops), $this->has_pickup_stops),
            'has_dropoff_stops' => $this->when(isset($this->has_dropoff_stops), $this->has_dropoff_stops),
            'unique_items_count' => $this->when($this->unique_items_count !== null, $this->unique_items_count),
            'total_pickup_quantity' => $this->when($this->total_pickup_quantity !== null, $this->total_pickup_quantity),
            'total_dropoff_quantity' => $this->when($this->total_dropoff_quantity !== null, $this->total_dropoff_quantity),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /**
     * Get formatted status label.
     */
    protected function getStatusLabel(): string
    {
        return ShipmentService::getStatusOptions()[$this->status] ?? $this->status;
    }

    /**
     * Get status color for UI.
     */
    protected function getStatusColor(): string
    {
        return ShipmentService::getStatusColor($this->status);
    }
}
