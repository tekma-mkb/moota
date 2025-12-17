<?php

namespace App\Services\ErpNext;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;

class ErpNextApiResponse
{
    /**
     * Create an ERPNext API response wrapper.
     */
    public function __construct(
        public readonly array $data,
        public readonly int $status,
        public readonly array $headers,
        public readonly bool $success,
        public readonly ?string $error = null,
    ) {
    }

    /**
     * Create a successful response from HTTP client response.
     */
    public static function success(Response $response): self
    {
        return new self(
            data: $response->json() ?? [],
            status: $response->status(),
            headers: $response->headers(),
            success: true,
        );
    }

    /**
     * Create an error response.
     */
    public static function error(string $message, int $status = 500, array $data = []): self
    {
        return new self(
            data: $data,
            status: $status,
            headers: [],
            success: false,
            error: $message,
        );
    }

    /**
     * Get the data records from the response.
     */
    public function getRecords(): Collection
    {
        return collect($this->data['data'] ?? []);
    }

    /**
     * Check if the response contains any records.
     */
    public function hasRecords(): bool
    {
        return $this->getRecords()->isNotEmpty();
    }

    /**
     * Get the total count of records.
     */
    public function getRecordCount(): int
    {
        return $this->data['data_count'] ?? $this->getRecords()->count();
    }

    /**
     * Get the message from the response (if any).
     */
    public function getMessage(): ?string
    {
        return $this->data['message'] ?? null;
    }

    /**
     * Check if this is a paginated response.
     */
    public function isPaginated(): bool
    {
        return isset($this->data['data_count']) && $this->hasRecords();
    }

    /**
     * Get pagination info.
     */
    public function getPaginationInfo(): array
    {
        return [
            'current_count' => $this->getRecords()->count(),
            'total_count' => $this->getRecordCount(),
            'has_more' => $this->isPaginated() && $this->getRecords()->count() === 200,
        ];
    }
}