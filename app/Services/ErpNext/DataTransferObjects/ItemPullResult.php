<?php

namespace App\Services\ErpNext\DataTransferObjects;

readonly class ItemPullResult
{
    /**
     * Create a new item pull result instance.
     */
    private function __construct(
        public bool $success,
        public bool $disabled,
        public int $created,
        public int $updated,
        public int $skipped,
    ) {
    }

    /**
     * Create a successful pull result.
     */
    public static function success(int $created, int $updated, int $skipped): self
    {
        return new self(
            success: true,
            disabled: false,
            created: $created,
            updated: $updated,
            skipped: $skipped,
        );
    }

    /**
     * Create a disabled pull result.
     */
    public static function disabled(): self
    {
        return new self(
            success: false,
            disabled: true,
            created: 0,
            updated: 0,
            skipped: 0,
        );
    }

    /**
     * Get the total number of processed records.
     */
    public function processed(): int
    {
        return $this->created + $this->updated + $this->skipped;
    }
}