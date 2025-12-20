<?php

namespace App\Services\ErpNext;

use App\Models\Customer;
use App\Models\Address;
use App\Models\DeliveryNote;
use App\Models\Item;
use App\Models\DeliveryNoteItem;
use App\Services\ErpNext\DataTransferObjects\DeliveryNotePullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use App\Services\ErpNext\Traits\HasServiceLogging;
use JsonException;

class DeliveryNotePullService
{
    use HasServiceLogging;

    /**
     * Number of records requested per API page.
     */
    private const PAGE_SIZE = 200;

    /**
     * Instantiate the delivery note pull service.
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
        return 'erpnext_deliverynote';
    }

    /**
     * Fetch delivery note records from ERPNext and upsert them locally.
     */
    public function pull(): DeliveryNotePullResult
    {
        $this->logPullStart('Delivery Note', [
            'service_ready' => $this->settings->isReady(),
        ]);

        if (! $this->settings->isReady()) {
            $this->logWarning('Delivery Note pull service is not ready, skipping operation');
            return DeliveryNotePullResult::disabled();
        }

        $filters = [
            ['Delivery Note', 'docstatus', '=', 1], // Only submitted documents
        ];

        $fields = [
            'name',
            'customer',
            'shipping_address_name',
            'status',
            'posting_date',
            'remarks'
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

        $this->logInfo('Starting delivery note data processing', [
            'page_size' => self::PAGE_SIZE,
            'filters' => $filters,
        ]);

        do {
            $this->logApiRequest('resource/Delivery Note', [
                'fields' => $encodedFields,
                'filters' => $encodedFilters,
                'limit_start' => $offset,
                'limit_page_length' => self::PAGE_SIZE,
            ]);

            $response = $this->client->get('resource/Delivery Note', [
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

            $this->logDebug('Processing batch of delivery note records', [
                'batch_size' => count($records),
                'offset' => $offset,
            ]);

            foreach ($records as $record) {
                if (! is_array($record)) {
                    $skipped++;
                    $this->logRecordSkipped('Delivery Note', 'unknown', 'Invalid record format');
                    continue;
                }

                $docname = $this->extractDocname($record);

                if ($docname === null) {
                    $skipped++;
                    $this->logRecordSkipped('Delivery Note', 'unknown', 'Missing docname');
                    continue;
                }

                $customer = $this->findExistingCustomer($record);
                if (!$customer) {
                    $customerDocname = $record['customer'] ?? 'unknown';
                    $this->logRecordSkipped('Delivery Note', $docname, "Customer with ERPNext docname '{$customerDocname}' not found locally", [
                        'customer_docname' => $customerDocname,
                    ]);
                    $skipped++;
                    continue;
                }

                $shippingAddress = $this->findExistingShippingAddress($record['shipping_address_name'], $customer);
                if (!$shippingAddress) {
                    $this->logRecordSkipped('Delivery Note', $docname, "Shipping address '{$record['shipping_address_name']}' not found for customer", [
                        'customer' => $customer->erpnext_docname,
                        'shipping_address_name' => $record['shipping_address_name'],
                    ]);
                    $skipped++;
                    continue;
                }

                // Step 2: Save basic delivery note (without items and delivery_date)
                $status = $this->extractStatus($record);
                $postingDate = $this->extractPostingDate($record);
                $notes = $this->extractNotes($record);

                $deliveryNote = DeliveryNote::query()->firstOrNew([
                    'erpnext_docname' => $docname,
                ]);

                $deliveryNote->fill([
                    'customer_id' => $customer->id,
                    'shipping_address_id' => $shippingAddress?->id,
                    'status' => $status,
                    'posting_date' => $postingDate,
                    'delivery_date' => null, // Will be set in step 4
                    'notes' => $notes,
                ]);

                if (! $deliveryNote->exists) {
                    $deliveryNote->save();
                    $created++;
                    $this->logRecordProcessing('Delivery Note', $docname, 'created');
                } elseif ($deliveryNote->isDirty()) {
                    $deliveryNote->save();
                    $updated++;
                    $this->logRecordProcessing('Delivery Note', $docname, 'updated', [
                        'changed_fields' => $deliveryNote->getDirty(),
                    ]);
                } else {
                    $skipped++;
                    $this->logRecordProcessing('Delivery Note', $docname, 'skipped (no changes)');
                }

                // Step 3: Get details for items and process them (always process for valid delivery notes)
                $this->processDeliveryNoteDetails($deliveryNote, $docname);
            }

            $processed = count($records);
            $offset += $processed;
        } while ($processed === self::PAGE_SIZE);

        $this->logPullComplete('Delivery Note', $created, $updated, $skipped);

        return DeliveryNotePullResult::success($created, $updated, $skipped);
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
     * Find existing customer based on the record.
     */
    private function findExistingCustomer(array $record): ?Customer
    {
        $customerDocname = $record['customer'] ?? null;
        if (!$customerDocname) {
            return null;
        }

        return Customer::query()->where('erpnext_docname', $customerDocname)->first();
    }

    /**
     * Find existing shipping address based on the record.
     */
    private function findExistingShippingAddress(?string $shippingAddressName, Customer $customer): ?Address
    {
        if (!$shippingAddressName) {
            return null;
        }

        return Address::query()
            ->where('customer_id', $customer->id)
            ->where('erpnext_docname', $shippingAddressName)
            ->first();
    }

    /**
     * Get delivery date from sales order.
     */
    private function getDeliveryDateFromSalesOrder(?string $salesOrderDocname): ?string
    {
        if (!$salesOrderDocname) {
            return null;
        }

        try {
            $this->logApiRequest("resource/Sales Order/{$salesOrderDocname}");
            
            $response = $this->client->get('resource/Sales Order/'.$salesOrderDocname);
            $salesOrder = $response['data'][0] ?? null;
            $deliveryDate = $salesOrder['delivery_date'] ?? null;

            $this->logDebug("Retrieved delivery date from sales order", [
                'sales_order' => $salesOrderDocname,
                'delivery_date' => $deliveryDate,
            ]);

            return $deliveryDate;

        } catch (\Exception $e) {
            $this->logWarning("Failed to fetch sales order '{$salesOrderDocname}' for delivery date", [
                'sales_order' => $salesOrderDocname,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Process delivery note details - fetch items and sales order delivery date.
     */
    private function processDeliveryNoteDetails(DeliveryNote $deliveryNote, string $docname): void
    {
        try {
            // Get detailed delivery note information
            $deliveryNoteDetails = $this->getDeliveryNoteDetails($docname);
            if (!$deliveryNoteDetails) {
                $this->logWarning("Failed to fetch details for delivery note, skipping item and delivery date processing", [
                    'delivery_note' => $docname,
                ]);
                return;
            }

            // Step 3: Process items if they exist
            $items = $deliveryNoteDetails['items'] ?? [];
            if (!empty($items)) {
                $this->syncDeliveryNoteItems($deliveryNote, $items);
            }

            // Step 4: Get delivery date from sales order
            $deliveryDate = $this->getDeliveryDateFromDetails($deliveryNoteDetails, $deliveryNote);
            if ($deliveryDate) {
                $deliveryNote->update(['delivery_date' => $deliveryDate]);
                $this->logDebug("Updated delivery date for delivery note", [
                    'delivery_note' => $docname,
                    'delivery_date' => $deliveryDate,
                ]);
            }

        } catch (\Exception $e) {
            $this->logError("Failed to process delivery note details", [
                'delivery_note' => $docname,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get delivery date from delivery note details and sales order.
     */
    private function getDeliveryDateFromDetails(array $deliveryNoteDetails, DeliveryNote $deliveryNote): ?string
    {
        $salesOrderDocname = $deliveryNoteDetails['against_sales_order'] ?? null;
        
        $this->logDebug("Checking for sales order linked to delivery note", [
            'delivery_note' => $deliveryNote->erpnext_docname,
            'sales_order' => $salesOrderDocname,
        ]);

        if ($salesOrderDocname) {
            $salesOrderDeliveryDate = $this->getDeliveryDateFromSalesOrder($salesOrderDocname);
            if ($salesOrderDeliveryDate) {
                return date('Y-m-d', strtotime($salesOrderDeliveryDate));
            }
        }

        // Fallback to posting date if no sales order delivery date
        $postingDate = $deliveryNoteDetails['posting_date'] ?? null;
        return $postingDate ? date('Y-m-d', strtotime($postingDate)) : null;
    }

    /**
     * Extract posting date from a record.
     */
    private function extractPostingDate(array $record): ?string
    {
        $postingDate = $record['posting_date'] ?? null;
        return $postingDate ? date('Y-m-d', strtotime($postingDate)) : null;
    }

    /**
     * Extract status from a record.
     */
    private function extractStatus(array $record): string
    {
        return $record['status'] ?? 'Draft';
    }

    /**
     * Extract notes from a record.
     */
    private function extractNotes(array $record): string
    {
        return trim((string) ($record['remarks'] ?? ''));
    }

    /**
     * Get detailed Delivery Note information from ERPNext.
     */
    public function getDeliveryNoteDetails(string $docname): ?array
    {
        try {
            $this->logApiRequest("resource/Delivery Note/{$docname}");
            
            $response = $this->client->get("resource/Delivery Note/{$docname}");
            $records = $response['data'] ?? [];
            
            $this->logDebug("Retrieved delivery note details", [
                'docname' => $docname,
                'has_data' => !empty($records),
            ]);
            
            return $records;
        } catch (\Exception $e) {
            $this->logError("Failed to fetch Delivery Note details", [
                'docname' => $docname,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Get detailed items from a specific Delivery Note.
     */
    public function getDeliveryNoteItems(string $docname): array
    {
        try {
            $deliveryNoteDetails = $this->getDeliveryNoteDetails($docname);

            if (!$deliveryNoteDetails || !isset($deliveryNoteDetails['items'])) {
                $this->logWarning("No items found for Delivery Note", [
                    'docname' => $docname,
                ]);
                return [];
            }

            $this->logDebug("Retrieved items for delivery note", [
                'docname' => $docname,
                'item_count' => count($deliveryNoteDetails['items']),
            ]);

            return $deliveryNoteDetails['items'];
        } catch (\Exception $e) {
            $this->logError("Failed to fetch items for Delivery Note", [
                'docname' => $docname,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Sync delivery note items.
     */
    private function syncDeliveryNoteItems(DeliveryNote $deliveryNote, array $items): void
    {
        $deliveryNote->deliveryNoteItems()->delete();

        $validItemsCount = 0;
        $skippedItemsCount = 0;

        foreach ($items as $item) {
            if (!is_array($item)) {
                $skippedItemsCount++;
                continue;
            }

            $itemCode = $item['item_code'] ?? null;
            if (!$itemCode) {
                $skippedItemsCount++;
                continue;
            }

            $localItem = Item::query()->where('erpnext_docname', $itemCode)->first();
            if (!$localItem) {
                $skippedItemsCount++;
                $this->logWarning("Item with ERPNext code not found locally, skipping", [
                    'delivery_note' => $deliveryNote->erpnext_docname,
                    'item_code' => $itemCode,
                ]);
                continue;
            }

            $deliveryNoteItem = new DeliveryNoteItem([
                'item_id' => $localItem->id,
                'quantity' => (int) ($item['qty'] ?? 0),
                'description' => $item['description'] ?? '',
            ]);

            $deliveryNote->deliveryNoteItems()->save($deliveryNoteItem);
            $validItemsCount++;
        }

        // Log warning if items were skipped
        if ($skippedItemsCount > 0) {
            $this->logWarning("Some items were skipped for delivery note because they don't exist locally", [
                'delivery_note' => $deliveryNote->erpnext_docname,
                'skipped_items' => $skippedItemsCount,
                'valid_items' => $validItemsCount,
            ]);
        } else {
            $this->logDebug("Successfully synced all items for delivery note", [
                'delivery_note' => $deliveryNote->erpnext_docname,
                'items_count' => $validItemsCount,
            ]);
        }
    }
}
