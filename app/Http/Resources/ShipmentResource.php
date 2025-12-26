<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'awb' => $this->awb,
            'status' => $this->status,
            'formatted_status' => $this->formatted_status,
            'shipping_date' => $this->shipping_date?->format('Y-m-d'),
            'total_items' => $this->total_items,
            'total_weight' => $this->total_weight,
            'total_dimension' => $this->total_dimension,
            'notes' => $this->notes,
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            'shipment_stops' => ShipmentStopResource::collection($this->whenLoaded('shipmentStops')),
            'origin' => ShipmentStopResource::collection($this->whenLoaded('origin')),
            'destinations' => ShipmentStopResource::collection($this->whenLoaded('destinations')),
        ];
    }
}