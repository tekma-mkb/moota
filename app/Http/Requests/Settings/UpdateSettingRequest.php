<?php

namespace App\Http\Requests\Settings;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingRequest extends FormRequest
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
        /** @var \App\Models\Setting|null $setting */
        $setting = $this->route('setting');

        $dataType = (string) $this->input(
            'data_type',
            $setting?->data_type ?? Setting::DATA_TYPE_STRING
        );

        return [
            'key' => [
                'required',
                'string',
                Rule::unique('settings', 'key')->ignore($setting?->id),
            ],
            'value' => array_merge(['required'], Setting::rulesForDataType($dataType)),
            'data_type' => [
                'sometimes',
                'required',
                'string',
                Rule::in(Setting::supportedDataTypes()),
            ],
        ];
    }
}
