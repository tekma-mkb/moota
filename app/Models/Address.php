<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    use HasFactory;
    use Searchable;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'customer_id',
        'erpnext_docname',
        'is_primary',
        'contact_name',
        'contact_phone',
        'title',
        'type',
        'detail',
        'district',
        'city',
        'province',
        'notes',
        'coordinates',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'is_primary' => 'boolean',
        'coordinates' => 'array',
    ];

    /**
     * @var array<int, string>
     */
    protected array $searchable = [
        'title',
        'type',
        'district',
        'city',
        'province',
        'contact_name',
        'contact_phone',
        'erpnext_docname',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
