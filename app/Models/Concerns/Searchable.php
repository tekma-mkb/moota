<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait Searchable
{
    /**
     * Apply a simple "LIKE" based search across the configured columns.
     */
    public function scopeSearch(Builder $query, ?string $search, ?array $columns = null): Builder
    {
        $term = trim((string) $search);

        if ($term === '') {
            return $query;
        }

        $columns ??= $this->getSearchableColumns();

        if (empty($columns)) {
            return $query;
        }

        $query->where(function (Builder $innerQuery) use ($columns, $term) {
            foreach (array_values($columns) as $index => $column) {
                if ($index === 0) {
                    $innerQuery->where($column, 'like', "%{$term}%");
                    continue;
                }

                $innerQuery->orWhere($column, 'like', "%{$term}%");
            }
        });

        return $query;
    }

    /**
     * Retrieve the list of searchable columns defined on the model.
     *
     * @return array<int, string>
     */
    public function getSearchableColumns(): array
    {
        if (property_exists($this, 'searchable') && is_array($this->searchable)) {
            return $this->searchable;
        }

        return [];
    }
}
