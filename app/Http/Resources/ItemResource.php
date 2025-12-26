<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'erpnext_docname' => $this->erpnext_docname,
            'name' => $this->name,
            'item_group' => $this->item_group,
            'uom' => $this->uom,
            'weight' => $this->weight,
            'dimension' => $this->dimension,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}