<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;
    use Searchable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'erpnext_docname',
        'name',
        'item_group',
        'uom',
        'weight',
        'dimension',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'dimension' => 'array',
        'weight' => 'decimal:3',
    ];

    /**
     * @var array<int, string>
     */
    protected array $searchable = [
        'name',
        'item_group',
        'uom',
        'erpnext_docname',
    ];
}