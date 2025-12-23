<?php

namespace App\Datatable\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait WithSearch
{
    protected ?string $search = null;

    protected function applySearch(Builder $query): void
    {
        if (!$this->search)
            return;

        $columns = collect($this->columns)->filter->searchable->pluck('key');
        if ($columns->isEmpty())
            return;

        $query->where(function (Builder $q) use ($columns) {
            foreach ($columns as $column) {
                if (str_contains($column, '.')) {
                    $parts = explode('.', $column);
                    $relation = $parts[0];
                    $field = $parts[1];

                    $q->orWhereHas($relation, function (Builder $relationQuery) use ($field) {
                        $relationQuery->where($field, 'like', '%' . $this->search . '%');
                    });
                } else {
                    $q->orWhere($this->qualifyColumn($q, $column), 'like', '%' . $this->search . '%');
                }
            }
        });
    }
    protected function qualifyColumn(Builder $query, string $column): string
    {
        if (str_contains($column, '.')) {
            return $column;
        }

        return $query->getModel()->getTable() . '.' . $column;
    }

}