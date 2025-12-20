<?php

namespace App\Services\ErpNext\DataTransferObjects;

class DeliveryNotePullResult
{
    /**
     * @param  string  $status  Either "ok" or "disabled".
     */
    private function __construct(
        public readonly string $status,
        public readonly int $created = 0,
        public readonly int $updated = 0,
        public readonly int $skipped = 0,
    ) {
    }

    /**
     * Result representing an integration that is not active/configured.
     */
    public static function disabled(): self
    {
        return new self('disabled');
    }

    /**
     * Result representing a successful pull cycle.
     */
    public static function success(int $created, int $updated, int $skipped): self
    {
        return new self('ok', $created, $updated, $skipped);
    }

    /**
     * Whether the pull routine skipped execution.
     */
    public function wasSkipped(): bool
    {
        return $this->status === 'disabled';
    }

    /**
     * Represent the result as a plain array for logging or responses.
     *
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'created' => $this->created,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
        ];
    }
}