<?php

namespace App\Services\ErpNext;

use App\Models\Customer;
use App\Services\ErpNext\DataTransferObjects\CustomerPullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use App\Services\ErpNext\Traits\HasServiceLogging;
use JsonException;

class CustomerPullService
{
    use HasServiceLogging;

    /**
     * Number of records requested per API page.
     */
    private const PAGE_SIZE = 200;

    /**
     * Instantiate the customer pull service.
     */
    public function __construct(
        private readonly ErpNextClient $client,
        private readonly ErpNextSettings $settings,
    ) {
    }

    /**
     * Get the service-specific log channel name.
     */
    protected function getLogChannel(): string
    {
        return 'erpnext_customer';
    }

    /**
     * Fetch customer records from ERPNext and upsert them locally.
     */
    public function pull(): CustomerPullResult
    {
        $this->logPullStart('Customer', [
            'service_ready' => $this->settings->isReady(),
            'filter_available' => $this->settings->shouldFilterAvailableCustomers(),
        ]);

        if (! $this->settings->isReady()) {
            $this->logWarning('Customer pull service is not ready, skipping operation');
            return CustomerPullResult::disabled();
        }

        $filters = [
            ['Customer', 'disabled', '=', 0],
        ];

        if ($this->settings->shouldFilterAvailableCustomers()) {
            $filters[] = [
                'Customer',
                $this->settings->availableCustomerFieldName,
                '=',
                1,
            ];
            $this->logInfo('Filtering customers by availability field', [
                'field_name' => $this->settings->availableCustomerFieldName,
            ]);
        } elseif ($this->settings->availableCustomer) {
            $this->logWarning('Customer availability filter enabled, but no field name configured');
        }

        $fields = ['name', 'customer_name', 'mobile_no'];

        try {
            $encodedFields = json_encode($fields, JSON_THROW_ON_ERROR);
            $encodedFilters = json_encode($filters, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->logError('Failed to encode ERPNext query parameters', [
                'fields' => $fields,
                'filters' => $filters,
                'error' => $exception->getMessage(),
            ]);
            throw new ErpNextException('Unable to encode ERPNext query parameters.', 0, $exception);
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $offset = 0;

        $this->logInfo('Starting customer data processing', [
            'page_size' => self::PAGE_SIZE,
            'filters' => $filters,
        ]);

        do {
            $this->logApiRequest('resource/Customer', [
                'fields' => $encodedFields,
                'filters' => $encodedFilters,
                'limit_start' => $offset,
                'limit_page_length' => self::PAGE_SIZE,
            ]);

            $response = $this->client->get('resource/Customer', [
                'fields' => $encodedFields,
                'filters' => $encodedFilters,
                'limit_start' => $offset,
                'limit_page_length' => self::PAGE_SIZE,
            ]);

            $records = $response['data'] ?? [];

            if (! is_array($records) || $records === []) {
                $this->logDebug('No more records found, ending pagination');
                break;
            }

            $this->logDebug('Processing batch of customer records', [
                'batch_size' => count($records),
                'offset' => $offset,
            ]);

            foreach ($records as $record) {
                if (! is_array($record)) {
                    $skipped++;
                    $this->logRecordSkipped('Customer', 'unknown', 'Invalid record format');
                    continue;
                }

                $docname = $this->extractDocname($record);

                if ($docname === null) {
                    $skipped++;
                    $this->logRecordSkipped('Customer', 'unknown', 'Missing docname');
                    continue;
                }

                $name = $this->extractName($record, $docname);
                $phone = $this->extractPhone($record);

                $customer = Customer::query()->firstOrNew([
                    'erpnext_docname' => $docname,
                ]);

                $customer->fill([
                    'name' => $name,
                    'phone' => $phone,
                ]);

                if (! $customer->exists) {
                    $customer->save();
                    $created++;
                    $this->logRecordProcessing('Customer', $docname, 'created');
                    continue;
                }

                if ($customer->isDirty()) {
                    $customer->save();
                    $updated++;
                    $this->logRecordProcessing('Customer', $docname, 'updated', [
                        'changed_fields' => $customer->getDirty(),
                    ]);
                } else {
                    $skipped++;
                    $this->logRecordProcessing('Customer', $docname, 'skipped (no changes)');
                }
            }

            $processed = count($records);
            $offset += $processed;
        } while ($processed === self::PAGE_SIZE);

        $this->logPullComplete('Customer', $created, $updated, $skipped);

        return CustomerPullResult::success($created, $updated, $skipped);
    }

    /**
     * Extract the ERPNext docname from a record.
     */
    private function extractDocname(array $record): ?string
    {
        if (! array_key_exists('name', $record)) {
            return null;
        }

        $docname = trim((string) $record['name']);

        return $docname === '' ? null : $docname;
    }

    /**
     * Extract a normalized customer name from a record.
     */
    private function extractName(array $record, string $fallback): string
    {
        $value = $record['customer_name'] ?? $record['name'] ?? $fallback;

        $name = trim((string) $value);

        return $name === '' ? $fallback : $name;
    }

    /**
     * Extract a normalized phone value from a record.
     */
    private function extractPhone(array $record): string
    {
        $value = $record['mobile_no'] ?? '';

        return trim((string) $value);
    }
}
