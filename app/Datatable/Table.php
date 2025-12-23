<?php

namespace App\Datatable;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use App\Datatable\Concerns\WithFilter;
use App\Datatable\Concerns\WithPagination;
use App\Datatable\Concerns\WithSearch;
use App\Datatable\Concerns\WithSort;

abstract class Table
{
    use WithSort,WithFilter, WithSearch, WithPagination;

    /** @var Column[] */
    protected array $columns = [];

    /** @return Builder */
    abstract public function query(): Builder;

    /** @return Column[] */
    abstract public function columns(): array;

    protected function filters(): array
    {
        return [];
    }

    public function mountFromRequest(): void
    {
        $request = request();

        $this->columns = $this->columns();
        $this->filters = $this->filters();

        $this->search = $request->input('search', $this->search) ?: null;
        $this->sortKey = $request->input('sortBy', $this->sortKey) ?: null;
        $this->sortDirection = $request->input('sortDirection', $this->sortDirection) === 'desc' ? 'desc' : 'asc';
        
        $defaultPerPage = config('voltia-datatable.default_per_page', 15);
        $maxPerPage = config('voltia-datatable.max_per_page', 100);
        $this->perPage = (int) min(max((int) $request->integer('perPage', $defaultPerPage), 1), $maxPerPage);
    }

    public function make()
    {
        $this->mountFromRequest();

        $query = $this->query();

        // Build relations to eager load
        $relations = $this->getRelationsToEagerLoad();
        if (!empty($relations)) {
            $query->with($relations);
        }

        // Auto-add withCount for columns ending with _count
        $countRelations = $this->getCountRelations();
        if (!empty($countRelations)) {
            $query->withCount($countRelations);
        }

        $this->applyFilters($query);
        $this->applySearch($query);
        $this->applySort($query);

        // Only select necessary columns for better performance
        $this->applySelect($query);

        $paginator = $this->paginate($query);

        $rows = $paginator->getCollection()->map(function ($row) {
            return collect($this->columns)->mapWithKeys(function (Column $column) use ($row) {
                $value = data_get($row, $column->key);
                if ($column->format) $value = ($column->format)($row, $value);
                return [$column->key => $value];
            })->all();
        })->values();

        return [
            'rows' => $rows,
            'columns' => collect($this->columns)->reject->hidden->map->toArray()->values(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'sort' => [
                'sortBy' => $this->sortKey,
                'sortDirection' => $this->sortDirection,
            ],
            'search' => $this->search,
            'filters' => $this->filtersMeta(),
        ];
    }

    protected function getRelationsToEagerLoad(): array
    {
        $relations = collect($this->columns)
            ->map->key
            ->filter(fn ($key) => str_contains($key, '.'))
            ->map(fn ($key) => explode('.', $key)[0])
            ->unique()
            ->values()
            ->all();

        // Build eager loads with selective columns
        $eagerLoads = [];
        $model = $this->query()->getModel();

        foreach ($relations as $relation) {
            // Get all columns needed from this relation
            $relationColumns = collect($this->columns)
                ->map->key
                ->filter(fn ($key) => str_starts_with($key, $relation . '.'))
                ->map(fn ($key) => str_replace($relation . '.', '', $key))
                ->unique()
                ->values()
                ->all();

            // If specific columns are needed, eager load with selection
            if (!empty($relationColumns)) {
                $eagerLoads[$relation] = function ($query) use ($model, $relation, $relationColumns) {
                    // Get relation object to determine required keys
                    $relationObj = $model->{$relation}();

                    // Always include the primary key of the related table
                    if (method_exists($relationObj, 'getRelated')) {
                        $relatedModel = $relationObj->getRelated();
                        $primaryKey = $relatedModel->getKeyName();
                        $relationColumns[] = $primaryKey;

                        // For belongsTo, get the owner key (usually 'id') from related table
                        if (method_exists($relationObj, 'getOwnerKeyName')) {
                            $ownerKey = $relationObj->getOwnerKeyName();
                            if (!in_array($ownerKey, $relationColumns)) {
                                $relationColumns[] = $ownerKey;
                            }
                        }
                    }

                    $query->select(array_unique($relationColumns));
                };
            } else {
                $eagerLoads[] = $relation;
            }
        }

        return $eagerLoads;
    }

    protected function getCountRelations(): array
    {
        return collect($this->columns)
            ->filter(fn ($col) => str_ends_with($col->key, '_count'))
            ->map(fn ($col) => str_replace('_count', '', $col->key))
            ->filter(fn ($relation) => method_exists($this->query()->getModel(), $relation))
            ->unique()
            ->values()
            ->all();
    }

    protected function applySelect(Builder $query): void
    {
        // Get all columns that are direct table columns (not relations, not counts)
        $directColumns = collect($this->columns)
            ->map->key
            ->filter(fn ($key) => !str_contains($key, '.') && !str_ends_with($key, '_count'))
            ->values()
            ->all();

        if (!empty($directColumns)) {
            // Select table qualified column names
            $table = $query->getModel()->getTable();
            $qualifiedColumns = array_map(fn ($col) => "$table.$col", $directColumns);
            $query->addSelect($qualifiedColumns);
        }
    }

    protected function filtersMeta(): array
    {
        $out = [];
        foreach ($this->filters  as $key => $filter) {
            $out[$key] = array_merge(
                ['value' => request("filters.$key")],
                $filter->meta()
            );
        }
        return $out;
    }
}