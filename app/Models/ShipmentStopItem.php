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

    /**
     * Get the stop this item belongs to.
     */
    public function shipmentStop(): BelongsTo
    {
        return $this->belongsTo(ShipmentStop::class);
    }

    /**
     * Get the item.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * Get the shipment through the stop.
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class, 'shipment_id')
            ->via('shipmentStop');
    }

    /**
     * Get the action label for display.
     */
    public function getActionLabelAttribute(): string
    {
        return match($this->action) {
            'pickup' => 'Pickup',
            'dropoff' => 'Drop-off',
            'transfer' => 'Transfer',
            default => ucfirst($this->action),
        };
    }

    /**
     * Get status label for display.
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending' => 'Pending',
            'completed' => 'Completed',
            'canceled' => 'Canceled',
            default => ucfirst($this->status),
        };
    }

    /**
     * Get status color for UI.
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending' => 'yellow',
            'completed' => 'green',
            'canceled' => 'red',
            default => 'gray',
        };
    }

    /**
     * Get action color for UI.
     */
    public function getActionColorAttribute(): string
    {
        return match($this->action) {
            'pickup' => 'blue',
            'dropoff' => 'green',
            'transfer' => 'orange',
            default => 'gray',
        };
    }

    /**
     * Check if this is a pickup item.
     */
    public function isPickup(): bool
    {
        return $this->action === 'pickup';
    }

    /**
     * Check if this is a drop-off item.
     */
    public function isDropoff(): bool
    {
        return $this->action === 'dropoff';
    }

    /**
     * Check if this is a transfer item.
     */
    public function isTransfer(): bool
    {
        return $this->action === 'transfer';
    }

    /**
     * Check if this item is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if this item is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if this item is canceled.
     */
    public function isCanceled(): bool
    {
        return $this->status === 'canceled';
    }

    /**
     * Get total weight for this item (quantity * item weight).
     */
    public function getTotalWeightAttribute(): float
    {
        if (!$this->item) {
            return 0;
        }

        return ($this->item->weight ?? 0) * $this->qty;
    }

    /**
     * Get total volume for this item (quantity * item volume).
     */
    public function getTotalVolumeAttribute(): float
    {
        if (!$this->item || !$this->item->dimension) {
            return 0;
        }

        $dimensions = json_decode($this->item->dimension, true) ?? [];
        
        // Simple volume calculation (assuming length x width x height)
        $length = $dimensions['length'] ?? 0;
        $width = $dimensions['width'] ?? 0;
        $height = $dimensions['height'] ?? 0;
        
        return ($length * $width * $height) * $this->qty;
    }

    /**
     * Scope a query to only include items of a given action.
     */
    public function scopeOfAction($query, $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope a query to only include items with a given status.
     */
    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include items for a specific item.
     */
    public function scopeForItem($query, $itemId)
    {
        return $query->where('item_id', $itemId);
    }

    /**
     * Scope a query to get pending items.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to get completed items.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to get canceled items.
     */
    public function scopeCanceled($query)
    {
        return $query->where('status', 'canceled');
    }
}
