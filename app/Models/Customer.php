<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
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
        'phone',
    ];

    /**
     * @var array<int, string>
     */
    protected array $searchable = [
        'name',
        'phone',
        'erpnext_docname',
    ];

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }
}
