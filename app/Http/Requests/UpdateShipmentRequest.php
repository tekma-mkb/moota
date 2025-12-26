<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'awb' => 'sometimes|string|size:10|unique:shipments,awb,'.$this->route('shipment')->id.'|regex:/^[A-Z0-9]+$/',
            'status' => 'required|in:Draft,In Progress,Completed,Cancelled',
            'shipping_date' => 'required|date',
            'notes' => 'nullable|string',
            'stops' => 'required|array|min:1',
            'stops.*.id' => 'nullable|exists:shipment_stops,id',
            'stops.*.customer_id' => 'required_without:stops.*.delivery_note_id|nullable|exists:customers,id',
            'stops.*.address_id' => 'required_without:stops.*.delivery_note_id|nullable|exists:addresses,id',
            'stops.*.delivery_note_id' => 'nullable|exists:delivery_notes,id',
            'stops.*.contact_person' => 'nullable|string|max:255',
            'stops.*.contact_phone' => 'nullable|string|max:255',
            'stops.*.sequence' => 'required|integer|min:1',
            'stops.*.is_origin' => 'required|boolean',
            'stops.*.status' => 'nullable|in:pending,picked up,delivered,canceled',
            'stops.*.stop_notes' => 'nullable|string',
            'stops.*.use_delivery_note_items' => 'boolean',
            'stops.*.items' => 'required|array|min:1',
            'stops.*.items.*.id' => 'nullable|exists:shipment_stop_items,id',
            'stops.*.items.*.item_id' => 'required|exists:items,id',
            'stops.*.items.*.qty' => 'required|integer|min:1',
            'stops.*.items.*.status' => 'nullable|in:pending,completed,canceled',
            'stops.*.items.*.item_notes' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'stops.required' => 'At least one stop is required.',
            'stops.min' => 'At least one stop is required.',
            'stops.*.items.required' => 'Each stop must have at least one item.',
            'stops.*.items.min' => 'Each stop must have at least one item.',
            'awb.regex' => 'The AWB must contain only uppercase letters and numbers.',
            'awb.size' => 'The AWB must be exactly 10 characters.',
        ];
    }
}