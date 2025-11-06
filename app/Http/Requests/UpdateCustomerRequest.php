<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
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
            'phone' => $this->normalizeRequiredString($this->input('phone')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Customer|null $customer */
        $customer = $this->route('customer');

        return [
            'erpnext_docname' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('customers', 'erpnext_docname')->ignore($customer?->getKey()),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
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
}
