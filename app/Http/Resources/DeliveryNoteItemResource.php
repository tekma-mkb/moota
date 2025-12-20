<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryNoteItemResource extends JsonResource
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
            'delivery_note_id' => $this->delivery_note_id,
            'item_id' => $this->item_id,
            'item' => [
                'id' => $this->item->id,
                'name' => $this->item->name,
                'item_group' => $this->item->item_group,
                'uom' => $this->item->uom,
                'erpnext_docname' => $this->item->erpnext_docname,
            ],
            'erpnext_docname' => $this->erpnext_docname,
            'quantity' => $this->quantity,
            'description' => $this->description,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}