<?php

namespace App\Http\Requests;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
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
            'name' => $this->normalizeRequiredString($this->input('name')),
            'item_group' => $this->normalizeRequiredString($this->input('item_group')),
            'uom' => $this->normalizeRequiredString($this->input('uom')),
            'weight' => $this->normalizeNullableFloat($this->input('weight')),
            'dimension' => $this->normalizeNullableJson($this->input('dimension')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Item|null $item */
        $item = $this->route('item');

        return [
            'erpnext_docname' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('items', 'erpnext_docname')->ignore($item?->getKey()),
            ],
            'name' => ['required', 'string', 'max:255'],
            'item_group' => ['required', 'string', 'max:255'],
            'uom' => ['required', 'string', 'max:50'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:999999.999'],
            'dimension' => ['nullable', 'array'],
            'dimension.length' => ['nullable', 'numeric', 'min:0'],
            'dimension.width' => ['nullable', 'numeric', 'min:0'],
            'dimension.height' => ['nullable', 'numeric', 'min:0'],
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

    /**
     * Normalize string inputs that must be present.
     */
    private function normalizeRequiredString(mixed $value): string
    {
        return trim((string) $value);
    }

    /**
     * Normalize float inputs that should allow null values.
     */
    private function normalizeNullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) $value;
    }

    /**
     * Normalize JSON/array inputs that should allow null values.
     */
    private function normalizeNullableJson(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    /**
     * Normalize boolean inputs that should allow null values.
     */
    private function normalizeNullableBoolean(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (bool) $value;
    }
}
