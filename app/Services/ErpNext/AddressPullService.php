<?php

namespace App\Services\ErpNext;

use App\Models\Address;
use App\Models\Customer;
use App\Services\ErpNext\DataTransferObjects\AddressPullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use App\Services\ErpNext\Traits\HasServiceLogging;
use JsonException;

class AddressPullService
{
    use HasServiceLogging;

    /**
     * Number of records requested per API page.
     */
    private const PAGE_SIZE = 200;

    /**
     * Instantiate the address pull service.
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
        return 'erpnext_address';
    }

    /**
     * Fetch address records from ERPNext and upsert them locally.
     * Pulls addresses for all customers one by one.
     */
    public function pull(): AddressPullResult
    {
        $this->logPullStart('Address', [
            'service_ready' => $this->settings->isReady(),
        ]);

        if (! $this->settings->isReady()) {
            $this->logWarning('Address pull service is not ready, skipping operation');
            return AddressPullResult::disabled();
        }

        $totalCreated = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;

        // Get all customers that have erpnext_docname
        $customers = Customer::query()
            ->whereNotNull('erpnext_docname')
            ->where('erpnext_docname', '!=', '')
            ->get();

        if ($customers->isEmpty()) {
            $this->logWarning('No customers with ERPNext docname found for address pulling');
            return $this->cleanupOrphanedAddresses(0, 0, 0);
        }

        $this->logInfo("Starting address pull for customers", [
            'customer_count' => $customers->count(),
        ]);

        foreach ($customers as $customer) {
            $this->logInfo("Pulling addresses for customer", [
                'customer_name' => $customer->name,
                'customer_docname' => $customer->erpnext_docname,
            ]);

            $result = $this->pullCustomerAddresses($customer);

            $totalCreated += $result->created;
            $totalUpdated += $result->updated;
            $totalSkipped += $result->skipped;
        }

        // Cleanup addresses without customers
        return $this->cleanupOrphanedAddresses($totalCreated, $totalUpdated, $totalSkipped);
    }

