<?php

namespace App\Services\ErpNext\Traits;

use Illuminate\Support\Facades\Log;

trait HasServiceLogging
{
    /**
     * Get the service-specific log channel name.
     */
    abstract protected function getLogChannel(): string;

    /**
     * Log a debug message to the service-specific channel.
     */
    protected function logDebug(string $message, array $context = []): void
    {
        Log::channel($this->getLogChannel())->debug($message, $context);
    }

    /**
     * Log an info message to the service-specific channel.
     */
    protected function logInfo(string $message, array $context = []): void
    {
        Log::channel($this->getLogChannel())->info($message, $context);
    }

    /**
     * Log a warning message to the service-specific channel.
     */
    protected function logWarning(string $message, array $context = []): void
    {
        Log::channel($this->getLogChannel())->warning($message, $context);
    }

    /**
     * Log an error message to the service-specific channel.
     */
    protected function logError(string $message, array $context = []): void
    {
        Log::channel($this->getLogChannel())->error($message, $context);
    }

    /**
     * Log the start of a pull operation.
     */
    protected function logPullStart(string $entityType, array $context = []): void
    {
        $this->logInfo("Starting {$entityType} pull operation", $context);
    }

    /**
     * Log the completion of a pull operation.
     */
    protected function logPullComplete(string $entityType, int $created, int $updated, int $skipped, array $context = []): void
    {
        $this->logInfo("{$entityType} pull operation completed", array_merge($context, [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'total_processed' => $created + $updated + $skipped,
        ]));
    }

    /**
     * Log API request details.
     */
    protected function logApiRequest(string $endpoint, array $query = [], array $context = []): void
    {
        $this->logDebug("Making API request to {$endpoint}", array_merge($context, [
            'endpoint' => $endpoint,
            'query' => $query,
        ]));
    }

    /**
     * Log API response details.
     */
    protected function logApiResponse(string $endpoint, int $status, array $context = []): void
    {
        $this->logDebug("API response received from {$endpoint}", array_merge($context, [
            'endpoint' => $endpoint,
            'status' => $status,
        ]));
    }

    /**
     * Log API error details.
     */
    protected function logApiError(string $endpoint, string $error, int $status = null, array $context = []): void
    {
        $this->logError("API request failed for {$endpoint}", array_merge($context, [
            'endpoint' => $endpoint,
            'error' => $error,
            'status' => $status,
        ]));
    }

    /**
     * Log record processing details.
     */
    protected function logRecordProcessing(string $entityType, string $docname, string $action, array $context = []): void
    {
        $this->logDebug("Processing {$entityType} record: {$docname} - {$action}", array_merge($context, [
            'entity_type' => $entityType,
            'docname' => $docname,
            'action' => $action,
        ]));
    }

    /**
     * Log skipped record with reason.
     */
    protected function logRecordSkipped(string $entityType, string $docname, string $reason, array $context = []): void
    {
        $this->logWarning("Skipped {$entityType} record: {$docname} - {$reason}", array_merge($context, [
            'entity_type' => $entityType,
            'docname' => $docname,
            'reason' => $reason,
        ]));
    }
}
