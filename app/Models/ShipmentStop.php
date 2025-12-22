<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ShipmentStop extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'customer_id',
        'address_id',
        'delivery_note_id',
        'contact_person',
        'contact_phone',
        'sequence',
        'type',
        'status',
        'actual_arrival_time',
        'stop_notes',
    ];

    protected $casts = [
        'actual_arrival_time' => 'datetime',
    ];

    /**
     * Get the shipment this stop belongs to.
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * Get the customer for this stop.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the address for this stop.
     */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /**
     * Get the delivery note associated with this stop.
     */
    public function deliveryNote(): BelongsTo
    {
        return $this->belongsTo(DeliveryNote::class);
    }

    /**
     * Get the items for this stop.
     */
    public function items(): HasMany
    {
        return $this->hasMany(ShipmentStopItem::class);
    }

    /**
     * Get the pickup items for this stop.
     */
    public function pickupItems(): HasMany
    {
        return $this->hasMany(ShipmentStopItem::class)->where('action', 'pickup');
    }

    /**
     * Get the drop-off items for this stop.
     */
    public function dropoffItems(): HasMany
    {
        return $this->hasMany(ShipmentStopItem::class)->where('action', 'dropoff');
    }

    /**
     * Get the transfer items for this stop.
     */
    public function transferItems(): HasMany
    {
        return $this->hasMany(ShipmentStopItem::class)->where('action', 'transfer');
    }

    /**
     * Get the responsible person (from address contact or customer).
     */
    public function getResponsibleNameAttribute(): string
    {
        // Use override if provided
        if (!empty($this->contact_person)) {
            return $this->contact_person;
        }

        // Use address contact person if available
        if ($this->address && !empty($this->address->contact_name)) {
            return $this->address->contact_name;
        }

        // Fallback to customer name
        return $this->customer?->name ?? 'Unknown';
    }

    /**
     * Get the responsible phone (from address contact or customer).
     */
    public function getResponsiblePhoneAttribute(): string
    {
        // Use override if provided
        if (!empty($this->contact_phone)) {
            return $this->contact_phone;
        }

        // Use address contact phone if available
        if ($this->address && !empty($this->address->contact_phone)) {
            return $this->address->contact_phone;
        }

        // Fallback to customer phone
        return $this->customer?->phone ?? 'Unknown';
    }

    /**
     * Get the full address as string.
     */
    public function getFullAddressAttribute(): string
    {
        if (!$this->address) {
            return 'No address';
        }

        $parts = array_filter([
            $this->address->address_line_1,
            $this->address->address_line_2,
            $this->address->city,
            $this->address->province,
            $this->address->postal_code,
        ]);

        return implode(', ', $parts);
    }

    /**
     * Get stop type label for display.
     */
    public function getTypeLabelAttribute(): string
    {
        return match($this->type) {
            'pickup' => 'Pickup',
            'drop-off' => 'Drop-off',
            default => ucfirst($this->type),
        };
    }

    /**
     * Get status label for display.
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending' => 'Pending',
            'picked up' => 'Picked Up',
            'delivered' => 'Delivered',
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
            'picked up' => 'blue',
            'delivered' => 'green',
            'canceled' => 'red',
            default => 'gray',
        };
    }

    /**
     * Get type color for UI.
     */
    public function getTypeColorAttribute(): string
    {
        return match($this->type) {
            'pickup' => 'blue',
            'drop-off' => 'green',
            default => 'gray',
        };
    }

    /**
     * Check if this is a pickup stop.
     */
    public function isPickup(): bool
    {
        return $this->type === 'pickup';
    }

    /**
     * Check if this is a drop-off stop.
     */
    public function isDropoff(): bool
    {
        return $this->type === 'drop-off';
    }

    /**
     * Check if this stop is completed.
     */
    public function isCompleted(): bool
    {
        return in_array($this->status, ['picked up', 'delivered']);
    }

    /**
     * Check if this stop is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if this stop is canceled.
     */
    public function isCanceled(): bool
    {
        return $this->status === 'canceled';
    }

    /**
     * Get total quantity of items at this stop.
     */
    public function getTotalQuantity(): int
    {
        return $this->items()->sum('qty');
    }

    /**
     * Get total quantity of pickup items at this stop.
     */
    public function getPickupQuantity(): int
    {
        return $this->pickupItems()->sum('qty');
    }

    /**
     * Get total quantity of drop-off items at this stop.
     */
    public function getDropoffQuantity(): int
    {
        return $this->dropoffItems()->sum('qty');
    }

    /**
     * Get total quantity of transfer items at this stop.
     */
    public function getTransferQuantity(): int
    {
        return $this->transferItems()->sum('qty');
    }

    /**
     * Auto-populate items from delivery note if available.
     */
    public function autoPopulateFromDeliveryNote(): void
    {
        if (!$this->deliveryNote) {
            return;
        }

        // Remove existing items
        $this->items()->delete();

        // Add items from delivery note
        foreach ($this->deliveryNote->items as $deliveryNoteItem) {
            $this->items()->create([
                'item_id' => $deliveryNoteItem->item_id,
                'qty' => $deliveryNoteItem->qty,
                'action' => $this->type === 'pickup' ? 'pickup' : 'dropoff',
                'status' => 'pending',
            ]);
        }
    }

    /**
     * Scope a query to only include stops of a given type.
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to only include stops with a given status.
     */
    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to order by sequence.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sequence');
    }
}
