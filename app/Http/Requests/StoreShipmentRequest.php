<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'shipping_date' => 'required|date|after_or_equal:today',
            'notes' => 'nullable|string|max:1000',
            'stops' => 'required|array|min:1',
            'stops.*.customer_id' => 'required|exists:customers,id',
            'stops.*.address_id' => 'required|exists:addresses,id',
            'stops.*.delivery_note_id' => 'nullable|exists:delivery_notes,id',
            'stops.*.contact_person' => 'nullable|string|max:255',
            'stops.*.contact_phone' => 'nullable|string|max:20',
            'stops.*.type' => 'required|in:pickup,drop-off',
            'stops.*.stop_notes' => 'nullable|string|max:1000',
            'stops.*.items' => 'nullable|array',
            'stops.*.items.*.item_id' => 'required|exists:items,id',
            'stops.*.items.*.qty' => 'required|integer|min:1',
            'stops.*.items.*.action' => 'nullable|in:pickup,dropoff,transfer',
            'stops.*.items.*.item_notes' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'shipping_date.required' => 'Shipping date is required.',
            'shipping_date.after_or_equal' => 'Shipping date cannot be in the past.',
            'stops.required' => 'At least one stop is required.',
            'stops.min' => 'At least one stop is required.',
            'stops.*.customer_id.required' => 'Customer is required for each stop.',
            'stops.*.customer_id.exists' => 'Selected customer is invalid.',
            'stops.*.address_id.required' => 'Address is required for each stop.',
            'stops.*.address_id.exists' => 'Selected address is invalid.',
            'stops.*.delivery_note_id.exists' => 'Selected delivery note is invalid.',
            'stops.*.type.required' => 'Stop type is required.',
            'stops.*.type.in' => 'Stop type must be either pickup or drop-off.',
            'stops.*.items.*.item_id.required' => 'Item is required.',
            'stops.*.items.*.item_id.exists' => 'Selected item is invalid.',
            'stops.*.items.*.qty.required' => 'Quantity is required.',
            'stops.*.items.*.qty.min' => 'Quantity must be at least 1.',
            'stops.*.items.*.action.in' => 'Item action must be pickup, drop-off, or transfer.',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $this->validateStopTypes($validator);
            $this->validateDeliveryNotes($validator);
            $this->validateItemBalance($validator);
        });
    }

    /**
     * Validate stop types sequence.
     */
    protected function validateStopTypes($validator)
    {
        $stops = $this->input('stops', []);
        
        if (empty($stops)) {
            return;
        }

        // Check if first stop is pickup (normal workflow)
        $firstStop = $stops[0] ?? null;
        if ($firstStop && $firstStop['type'] !== 'pickup') {
            $validator->errors()->add('stops.0.type', 'First stop should typically be a pickup location.');
        }

        // Check if there's at least one pickup
        $hasPickup = collect($stops)->contains('type', 'pickup');
        if (!$hasPickup) {
            $validator->errors()->add('stops', 'At least one pickup stop is required.');
        }
    }

    /**
     * Validate delivery note assignments.
     */
    protected function validateDeliveryNotes($validator)
    {
        $stops = $this->input('stops', []);
        $deliveryNoteIds = [];

        foreach ($stops as $index => $stop) {
            if (!empty($stop['delivery_note_id'])) {
                $deliveryNoteId = $stop['delivery_note_id'];
                
                if (in_array($deliveryNoteId, $deliveryNoteIds)) {
                    $validator->errors()->add("stops.{$index}.delivery_note_id", 'This delivery note is already assigned to another stop.');
                }
                
                $deliveryNoteIds[] = $deliveryNoteId;

                // Check if delivery note matches the customer
                $deliveryNote = \App\Models\DeliveryNote::find($deliveryNoteId);
                if ($deliveryNote && $deliveryNote->customer_id != $stop['customer_id']) {
                    $validator->errors()->add("stops.{$index}.delivery_note_id", 'Delivery note must belong to the same customer.');
                }
            }
        }
    }

    /**
     * Validate item balance between pickup and drop-off stops.
     */
    protected function validateItemBalance($validator)
    {
        $stops = $this->input('stops', []);
        $itemBalances = [];

        foreach ($stops as $stop) {
            if (!isset($stop['items']) || !is_array($stop['items'])) {
                continue;
            }

            foreach ($stop['items'] as $item) {
                $itemId = $item['item_id'];
                $qty = $item['qty'];
                $action = $item['action'] ?? ($stop['type'] === 'pickup' ? 'pickup' : 'dropoff');

                if (!isset($itemBalances[$itemId])) {
                    $itemBalances[$itemId] = ['pickup' => 0, 'dropoff' => 0];
                }

                $itemBalances[$itemId][$action] += $qty;
            }
        }

        foreach ($itemBalances as $itemId => $balance) {
            if ($balance['pickup'] !== $balance['dropoff']) {
                $item = \App\Models\Item::find($itemId);
                $itemName = $item ? $item->name : 'Unknown item';
                $validator->errors()->add('stops', "Total pickup and drop-off quantities must match for {$itemName}. Current: {$balance['pickup']} pickup vs {$balance['dropoff']} drop-off.");
            }
        }
    }
}
