<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ErpNextSettingsUpdateRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ErpNextSettingsController extends Controller
{
    /**
     * Supported ERPNext setting definitions.
     *
     * @var array<string, array<string, mixed>>
     */
    private const SETTING_DEFINITIONS = [
        'base_url' => [
            'key' => 'erpnext.base_url',
            'data_type' => Setting::DATA_TYPE_STRING,
            'default' => null,
        ],
        'is_active' => [
            'key' => 'erpnext.is_active',
            'data_type' => Setting::DATA_TYPE_BOOLEAN,
            'default' => false,
        ],
        'api_key' => [
            'key' => 'erpnext.api_key',
            'data_type' => Setting::DATA_TYPE_STRING,
            'default' => null,
        ],
        'api_secret' => [
            'key' => 'erpnext.api_secret',
            'data_type' => Setting::DATA_TYPE_STRING,
            'default' => null,
        ],
        'allowed_item_group' => [
            'key' => 'erpnext.allowed_item_group',
            'data_type' => Setting::DATA_TYPE_ARRAY,
            'default' => [],
        ],
        'background_update_interval' => [
            'key' => 'erpnext.background_update_interval',
            'data_type' => Setting::DATA_TYPE_INTEGER,
            'default' => 60,
        ],
        'available_customer' => [
            'key' => 'erpnext.available_customer',
            'data_type' => Setting::DATA_TYPE_BOOLEAN,
            'default' => false,
        ],
        'available_customer_field_name' => [
            'key' => 'erpnext.available_customer_field_name',
            'data_type' => Setting::DATA_TYPE_STRING,
            'default' => null,
        ],
    ];

    /**
     * Display the ERPNext settings page.
     */
    public function edit(): Response
    {
        $erpNextDefaults = [
            'base_url' => null,
            'is_active' => false,
            'api_key' => null,
            'api_secret' => null,
            'allowed_item_group' => [],
            'background_update_interval' => 60,
            'available_customer' => false,
            'available_customer_field_name' => null,
        ];
        return Inertia::render('settings/ErpNext', [
            'settings' => [
                'erpnext' => Setting::valuesWithPrefix('erpnext.', $erpNextDefaults),
            ],
        ]);
    }

    /**
     * Persist the ERPNext settings.
     */
    public function update(
        ErpNextSettingsUpdateRequest $request,
    ): RedirectResponse {
        $validated = $request->validated();

        foreach (self::SETTING_DEFINITIONS as $field => $definition) {
            $value = $validated[$field] ?? $definition['default'];

            if (in_array($field, ['is_active', 'available_customer'], true)) {
                $value = $request->boolean($field);
            }

            if ($field === 'background_update_interval') {
                $value = max(1, (int) $value);
            }

            if ($field === 'available_customer_field_name') {
                $value = isset($value) ? trim((string) $value) : null;
                if ($value === '') {
                    $value = null;
                }
            }

            if ($field === 'allowed_item_group') {
                if (is_string($value)) {
                    $value = preg_split('/\r?\n/', $value);
                }

                if (is_array($value)) {
                    $value = array_values(array_filter(
                        array_map(
                            static fn ($item) => trim((string) $item),
                            $value
                        ),
                        static fn ($item) => $item !== ''
                    ));
                } else {
                    $value = [];
                }
            }

            if (
                $definition['data_type'] === Setting::DATA_TYPE_ARRAY
                && $value === null
            ) {
                $value = [];
            }

            Setting::updateOrCreate(
                ['key' => $definition['key']],
                [
                    'data_type' => $definition['data_type'],
                    'value' => Setting::normalizeValue(
                        $value,
                        $definition['data_type'],
                    ),
                ],
            );
        }

        return to_route('erpnext-settings.edit');
    }
}
