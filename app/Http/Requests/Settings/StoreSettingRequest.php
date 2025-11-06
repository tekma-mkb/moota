<?php

namespace App\Http\Requests\Settings;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSettingRequest extends FormRequest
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
        $dataType = (string) $this->input('data_type', Setting::DATA_TYPE_STRING);

        return [
            'key' => ['required', 'string', Rule::unique('settings', 'key')],
            'value' => array_merge(['required'], Setting::rulesForDataType($dataType)),
            'data_type' => ['required', 'string', Rule::in(Setting::supportedDataTypes())],
        ];
    }
}