    /**
     * Fetch address records from ERPNext for a specific customer and upsert them locally.
     */
    public function pullForCustomer(?Customer $customer = null): AddressPullResult
    {
        if (! $this->settings->isReady()) {
            return AddressPullResult::disabled();
        }

        $filters = [
            ['Address', 'disabled', '=', 0],
        ];

        // Use customer-specific API call if customer is provided
        if ($customer) {
            return $this->pullCustomerAddresses($customer);
        }

        $fields = [
            'name',
            'address_title',
            'address_type',
            'address_line1',
            'address_line2',
            'city',
            'county',
            'state',
            'country',
            'pincode',
            'links',
            'is_primary_address',
            'phone',
            'custom_contact_name',
            'email_id',
            'fax',
            'custom_koordinat_gps',
            // 'latitude',
            // 'longitude',
            // 'notes',
        ];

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

        $this->logInfo('Starting address data processing', [
            'page_size' => self::PAGE_SIZE,
        ]);

        do {
            $this->logApiRequest('resource/Address', [
                'fields' => $encodedFields,
                'filters' => $encodedFilters,
                'limit_start' => $offset,
                'limit_page_length' => self::PAGE_SIZE,
            ]);

            $response = $this->client->get('resource/Address', [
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

            $this->logDebug('Processing batch of address records', [
                'batch_size' => count($records),
                'offset' => $offset,
            ]);

            foreach ($records as $record) {
                if (! is_array($record)) {
                    $skipped++;
                    $this->logRecordSkipped('Address', 'unknown', 'Invalid record format');
                    continue;
                }

                $docname = $this->extractDocname($record);

                if ($docname === null) {
                    $skipped++;
                    $this->logRecordSkipped('Address', 'unknown', 'Missing docname');
                    continue;
                }

                $customer = $this->findCustomer($record);

                if ($customer === null) {
                    $this->logRecordSkipped('Address', $docname, 'No matching customer found');
                    $skipped++;
                    continue;
                }

                $addressData = $this->extractAddressData($record, $customer, $docname);

                $address = Address::query()->firstOrNew([
                    'erpnext_docname' => $docname,
                ]);

                $address->fill($addressData);

                if (! $address->exists) {
                    $address->save();
                    $created++;
                    $this->logRecordProcessing('Address', $docname, 'created');
                    continue;
                }

                if ($address->isDirty()) {
                    $address->save();
                    $updated++;
                    $this->logRecordProcessing('Address', $docname, 'updated', [
                        'changed_fields' => $address->getDirty(),
                    ]);
                } else {
                    $skipped++;
                    $this->logRecordProcessing('Address', $docname, 'skipped (no changes)');
                }
            }

            $processed = count($records);
            $offset += $processed;
        } while ($processed === self::PAGE_SIZE);

        return AddressPullResult::success($created, $updated, $skipped);
    }

    /**
     * Pull addresses for a specific customer using Dynamic Link filter format.
     */
    private function pullCustomerAddresses(Customer $customer): AddressPullResult
    {
        $customerDocname = $customer->erpnext_docname;

        if (empty($customerDocname)) {
            $this->logWarning("Customer has no ERPNext docname, skipping address pull", [
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
            ]);
            return AddressPullResult::success(0, 0, 0);
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $offset = 0;

        $this->logInfo("Pulling addresses for specific customer", [
            'customer_docname' => $customerDocname,
            'customer_name' => $customer->name,
        ]);

        do {
            // Build the API call with Dynamic Link filters exactly as specified
            $filters = [
                ['Dynamic Link', 'link_doctype', '=', 'Customer'],
                ['Dynamic Link', 'link_name', '=', $customerDocname]
            ];

            $fields = ['*']; // Get all fields as specified

            $query = [
                'filters' => json_encode($filters),
                'fields' => json_encode($fields),
                'limit_start' => $offset,
                'limit_page_length' => self::PAGE_SIZE,
            ];

            $this->logApiRequest('resource/Address', $query);

            $response = $this->client->get('resource/Address', $query);
            $records = $response['data'] ?? [];

            if (! is_array($records) || $records === []) {
                $this->logDebug('No more records found for customer, ending pagination', [
                    'customer_docname' => $customerDocname,
                ]);
                break;
            }

            $this->logDebug('Processing batch of address records for customer', [
                'customer_docname' => $customerDocname,
                'batch_size' => count($records),
                'offset' => $offset,
            ]);

            foreach ($records as $record) {
                if (! is_array($record)) {
                    $skipped++;
                    $this->logRecordSkipped('Address', 'unknown', 'Invalid record format');
                    continue;
                }

                $docname = $this->extractDocname($record);

                if ($docname === null) {
                    $skipped++;
                    $this->logRecordSkipped('Address', 'unknown', 'Missing docname');
                    continue;
                }

                $addressData = $this->extractAddressData($record, $customer, $docname);

                $address = Address::query()->firstOrNew([
                    'erpnext_docname' => $docname,
                ]);
                $address->fill($addressData);
                if (! $address->exists) {
                    $address->save();
                    $created++;
                    $this->logRecordProcessing('Address', $docname, 'created');
                    continue;
                }
                
                if ($address->isDirty()) {
                    $address->save();
                    $updated++;
                    $this->logRecordProcessing('Address', $docname, 'updated', [
                        'changed_fields' => $address->getDirty(),
                    ]);
                } else {
                    $skipped++;
                    $this->logRecordProcessing('Address', $docname, 'skipped (no changes)');
                }
            }

            $processed = count($records);
            $offset += $processed;
        } while ($processed === self::PAGE_SIZE);

        $this->logPullComplete('Address for Customer ' . $customerDocname, $created, $updated, $skipped);

        return AddressPullResult::success($created, $updated, $skipped);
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
     * Find the customer associated with this address.
     */
    private function findCustomer(array $record): ?Customer
    {
        // First try to find customer through the links child table
        $links = $record['links'] ?? [];

        if (is_array($links)) {
            foreach ($links as $link) {
                if (! is_array($link)) {
                    continue;
                }

                $linkedDocname = $link['link_name'] ?? null;
                $linkedDoctype = $link['link_doctype'] ?? null;

                if ($linkedDocname !== null && $linkedDoctype === 'Customer') {
                    return Customer::query()
                        ->where('erpnext_docname', trim((string) $linkedDocname))
                        ->first();
                }
            }
        }

        // Fallback to legacy customer field if links didn't work
        $customerDocname = $record['customer'] ?? null;

        if ($customerDocname === null) {
            return null;
        }

        return Customer::query()
            ->where('erpnext_docname', trim((string) $customerDocname))
            ->first();
    }

    /**
     * Extract and normalize address data from ERPNext record.
     */
    private function extractAddressData(array $record, Customer $customer, string $fallbackTitle): array
    {
        $addressLine1 = trim((string) ($record['address_line1'] ?? ''));
        $addressLine2 = trim((string) ($record['address_line2'] ?? ''));
        $detail = trim($addressLine1 . ($addressLine2 ? ' ' . $addressLine2 : ''));

        // Get coordinates - don't set default [0,0] as that's misleading
        $coordinates = $this->extractCoordinates($record);

        return [
            'customer_id' => $customer->id,
            'title' => $this->extractTitle($record, $fallbackTitle),
            'type' => trim((string) ($record['address_type'] ?? 'Shipping')),
            'detail' => $detail ?: 'No address details',
            'district' => trim((string) ($record['county'] ?? '')),
            'city' => trim((string) ($record['city'] ?? '')),
            'province' => trim((string) ($record['state'] ?? '')),
            'is_primary' => (bool) ($record['is_primary_address'] ?? false),
            'contact_phone' => trim((string) ($record['phone'] ?? '')),
            'contact_name' => trim((string) ($record['custom_contact_name'] ?? $customer->name)),
            'coordinates' => $coordinates,
            'notes' => trim((string) ($record['notes'] ?? ''))
        ];
    }

    /**
     * Extract coordinates from ERPNext record with proper fallbacks.
     */
    private function extractCoordinates(array $record): ?array
    {
        // First try ERPNext Geolocation datatype
        $geolocation = $record['custom_koordinat_gps'] ?? null;
        if ($geolocation && is_string($geolocation)) {
            $coordinates = $this->parseGeolocation($geolocation);
            if ($coordinates !== null) {
                return $coordinates;
            }
        }

        // Fallback to separate latitude/longitude fields
        if (isset($record['latitude']) && isset($record['longitude'])) {
            $lat = is_numeric($record['latitude']) ? (float) $record['latitude'] : null;
            $lng = is_numeric($record['longitude']) ? (float) $record['longitude'] : null;

            if ($lat !== null && $lng !== null && ($lat !== 0 || $lng !== 0)) {
                return ['lat' => $lat, 'lng' => $lng];
            }
        }

        return ['lat' => 0, 'lng' => 0]; // No valid coordinates found
    }

    /**
     * Extract a normalized address title from a record.
     */
    private function extractTitle(array $record, string $fallback): string
    {
        $value = $record['address_title'] ?? $fallback;

        $title = trim((string) $value);

        return $title === '' ? $fallback : $title;
    }

    /**
     * Parse ERPNext Geolocation datatype.
     * ERPNext stores geolocation as JSON string: {"type":"Point","coordinates":[lng,lat]}
     * or as \"lat, lng\" string format.
     */
    private function parseGeolocation(string $geolocation): ?array
    {
        // Try JSON format first: {"type":"Point","coordinates":[lng,lat]}
        if (str_contains($geolocation, '{') && str_contains($geolocation, '}')) {
            try {
                $data = json_decode($geolocation, true, flags: JSON_THROW_ON_ERROR);

                if (isset($data['type']) && $data['type'] === 'Point' &&
                    isset($data['coordinates']) && is_array($data['coordinates']) &&
                    count($data['coordinates']) >= 2) {

                    $lng = is_numeric($data['coordinates'][0]) ? (float) $data['coordinates'][0] : null;
                    $lat = is_numeric($data['coordinates'][1]) ? (float) $data['coordinates'][1] : null;

                    if ($lat !== null && $lng !== null) {
                        return ['lat' => $lat, 'lng' => $lng];
                    }
                }
            } catch (JsonException) {
                // JSON parsing failed, continue to string format
            }
        }

        // Try comma-separated format: "lat, lng"
        if (str_contains($geolocation, ',')) {
            $parts = explode(',', $geolocation, 2);
            if (count($parts) === 2) {
                $lat = is_numeric(trim($parts[0])) ? (float) trim($parts[0]) : null;
                $lng = is_numeric(trim($parts[1])) ? (float) trim($parts[1]) : null;

                if ($lat !== null && $lng !== null) {
                    return ['lat' => $lat, 'lng' => $lng];
                }
            }
        }

        return null;
    }

    /**
     * Remove addresses that don't have associated customers.
     */
    private function cleanupOrphanedAddresses(int $created, int $updated, int $skipped): AddressPullResult
    {
        // Find addresses without customers
        $orphanedAddresses = Address::query()
            ->whereNull('customer_id')
            ->orWhereNotIn('customer_id', function ($query) {
                $query->select('id')
                    ->from('customers');
            });

        $orphanedCount = $orphanedAddresses->count();

        if ($orphanedCount > 0) {
            $this->logInfo("Removing orphaned addresses without customers", [
                'orphaned_count' => $orphanedCount,
            ]);
            $orphanedAddresses->delete();
        }

        $this->logPullComplete('Address (with cleanup)', $created, $updated, $skipped + $orphanedCount);

        return AddressPullResult::success($created, $updated, $skipped + $orphanedCount);
    }
}
