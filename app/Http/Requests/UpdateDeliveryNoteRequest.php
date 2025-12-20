<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDeliveryNoteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'erpnext_docname' => $this->normalizeNullableString($this->input('erpnext_docname')),
            'notes' => $this->normalizeNullableString($this->input('notes')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $deliveryNoteId = $this->route('delivery_note')->id;

        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'shipping_address_id' => ['required', 'exists:addresses,id'],
            'erpnext_docname' => ['nullable', 'string', 'max:255', 'unique:delivery_notes,erpnext_docname,' . $deliveryNoteId],
            'status' => ['nullable', 'string', 'in:Draft,To Bill,Completed,Return Issued,Cancelled,Closed'],
            'delivery_date' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.description' => ['nullable', 'string'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Customer is required.',
            'shipping_address_id.required' => 'Shipping address is required.',
            'items.required' => 'At least one item is required.',
            'items.*.item_id.required' => 'Item is required for each delivery item.',
            'items.*.quantity.required' => 'Quantity is required for each delivery item.',
            'items.*.quantity.min' => 'Quantity must be at least 1.',
        ];
    }

    /**
     * Normalize string inputs that should allow null values.
     */
    private function normalizeNullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}