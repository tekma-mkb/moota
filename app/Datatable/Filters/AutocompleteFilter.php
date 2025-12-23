<?php

namespace App\Datatable\Filters;

use Illuminate\Database\Eloquent\Builder;
use App\Datatable\Filter;

class AutocompleteFilter extends Filter
{
    public function __construct(
        public string $column,
        public string $route,
        public string $labelField = 'name',
        public string $valueField = 'id',
        public ?string $placeholder = null
    ) {}

    public function apply(Builder $query, mixed $value): void
    {
        if ($value === null || $value === '') return;

        // Handle both direct value and relationship columns
        if (str_contains($this->column, '.')) {
            $parts = explode('.', $this->column);
            $relation = $parts[0];
            $field = $parts[1];

            $query->whereHas($relation, function (Builder $relationQuery) use ($field, $value) {
                $relationQuery->where($field, $value);
            });
        } else {
            $query->where($this->column, $value);
        }
    }

    public function meta(): array
    {
        return [
            'type' => 'autocomplete',
            'column' => $this->column,
            'route' => $this->route,
            'labelField' => $this->labelField,
            'valueField' => $this->valueField,
            'placeholder' => $this->placeholder ?: "Search {$this->column}...",
        ];
    }
}
