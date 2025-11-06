<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use JsonException;

class Setting extends Model
{
    /**
     * Supported data type identifiers.
     */
    public const DATA_TYPE_STRING = 'string';
    public const DATA_TYPE_INTEGER = 'integer';
    public const DATA_TYPE_BOOLEAN = 'boolean';
    public const DATA_TYPE_DECIMAL = 'decimal';
    public const DATA_TYPE_JSON = 'json';
    public const DATA_TYPE_ARRAY = 'array';

    /**
     * Mass assignable attributes.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'key',
        'value',
        'data_type',
    ];

    /**
     * Validation rule map keyed by data type.
     *
     * @var array<string, array<int, string>>
     */
    private const DATA_TYPE_RULES = [
        self::DATA_TYPE_STRING => ['string'],
        self::DATA_TYPE_INTEGER => ['integer'],
        self::DATA_TYPE_BOOLEAN => ['boolean'],
        self::DATA_TYPE_DECIMAL => ['numeric'],
        self::DATA_TYPE_JSON => ['json'],
        self::DATA_TYPE_ARRAY => ['array'],
    ];

    /**
     * Return the supported data type identifiers.
     *
     * @return array<int, string>
     */
    public static function supportedDataTypes(): array
    {
        return array_keys(self::DATA_TYPE_RULES);
    }

    /**
     * Return validation rules that enforce a value for the given data type.
     *
     * @param  string  $dataType
     * @return array<int, string>
     */
    public static function rulesForDataType(string $dataType): array
    {
        return self::DATA_TYPE_RULES[$dataType] ?? [];
    }

    /**
     * Normalize a value so it can be stored as text while honouring the data type.
     *
     * @param  mixed  $value
     * @param  string  $dataType
     */
    public static function normalizeValue(mixed $value, string $dataType): string
    {
        return match ($dataType) {
            self::DATA_TYPE_BOOLEAN => self::normalizeBoolean($value),
            self::DATA_TYPE_INTEGER => (string) (int) $value,
            self::DATA_TYPE_DECIMAL => self::normalizeDecimal($value),
            self::DATA_TYPE_JSON, self::DATA_TYPE_ARRAY => self::normalizeJson($value),
            default => (string) $value,
        };
    }

    /**
     * Cast a stored value back to a typed PHP value.
     *
     * @param  string|null  $value
     * @param  string  $dataType
     * @return mixed
     */
    public static function castValue(?string $value, string $dataType): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($dataType) {
            self::DATA_TYPE_BOOLEAN => filter_var($value, FILTER_VALIDATE_BOOL),
            self::DATA_TYPE_INTEGER => (int) $value,
            self::DATA_TYPE_DECIMAL => (float) $value,
            self::DATA_TYPE_JSON, self::DATA_TYPE_ARRAY => self::castJson($value),
            default => $value,
        };
    }

    /**
     * Retrieve a typed value for the given key.
     *
     * @param  string  $key
     * @param  mixed  $default
     * @return mixed
     */
    public static function valueForKey(string $key, mixed $default = null): mixed
    {
        $setting = static::query()->where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        return self::castValue($setting->value, $setting->data_type);
    }

    /**
     * Retrieve typed values for all settings that share the given prefix.
     *
     * @param  string  $prefix
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    public static function valuesWithPrefix(string $prefix, array $defaults = []): array
    {
        $settings = static::query()
            ->where('key', 'like', sprintf('%s%%', $prefix))
            ->get();

        $resolved = [];

        foreach ($settings as $setting) {
            $withoutPrefix = Str::after($setting->key, $prefix);

            if ($withoutPrefix === '') {
                continue;
            }

            $resolved[$withoutPrefix] = self::castValue(
                $setting->value,
                $setting->data_type,
            );
        }

        return array_replace($defaults, $resolved);
    }

    /**
     * Provide a consistent API representation.
     *
     * @return array<string, mixed>
     */
    public function toApiArray(): array
    {
        return [
            'key' => $this->key,
            'value' => self::castValue($this->value, $this->data_type),
            'data_type' => $this->data_type,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    /**
     * Route model binding should use the setting key.
     */
    public function getRouteKeyName(): string
    {
        return 'key';
    }

    private static function normalizeBoolean(mixed $value): string
    {
        $bool = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        return $bool ? '1' : '0';
    }

    private static function normalizeDecimal(mixed $value): string
    {
        if (is_string($value) && is_numeric($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (string) $value;
        }

        return (string) (float) $value;
    }

    private static function normalizeJson(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        try {
            $encoded = json_encode($value, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $encoded = 'null';
        }

        return (string) $encoded;
    }

    private static function castJson(string $value): mixed
    {
        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }
}
