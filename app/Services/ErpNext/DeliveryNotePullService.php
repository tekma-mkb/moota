<?php

namespace App\Services\ErpNext;

use App\Models\Customer;
use App\Models\Address;
use App\Models\DeliveryNote;
use App\Models\Item;
use App\Models\DeliveryNoteItem;
use App\Services\ErpNext\DataTransferObjects\DeliveryNotePullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use Illuminate\Support\Facades\Log;
use JsonException;

class DeliveryNotePullService
{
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
     * Fetch delivery note records from ERPNext and upsert them locally.
     */
    public function pull(): DeliveryNotePullResult
    {
        if (! $this->settings->isReady()) {
            return DeliveryNotePullResult::disabled();
        }

        $filters = [
            ['Delivery Note', 'docstatus', '=', 1], // Only submitted documents
        ];

        $fields = [
            'name',
            'customer',
            'customer_name',
            'shipping_address_name',
            'status',
            'posting_date',
            'remarks',
            'items'
        ];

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
            $response = $this->client->get('resource/Delivery Note', [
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

                $customer = $this->findExistingCustomer($record);
                if (!$customer) {
                    $customerDocname = $record['customer'] ?? 'unknown';
                    Log::warning("Customer with ERPNext docname '{$customerDocname}' not found locally. Skipping delivery note.", [
                        'delivery_note' => $docname,
                        'customer_docname' => $customerDocname,
                    ]);
                    $skipped++;
                    continue;
                }

                $shippingAddress = $this->findExistingShippingAddress($record['shipping_address_name'] ?? null, $customer);
                if ($record['shipping_address_name'] && !$shippingAddress) {
                    Log::warning("Shipping address '{$record['shipping_address_name']}' not found for customer. Delivery note will be created without shipping address.", [
                        'delivery_note' => $docname,
                        'customer' => $customer->erpnext_docname,
                        'shipping_address_name' => $record['shipping_address_name'],
                    ]);
                }

                $deliveryDate = $this->extractDeliveryDate($record);
                $status = $this->extractStatus($record);
                $notes = $this->extractNotes($record);

                $deliveryNote = DeliveryNote::query()->firstOrNew([
                    'erpnext_docname' => $docname,
                ]);

                $deliveryNote->fill([
                    'customer_id' => $customer->id,
                    'shipping_address_id' => $shippingAddress?->id,
                    'status' => $status,
                    'delivery_date' => $deliveryDate,
                    'notes' => $notes,
                ]);

                if (! $deliveryNote->exists) {
                    $deliveryNote->save();
                    $this->syncDeliveryNoteItems($deliveryNote, $record['items'] ?? []);
                    $created++;
                    continue;
                }

                if ($deliveryNote->isDirty()) {
                    $deliveryNote->save();
                    $this->syncDeliveryNoteItems($deliveryNote, $record['items'] ?? []);
                    $updated++;
                } else {
                    $skipped++;
                }
            }

            $processed = count($records);
            $offset += $processed;
        } while ($processed === self::PAGE_SIZE);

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
     * Extract delivery date from a record.
     */
    private function extractDeliveryDate(array $record): ?string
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

            $localItem = Item::query()->where('erpnext_code', $itemCode)->first();
            if (!$localItem) {
                $skippedItemsCount++;
                Log::warning("Item with ERPNext code '{$itemCode}' not found locally. Skipping.", [
                    'delivery_note' => $deliveryNote->erpnext_docname,
                    'item_code' => $itemCode,
                ]);
                continue;
            }

            $deliveryNoteItem = new DeliveryNoteItem([
                'item_id' => $localItem->id,
                'quantity' => (float) ($item['qty'] ?? 0),
                'rate' => (float) ($item['rate'] ?? 0),
                'amount' => (float) ($item['amount'] ?? 0),
                'description' => $item['description'] ?? '',
            ]);

            $deliveryNote->deliveryNoteItems()->save($deliveryNoteItem);
            $validItemsCount++;
        }

        // Log warning if items were skipped
        if ($skippedItemsCount > 0) {
            Log::warning("Some items were skipped for delivery note '{$deliveryNote->erpnext_docname}' because they don't exist locally.", [
                'delivery_note' => $deliveryNote->erpnext_docname,
                'skipped_items' => $skippedItemsCount,
                'valid_items' => $validItemsCount,
            ]);
        }
    }
}