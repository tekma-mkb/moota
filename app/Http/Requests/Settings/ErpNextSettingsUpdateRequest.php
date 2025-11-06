<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class ErpNextSettingsUpdateRequest extends FormRequest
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
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'base_url' => ['required', 'url'],
            'is_active' => ['required', 'boolean'],
            'api_key' => ['required', 'string'],
            'api_secret' => ['required', 'string'],
            'allowed_item_group' => ['nullable', 'string'],
            'background_update_interval' => ['required', 'integer', 'min:1'],
            'available_customer' => ['required', 'boolean'],
            'available_customer_field_name' => ['nullable', 'string'],
        ];
    }
}
