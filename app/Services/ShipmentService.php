<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentStop;
use App\Models\ShipmentStopItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ShipmentService
{
    /**
     * Get optimized shipments list with minimal queries.
     */
    public function getShipmentsWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $cacheKey = 'shipments_' . md5(json_encode($filters + ['page' => request()->get('page', 1)]));
        
        return Cache::remember($cacheKey, 300, function () use ($filters, $perPage) {
            $query = Shipment::with([
                'createdBy:id,name',
                'stops' => function ($query) {
                    $query->select('id', 'shipment_id', 'type', 'sequence', 'status')
                          ->withCount(['items as items_count']);
                }
            ]);

            // Apply filters
            if (!empty($filters['search'])) {
                $query->search($filters['search']);
            }

            if (!empty($filters['status'])) {
                $query->status($filters['status']);
            }

            if (!empty($filters['shipping_date'])) {
                $query->shippingDate($filters['shipping_date']);
            }

            return $query->orderBy('created_at', 'desc')
                        ->paginate($perPage)
                        ->withQueryString();
        });
    }

    /**
     * Get shipment with optimized relationships.
     */
    public function getShipmentWithDetails(int $shipmentId): Shipment
    {
        return Shipment::with([
            'createdBy:id,name',
            'updatedBy:id,name',
            'stops.customer:id,name,phone',
            'stops.address:id,customer_id,title,type,address,contact_name,contact_phone',
            'stops.deliveryNote:id,docname,customer_id',
            'stops.items.item:id,name,weight,dimension',
            'stops.items' => function ($query) {
                $query->select('id', 'shipment_stop_id', 'item_id', 'qty', 'action', 'status', 'item_notes');
            }
        ])->findOrFail($shipmentId);
    }

    /**
     * Create shipment with optimized bulk operations.
     */
    public function createShipmentWithStops(array $data): Shipment
    {
        return DB::transaction(function () use ($data) {
            $shipment = Shipment::create([
                'status' => 'Draft',
                'shipping_date' => $data['shipping_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            if (!empty($data['stops'])) {
                $this->createStopsForShipment($shipment, $data['stops']);
            }

            // Clear relevant caches
            $this->clearShipmentCache();
            
            return $shipment;
        });
    }

    /**
     * Update shipment with optimized operations.
     */
    public function updateShipmentWithStops(Shipment $shipment, array $data): Shipment
    {
        return DB::transaction(function () use ($shipment, $data) {
            $shipment->update([
                'shipping_date' => $data['shipping_date'],
                'notes' => $data['notes'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            if (!empty($data['stops'])) {
                $this->updateStopsForShipment($shipment, $data['stops']);
            }

            // Clear relevant caches
            $this->clearShipmentCache();
            
            return $shipment->fresh();
        });
    }

    /**
     * Create stops for shipment in bulk.
     */
    private function createStopsForShipment(Shipment $shipment, array $stopsData): void
    {
        $stopsToCreate = [];
        $itemsToCreate = [];

        foreach ($stopsData as $index => $stopData) {
            $stopsToCreate[] = [
                'shipment_id' => $shipment->id,
                'customer_id' => $stopData['customer_id'],
                'address_id' => $stopData['address_id'],
                'delivery_note_id' => $stopData['delivery_note_id'] ?? null,
                'responsible_name' => $stopData['responsible_name'] ?? null,
                'responsible_phone' => $stopData['responsible_phone'] ?? null,
                'sequence' => $index + 1,
                'type' => $stopData['type'],
                'status' => 'pending',
                'notes' => $stopData['stop_notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Prepare items for bulk insert
            if (!empty($stopData['items'])) {
                foreach ($stopData['items'] as $itemData) {
                    // We'll set the shipment_stop_id after creating stops
                    $itemsToCreate[] = [
                        'item_id' => $itemData['item_id'],
                        'qty' => $itemData['qty'],
                        'weight' => $this->calculateItemWeight($itemData['item_id'], $itemData['qty']),
                        'dimension' => $this->calculateItemDimension($itemData['item_id'], $itemData['qty']),
                        'action' => $itemData['action'] ?? ($stopData['type'] === 'pickup' ? 'pickup' : 'dropoff'),
                        'status' => 'pending',
                        'item_notes' => $itemData['item_notes'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        // Bulk create stops
        $createdStops = $shipment->stops()->insert($stopsToCreate);
        
        // Assign shipment_stop_id to items and bulk create
        if (!empty($itemsToCreate) && !empty($createdStops)) {
            $itemIndex = 0;
            foreach ($createdStops as $stopIndex => $stop) {
                $itemsForThisStop = array_slice($itemsToCreate, $itemIndex, count($stopData['items'] ?? []));
                foreach ($itemsForThisStop as &$item) {
                    $item['shipment_stop_id'] = $stop['id'];
                }
                $itemIndex += count($itemsForThisStop);
            }
            ShipmentStopItem::insert($itemsToCreate);
        }
    }

    /**
     * Update stops for shipment efficiently.
     */
    private function updateStopsForShipment(Shipment $shipment, array $stopsData): void
    {
        $existingStopIds = $shipment->stops()->pluck('id')->toArray();
        $updatedStopIds = [];
        $stopsToUpdate = [];
        $stopsToCreate = [];
        $itemsToUpsert = [];

        foreach ($stopsData as $index => $stopData) {
            $stopData['sequence'] = $index + 1;
            $stopData['updated_at'] = now();

            if (!empty($stopData['id']) && in_array($stopData['id'], $existingStopIds)) {
                // Update existing stop
                $stopsToUpdate[] = $stopData;
                $updatedStopIds[] = $stopData['id'];

                // Prepare items for upsert
                if (!empty($stopData['items'])) {
                    foreach ($stopData['items'] as $itemData) {
                        $itemsToUpsert[] = [
                            'id' => $itemData['id'] ?? null,
                            'shipment_stop_id' => $stopData['id'],
                            'item_id' => $itemData['item_id'],
                            'qty' => $itemData['qty'],
                            'weight' => $this->calculateItemWeight($itemData['item_id'], $itemData['qty']),
                            'dimension' => $this->calculateItemDimension($itemData['item_id'], $itemData['qty']),
                            'action' => $itemData['action'] ?? ($stopData['type'] === 'pickup' ? 'pickup' : 'dropoff'),
                            'status' => 'pending',
                            'item_notes' => $itemData['item_notes'] ?? null,
                            'updated_at' => now(),
                        ];
                    }
                }
            } else {
                // Create new stop
                $stopsToCreate[] = [
                    'shipment_id' => $shipment->id,
                    'customer_id' => $stopData['customer_id'],
                    'address_id' => $stopData['address_id'],
                    'delivery_note_id' => $stopData['delivery_note_id'] ?? null,
                    'responsible_name' => $stopData['responsible_name'] ?? null,
                    'responsible_phone' => $stopData['responsible_phone'] ?? null,
                    'sequence' => $index + 1,
                    'type' => $stopData['type'],
                    'status' => 'pending',
                    'notes' => $stopData['stop_notes'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        // Perform bulk operations
        if (!empty($stopsToUpdate)) {
            $this->bulkUpdateStops($stopsToUpdate);
        }

        if (!empty($stopsToCreate)) {
            $shipment->stops()->insert($stopsToCreate);
        }

        if (!empty($itemsToUpsert)) {
            $this->bulkUpsertItems($itemsToUpsert);
        }

        // Delete removed stops
        $stopsToDelete = array_diff($existingStopIds, $updatedStopIds);
        if (!empty($stopsToDelete)) {
            $shipment->stops()->whereIn('id', $stopsToDelete)->delete();
        }
    }

    /**
     * Bulk update stops.
     */
    private function bulkUpdateStops(array $stopsToUpdate): void
    {
        foreach ($stopsToUpdate as $stopData) {
            ShipmentStop::where('id', $stopData['id'])->update([
                'customer_id' => $stopData['customer_id'],
                'address_id' => $stopData['address_id'],
                'delivery_note_id' => $stopData['delivery_note_id'] ?? null,
                'responsible_name' => $stopData['responsible_name'] ?? null,
                'responsible_phone' => $stopData['responsible_phone'] ?? null,
                'sequence' => $stopData['sequence'],
                'type' => $stopData['type'],
                'notes' => $stopData['stop_notes'] ?? null,
                'updated_at' => $stopData['updated_at'],
            ]);
        }
    }

    /**
     * Bulk upsert items.
     */
    private function bulkUpsertItems(array $itemsToUpsert): void
    {
        foreach ($itemsToUpsert as $itemData) {
            if (!empty($itemData['id'])) {
                ShipmentStopItem::where('id', $itemData['id'])->update([
                    'item_id' => $itemData['item_id'],
                    'qty' => $itemData['qty'],
                    'weight' => $itemData['weight'],
                    'dimension' => $itemData['dimension'],
                    'action' => $itemData['action'],
                    'status' => $itemData['status'],
                    'item_notes' => $itemData['item_notes'],
                    'updated_at' => $itemData['updated_at'],
                ]);
            } else {
                ShipmentStopItem::create([
                    'shipment_stop_id' => $itemData['shipment_stop_id'],
                    'item_id' => $itemData['item_id'],
                    'qty' => $itemData['qty'],
                    'weight' => $itemData['weight'],
                    'dimension' => $itemData['dimension'],
                    'action' => $itemData['action'],
                    'status' => $itemData['status'],
                    'item_notes' => $itemData['item_notes'],
                ]);
            }
        }
    }

    /**
     * Calculate item weight.
     */
    private function calculateItemWeight(int $itemId, int $qty): float
    {
        $item = Cache::remember("item_weight_{$itemId}", 3600, function () use ($itemId) {
            return \App\Models\Item::find($itemId)?->weight ?? 0;
        });
        
        return $item * $qty;
    }

    /**
     * Calculate item dimension.
     */
    private function calculateItemDimension(int $itemId, int $qty): array
    {
        $item = Cache::remember("item_dimension_{$itemId}", 3600, function () use ($itemId) {
            return \App\Models\Item::find($itemId)?->dimension ?? [];
        });
        
        if (is_array($item)) {
            return array_map(fn($dim) => $dim * $qty, $item);
        }
        
        return [];
    }

    /**
     * Get shipment statistics for dashboard.
     */
    public function getShipmentStatistics(): array
    {
        return Cache::remember('shipment_statistics', 600, function () {
            return [
                'total_shipments' => Shipment::count(),
                'draft_shipments' => Shipment::where('status', 'Draft')->count(),
                'in_progress_shipments' => Shipment::where('status', 'In Progress')->count(),
                'completed_shipments' => Shipment::where('status', 'Completed')->count(),
                'cancelled_shipments' => Shipment::where('status', 'Cancelled')->count(),
                'total_items_shipped' => ShipmentStopItem::where('status', 'completed')->sum('qty'),
                'total_weight_shipped' => ShipmentStopItem::where('status', 'completed')->sum('weight'),
            ];
        });
    }

    /**
     * Clear shipment-related caches.
     */
    public function clearShipmentCache(): void
    {
        Cache::forget('shipment_statistics');
        Cache::tags(['shipments'])->flush();
    }

    /**
     * Get available status options with colors.
     */
    public static function getStatusOptions(): array
    {
        return [
            'Draft' => 'Draft',
            'In Progress' => 'In Progress',
            'Completed' => 'Completed',
            'Cancelled' => 'Cancelled',
        ];
    }

    /**
     * Get status color.
     */
    public static function getStatusColor(string $status): string
    {
        return match($status) {
            'Draft' => 'gray',
            'In Progress' => 'blue',
            'Completed' => 'green',
            'Cancelled' => 'red',
            default => 'gray',
        };
    }

    /**
     * Get stop status options.
     */
    public static function getStopStatusOptions(): array
    {
        return [
            'pending' => 'Pending',
            'picked up' => 'Picked Up',
            'delivered' => 'Delivered',
            'canceled' => 'Canceled',
        ];
    }

    /**
     * Get stop status color.
     */
    public static function getStopStatusColor(string $status): string
    {
        return match($status) {
            'pending' => 'yellow',
            'picked up' => 'blue',
            'delivered' => 'green',
            'canceled' => 'red',
            default => 'gray',
        };
    }
}
