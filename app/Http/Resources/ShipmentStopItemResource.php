<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentStopItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_stop_id' => $this->shipment_stop_id,
            'item_id' => $this->item_id,
            'item' => [
                'id' => $this->item->id,
                'name' => $this->item->name,
                'erpnext_docname' => $this->item->erpnext_docname,
                'uom' => $this->item->uom,
                'weight' => $this->item->weight,
                'dimension' => $this->item->dimension,
            ],
            'qty' => $this->qty,
            'status' => $this->status,
            'formatted_status' => $this->formatted_status,
            'item_notes' => $this->item_notes,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}