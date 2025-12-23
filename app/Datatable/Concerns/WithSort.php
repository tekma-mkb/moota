<?php

namespace App\Datatable\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait WithSort
{
    protected ?string $sortKey = null;

    protected ?string $sortDirection = 'asc';

   protected function applySort(Builder $query): void
{
    if (!$this->sortKey) return;

    $columns = collect($this->columns)
        ->filter->sortable
        ->pluck('key')
        ->all();

    if (!in_array($this->sortKey, $columns, true)) return;

    if (str_contains($this->sortKey, '.')) {
        [$relation, $field] = explode('.', $this->sortKey, 2);

        // ambil relasi
        $relationObj = $query->getModel()->{$relation}();

        // belongsTo only
        if (method_exists($relationObj, 'getForeignKeyName')) {
            $relatedTable = $relationObj->getRelated()->getTable();
            $parentTable  = $query->getModel()->getTable();
            $foreignKey   = $relationObj->getForeignKeyName();
            $ownerKey     = $relationObj->getOwnerKeyName();

            $query
                ->leftJoin(
                    $relatedTable,
                    "$relatedTable.$ownerKey",
                    '=',
                    "$parentTable.$foreignKey"
                )
                ->orderBy(
                    "$relatedTable.$field",
                    $this->sortDirection === 'desc' ? 'desc' : 'asc'
                )
                ->select("$parentTable.*")
                ->with($relation);
        }

        return;
    }

    // Sort by count relation (e.g., items_count, deliveryNoteItems_count)
    if (str_ends_with($this->sortKey, '_count')) {
        $relation = str_replace('_count', '', $this->sortKey);

        // Check if relation exists
        if (method_exists($query->getModel(), $relation)) {
            $countColumn = \Str::snake($relation) . '_count';

            // Don't call withCount again, just order by the count column
            $query->orderBy($countColumn, $this->sortDirection);

            return;
        }
    }

    // kolom biasa
    $query->orderBy(
        $this->sortKey,
        $this->sortDirection === 'desc' ? 'desc' : 'asc'
    );
}

}