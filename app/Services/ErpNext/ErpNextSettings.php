<?php

namespace App\Services\ErpNext;

use App\Models\Setting;

class ErpNextSettings
{
    /**
     * Create an ERPNext settings value object.
     */
    public function __construct(
        public readonly ?string $baseUrl,
        public readonly bool $isActive,
        public readonly ?string $apiKey,
        public readonly ?string $apiSecret,
        public readonly bool $availableCustomer,
        public readonly ?string $availableCustomerFieldName,
        public readonly array $allowedItemGroup = [],
    ) {
    }

    /**
     * Resolve the ERPNext settings from the persisted store.
     */
    public static function fromStore(): self
    {
        $defaults = [
            'base_url' => null,
            'is_active' => false,
            'api_key' => null,
            'api_secret' => null,
            'available_customer' => false,
            'available_customer_field_name' => null,
            'allowed_item_group' => [],
        ];

        $values = Setting::valuesWithPrefix('erpnext.', $defaults);

        return new self(
            self::normalizeUrl($values['base_url'] ?? null),
            (bool) ($values['is_active'] ?? false),
            self::normalizeNullableString($values['api_key'] ?? null),
            self::normalizeNullableString($values['api_secret'] ?? null),
            (bool) ($values['available_customer'] ?? false),
            self::normalizeNullableString($values['available_customer_field_name'] ?? null),
            $values['allowed_item_group'] ?? [],
        );
    }

    /**
     * Determine if the base URL and credentials are present.
     */
    public function isConfigured(): bool
    {
        return $this->baseUrl !== null
            && $this->apiKey !== null
            && $this->apiSecret !== null;
    }

    /**
     * Determine if ERPNext integration is fully enabled for use.
     */
    public function isReady(): bool
    {
        return $this->isActive && $this->isConfigured();
    }

    /**
     * Determine if a customer availability filter should be applied.
     */
    public function shouldFilterAvailableCustomers(): bool
    {
        return $this->availableCustomer
            && $this->availableCustomerFieldName !== null;
    }

    /**
     * Determine if item group filtering should be applied.
     */
    public function shouldFilterItemGroups(): bool
    {
        return !empty($this->allowedItemGroup);
    }

    /**
     * Provide the normalized base URL (without trailing slash).
     */
    public function baseUrl(): ?string
    {
        return $this->baseUrl;
    }

    private static function normalizeUrl(mixed $value): ?string
    {
        $value = self::normalizeNullableString($value);

        return $value === null ? null : rtrim($value, '/');
    }

    private static function normalizeNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}

