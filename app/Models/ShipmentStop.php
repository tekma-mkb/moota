<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function deliveryNote(): BelongsTo
    {
        return $this->belongsTo(DeliveryNote::class);
    }

    public function shipmentStopItems(): HasMany
    {
        return $this->hasMany(ShipmentStopItem::class);
    }

    public function getResponsiblePersonAttribute(): string
    {
        if ($this->contact_person) {
            return $this->contact_person;
        }

        return $this->customer->name ?? 'Unknown';
    }

    public function getResponsiblePhoneAttribute(): ?string
    {
        if ($this->contact_phone) {
            return $this->contact_phone;
        }

        return $this->customer->phone ?? null;
    }

    public function getFormattedStatusAttribute(): array
    {
        return match($this->status) {
            'pending' => ['text' => 'Pending', 'color' => 'gray'],
            'picked up' => ['text' => 'Picked Up', 'color' => 'blue'],
            'delivered' => ['text' => 'Delivered', 'color' => 'green'],
            'canceled' => ['text' => 'Canceled', 'color' => 'red'],
            default => ['text' => $this->status, 'color' => 'gray'],
        };
    }

    public function getFormattedTypeAttribute(): array
    {
        return match($this->type) {
            'pickup' => ['text' => 'Pickup', 'color' => 'blue'],
            'drop-off' => ['text' => 'Drop-off', 'color' => 'orange'],
            default => ['text' => $this->type, 'color' => 'gray'],
        };
    }
}