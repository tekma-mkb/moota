<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryNote extends Model
{
    use HasFactory;
    use Searchable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'customer_id',
        'shipping_address_id',
        'erpnext_docname',
        'status',
        'posting_date',
        'delivery_date',
        'notes',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'posting_date' => 'date',
        'delivery_date' => 'date',
    ];

    /**
     * @var array<int, string>
     */
    protected array $searchable = [
        'erpnext_docname',
        'status',
        'posting_date',
        'delivery_date',
        'notes',
    ];

    /**
     * Get the customer that owns the delivery note.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the shipping address that owns the delivery note.
     */
    public function shippingAddress(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'shipping_address_id');
    }

    /**
     * Get the items for the delivery note.
     */
    public function deliveryNoteItems(): HasMany
    {
        return $this->hasMany(DeliveryNoteItem::class);
    }

    /**
     * Get the formatted status with badge color.
     */
    public function getFormattedStatusAttribute(): array
    {
        return match($this->status) {
            'Draft' => ['text' => 'Draft', 'color' => 'gray'],
            'To Bill' => ['text' => 'To Bill', 'color' => 'yellow'],
            'Completed' => ['text' => 'Completed', 'color' => 'green'],
            'Return Issued' => ['text' => 'Return Issued', 'color' => 'orange'],
            'Cancelled' => ['text' => 'Cancelled', 'color' => 'red'],
            'Closed' => ['text' => 'Closed', 'color' => 'blue'],
            default => ['text' => $this->status, 'color' => 'gray'],
        };
    }

  }