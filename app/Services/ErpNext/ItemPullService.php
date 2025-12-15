<?php

namespace App\Services\ErpNext;

use App\Models\Item;
use App\Services\ErpNext\DataTransferObjects\ItemPullResult;
use App\Services\ErpNext\Exceptions\ErpNextException;
use Illuminate\Support\Facades\Log;
use JsonException;

class ItemPullService
{
    /**
     * Number of records requested per API page.
     */
    private const PAGE_SIZE = 200;

    /**
     * Instantiate the item pull service.
     */
    public function __construct(
        private readonly ErpNextClient $client,
        private readonly ErpNextSettings $settings,
    ) {
    }

    /**
     * Fetch item records from ERPNext and upsert them locally.
     */
    public function pull(): ItemPullResult
    {
        if (! $this->settings->isReady()) {
            return ItemPullResult::disabled();
        }

        $filters = [
            ['Item', 'disabled', '=', 0],
        ];

        // Filter by item groups if specified in settings
        if (!empty($this->settings->allowedItemGroup)) {
            $itemGroups = array_map('trim', $this->settings->allowedItemGroup);
            $itemGroups = array_filter($itemGroups, fn($group) => !empty($group));

            if (!empty($itemGroups)) {
                if (count($itemGroups) === 1) {
                    // Single item group - use simple equality
                    $filters[] = [
                        'Item',
                        'item_group',
                        '=',
                        $itemGroups[0],
                    ];
                } else {
                    // Multiple item groups - use IN clause
                    $filters[] = [
                        'Item',
                        'item_group',
                        'in',
                        $itemGroups,
                    ];
                }
            }
        }

        $fields = [
            'name',
            'item_name',
            'item_group',
            'stock_uom',
            // 'weight_per_unit',
            // 'length',
            // 'width',
            // 'height',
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
            $response = $this->client->get('resource/Item', [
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
                $itemGroup = $this->extractItemGroup($record);
                $uom = $this->extractUom($record);
                $weight = $this->extractWeight($record);
                $dimension = $this->extractDimension($record);

                $item = Item::query()->firstOrNew([
                    'erpnext_docname' => $docname,
                ]);

                $item->fill([
                    'name' => $name,
                    'item_group' => $itemGroup,
                    'uom' => $uom,
                    'weight' => $weight,
                    'dimension' => $dimension,
                ]);

                if (! $item->exists) {
                    $item->save();
                    $created++;
                    continue;
                }

                if ($item->isDirty()) {
                    $item->save();
                    $updated++;
                } else {
                    $skipped++;
                }
            }

            $processed = count($records);
            $offset += $processed;
        } while ($processed === self::PAGE_SIZE);

        return ItemPullResult::success($created, $updated, $skipped);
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
     * Extract a normalized item name from a record.
     */
    private function extractName(array $record, string $fallback): string
    {
        $value = $record['item_name'] ?? $record['name'] ?? $fallback;

        $name = trim((string) $value);

        return $name === '' ? $fallback : $name;
    }


    /**
     * Extract item group from a record.
     */
    private function extractItemGroup(array $record): string
    {
        $value = $record['item_group'] ?? '';

        return trim((string) $value);
    }

    /**
     * Extract UOM from a record.
     */
    private function extractUom(array $record): string
    {
        $value = $record['stock_uom'] ?? '';

        return trim((string) $value);
    }


    /**
     * Extract weight from a record.
     */
    private function extractWeight(array $record): ?float
    {
        if (! array_key_exists('weight_per_unit', $record)) {
            return null;
        }

        $weight = $record['weight_per_unit'];

        if ($weight === null || $weight === '') {
            return null;
        }

        return is_numeric($weight) ? (float) $weight : null;
    }

    /**
     * Extract dimension from a record.
     */
    private function extractDimension(array $record): ?array
    {
        $length = $record['length'] ?? null;
        $width = $record['width'] ?? null;
        $height = $record['height'] ?? null;

        if ($length === null && $width === null && $height === null) {
            return null;
        }

        return [
            'length' => is_numeric($length) ? (float) $length : null,
            'width' => is_numeric($width) ? (float) $width : null,
            'height' => is_numeric($height) ? (float) $height : null,
        ];
    }
}