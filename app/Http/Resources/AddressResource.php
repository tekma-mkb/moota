<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_id' => $this->customer_id,
            'erpnext_docname' => $this->erpnext_docname,
            'is_primary' => $this->is_primary,
            'contact_name' => $this->contact_name,
            'contact_phone' => $this->contact_phone,
            'title' => $this->title,
            'type' => $this->type,
            'detail' => $this->detail,
            'district' => $this->district,
            'city' => $this->city,
            'province' => $this->province,
            'notes' => $this->notes,
            'coordinates' => $this->coordinates,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}