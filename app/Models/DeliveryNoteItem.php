<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryNoteItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'delivery_note_id',
        'item_id',
        'erpnext_docname',
        'quantity',
        'description',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'integer',
    ];

    /**
     * Get the delivery note that owns the item.
     */
    public function deliveryNote(): BelongsTo
    {
        return $this->belongsTo(DeliveryNote::class);
    }

    /**
     * Get the item that owns the delivery note item.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($deliveryNoteItem) {
            // Auto-set erpnext_docname from item if not provided
            if (empty($deliveryNoteItem->erpnext_docname) && $deliveryNoteItem->item) {
                $deliveryNoteItem->erpnext_docname = $deliveryNoteItem->item->erpnext_docname;
            }
        });
    }
}