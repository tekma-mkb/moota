<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAddressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize incoming payload before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_id' => $this->input('customer_id'),
            'is_primary' => $this->boolean('is_primary'),
            'contact_name' => $this->normalizeString($this->input('contact_name')),
            'contact_phone' => $this->normalizeString($this->input('contact_phone')),
            'title' => $this->normalizeString($this->input('title')),
            'type' => $this->normalizeString($this->input('type')),
            'district' => $this->normalizeString($this->input('district')),
            'city' => $this->normalizeString($this->input('city')),
            'province' => $this->normalizeString($this->input('province')),
            'notes' => $this->normalizeString($this->input('notes')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'is_primary' => ['required', 'boolean'],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:255'],
            'detail' => ['required', 'string'],
            'district' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'notes' => ['required', 'string', 'max:255'],
            'coordinates' => ['required', 'array'],
            'coordinates.lat' => ['required', 'numeric'],
            'coordinates.lng' => ['required', 'numeric'],
        ];
    }

    private function normalizeString(mixed $value): string
    {
        return trim((string) $value);
    }
}
