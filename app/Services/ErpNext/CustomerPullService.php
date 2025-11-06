<?php

namespace App\Services\ErpNext;

use App\Models\Customer;
use App\Services\ErpNext\DataTransferObjects\CustomerPullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use Illuminate\Support\Facades\Log;
use JsonException;

class CustomerPullService
{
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
     * Fetch customer records from ERPNext and upsert them locally.
     */
    public function pull(): CustomerPullResult
    {
        if (! $this->settings->isReady()) {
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
        } elseif ($this->settings->availableCustomer) {
            Log::warning('ERPNext customer availability filter enabled, but no field name configured.');
        }

        $fields = ['name', 'customer_name', 'mobile_no'];

        try {
            $encodedFields = json_encode($fields, JSON_THROW_ON_ERROR);
            $encodedFilters = json_encode($filters, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ErpNextException('Unable to encode ERPNext query parameters.', 0, $exception);
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $offset = 0;

        do {
            $response = $this->client->get('resource/Customer', [
                'fields' => $encodedFields,
                'filters' => $encodedFilters,
                'limit_start' => $offset,
                'limit_page_length' => self::PAGE_SIZE,
            ]);

            $records = $response['data'] ?? [];

            if (! is_array($records) || $records === []) {
                break;
            }

            foreach ($records as $record) {
                if (! is_array($record)) {
                    $skipped++;

                    continue;
                }

                $docname = $this->extractDocname($record);

                if ($docname === null) {
                    $skipped++;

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

                    continue;
                }

                if ($customer->isDirty(['name', 'phone'])) {
                    $customer->save();
                    $updated++;
                } else {
                    $skipped++;
                }
            }

            $processed = count($records);
            $offset += $processed;
        } while ($processed === self::PAGE_SIZE);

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

