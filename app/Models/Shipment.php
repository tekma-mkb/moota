<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

class Shipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'awb',
        'status',
        'shipping_date',
        'total_items',
        'total_weight',
        'total_dimension',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'shipping_date' => 'date',
        'total_dimension' => 'array',
        'total_weight' => 'decimal:3',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        // Generate AWB when creating new shipment
        static::creating(function ($shipment) {
            if (empty($shipment->awb)) {
                $shipment->awb = static::generateUniqueAwb();
            }
        });

        // Update totals when stops or items change
        static::saved(function ($shipment) {
            $shipment->recalculateTotals();
        });
    }

    /**
     * Generate a unique 10-character AWB.
     */
    public static function generateUniqueAwb(): string
    {
        do {
            $awb = strtoupper(Str::random(10));
        } while (static::where('awb', $awb)->exists());

        return $awb;
    }

    /**
     * Get the user who created the shipment.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated the shipment.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the stops for this shipment.
     */
    public function stops(): HasMany
    {
        return $this->hasMany(ShipmentStop::class)->orderBy('sequence');
    }

    /**
     * Get the pickup stops for this shipment.
     */
    public function pickupStops(): HasMany
    {
        return $this->hasMany(ShipmentStop::class)->where('type', 'pickup')->orderBy('sequence');
    }

    /**
     * Get the drop-off stops for this shipment.
     */
    public function dropoffStops(): HasMany
    {
        return $this->hasMany(ShipmentStop::class)->where('type', 'drop-off')->orderBy('sequence');
    }

    /**
     * Get all items through stops.
     */
    public function items(): HasManyThrough
    {
        return $this->hasManyThrough(
            ShipmentStopItem::class,
            ShipmentStop::class,
            'shipment_id', // Foreign key on shipment_stops table
            'shipment_stop_id' // Foreign key on shipment_stop_items table
        );
    }

    /**
     * Get the first stop (usually pickup).
     */
    public function getFirstStopAttribute()
    {
        return $this->stops()->orderBy('sequence')->first();
    }

    /**
     * Get the last stop (usually final drop-off).
     */
    public function getLastStopAttribute()
    {
        return $this->stops()->orderBy('sequence', 'desc')->first();
    }

    /**
     * Check if shipment has pickup stops.
     */
    public function hasPickupStops(): bool
    {
        return $this->pickupStops()->exists();
    }

    /**
     * Check if shipment has drop-off stops.
     */
    public function hasDropoffStops(): bool
    {
        return $this->dropoffStops()->exists();
    }

    /**
     * Get total unique items across all stops.
     */
    public function getUniqueItemsCount(): int
    {
        return $this->items()->distinct('item_id')->count('item_id');
    }

    /**
     * Get total quantity across all pickup items.
     */
    public function getTotalPickupQuantity(): int
    {
        return $this->items()
            ->where('action', 'pickup')
            ->sum('qty');
    }

    /**
     * Get total quantity across all drop-off items.
     */
    public function getTotalDropoffQuantity(): int
    {
        return $this->items()
            ->where('action', 'dropoff')
            ->sum('qty');
    }

    /**
     * Recalculate totals based on items.
     */
    public function recalculateTotals(): void
    {
        $items = $this->items()->with('item')->get();
        
        $totalItems = 0;
        $totalWeight = 0;
        $totalDimensions = [];

        foreach ($items as $stopItem) {
            if ($stopItem->item) {
                $totalItems += $stopItem->qty;
                $totalWeight += ($stopItem->item->weight ?? 0) * $stopItem->qty;
                
                // Accumulate dimensions (simplified approach)
                if ($stopItem->item->dimension) {
                    $dimensions = json_decode($stopItem->item->dimension, true) ?? [];
                    foreach ($dimensions as $key => $value) {
                        if (is_numeric($value)) {
                            $totalDimensions[$key] = ($totalDimensions[$key] ?? 0) + ($value * $stopItem->qty);
                        }
                    }
                }
            }
        }

        $this->update([
            'total_items' => $totalItems,
            'total_weight' => $totalWeight,
            'total_dimension' => !empty($totalDimensions) ? $totalDimensions : null,
        ]);
    }

    /**
     * Get status color for UI.
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'Draft' => 'gray',
            'In Progress' => 'blue',
            'Completed' => 'green',
            'Cancelled' => 'red',
            default => 'gray',
        };
    }

    /**
     * Scope a query to only include shipments with a given status.
     */
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include shipments shipping on a given date.
     */
    public function scopeShippingDate($query, $date)
    {
        return $query->whereDate('shipping_date', $date);
    }

    /**
     * Scope a query to search by AWB or notes.
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('awb', 'like', "%{$search}%")
              ->orWhere('notes', 'like', "%{$search}%");
        });
    }
}
