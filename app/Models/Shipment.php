<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    use HasFactory;
    use Searchable;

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

    protected array $searchable = [
        'awb',
        'status',
    ];

    protected $casts = [
        'shipping_date' => 'date',
        'total_weight' => 'decimal:3',
        'total_dimension' => 'array',
    ];

    public function shipmentStops(): HasMany
    {
        return $this->hasMany(ShipmentStop::class)->orderBy('sequence');
    }

    public function origin(): HasMany
    {
        return $this->hasMany(ShipmentStop::class)->where('is_origin', true);
    }

    public function destinations(): HasMany
    {
        return $this->hasMany(ShipmentStop::class)->where('is_origin', false)->orderBy('sequence');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getFormattedStatusAttribute(): array
    {
        return match($this->status) {
            'Draft' => ['text' => 'Draft', 'color' => 'gray'],
            'In Progress' => ['text' => 'In Progress', 'color' => 'blue'],
            'Completed' => ['text' => 'Completed', 'color' => 'green'],
            'Cancelled' => ['text' => 'Cancelled', 'color' => 'red'],
            default => ['text' => $this->status, 'color' => 'gray'],
        };
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($shipment) {
            if (empty($shipment->awb)) {
                $shipment->awb = self::generateUniqueAWB();
            }
        });
    }

    public static function generateUniqueAWB(): string
    {
        do {
            $awb = strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 10));
        } while (self::where('awb', $awb)->exists());

        return $awb;
    }

    public function calculateTotals(): void
    {
        $this->loadMissing('shipmentStops.shipmentStopItems.item');

        $totalItems = 0;
        $totalWeight = 0;
        $totalDimension = [];

        foreach ($this->shipmentStops as $stop) {
            foreach ($stop->shipmentStopItems as $item) {
                $totalItems += $item->qty;
                $totalWeight += ($item->item->weight * $item->qty);

                if ($item->item->dimension) {
                    foreach ($item->item->dimension as $key => $value) {
                        if (!isset($totalDimension[$key])) {
                            $totalDimension[$key] = 0;
                        }
                        $totalDimension[$key] += ($value * $item->qty);
                    }
                }
            }
        }

        $this->update([
            'total_items' => $totalItems,
            'total_weight' => $totalWeight,
            'total_dimension' => !empty($totalDimension) ? $totalDimension : null,
        ]);
    }
}