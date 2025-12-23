<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentStopItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_stop_id',
        'item_id',
        'qty',
        'action',
        'status',
        'item_notes',
    ];

    public function shipmentStop(): BelongsTo
    {
        return $this->belongsTo(ShipmentStop::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function getFormattedStatusAttribute(): array
    {
        return match($this->status) {
            'pending' => ['text' => 'Pending', 'color' => 'gray'],
            'completed' => ['text' => 'Completed', 'color' => 'green'],
            'canceled' => ['text' => 'Canceled', 'color' => 'red'],
            default => ['text' => $this->status, 'color' => 'gray'],
        };
    }

    public function getFormattedActionAttribute(): array
    {
        return match($this->action) {
            'pickup' => ['text' => 'Pickup', 'color' => 'blue'],
            'dropoff' => ['text' => 'Dropoff', 'color' => 'orange'],
            'transfer' => ['text' => 'Transfer', 'color' => 'purple'],
            default => ['text' => $this->action, 'color' => 'gray'],
        };
    }
}