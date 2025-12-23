<?php

namespace App\Tables;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Item;
use App\Datatable\Table;
use App\Datatable\Column;
use App\Datatable\Filters\SelectFilter;

class ItemTable extends Table
{
    public function query(): Builder
    {
        return Item::query();
    }

    public function columns(): array
    {
        return [
            Column::make('id', 'ID')
                ->hidden(),

            Column::make('name', 'Name')
                ->sortable()
                ->searchable(),

            Column::make('item_group', 'Item Group')
                ->sortable()
                ->searchable(),

            Column::make('uom', 'UOM')
                ->sortable()
                ->searchable(),

            Column::make('weight', 'Weight (kg)')
                ->sortable(),

            Column::make('erpnext_docname', 'ERPNext Docname')
                ->sortable()
                ->searchable(),
        ];
    }

    protected function filters(): array
    {
        return [
            'item_group' => new SelectFilter('item_group', $this->getItemGroups()),
            'uom' => new SelectFilter('uom', $this->getUOMs()),
        ];
    }

    private function getItemGroups(): array
    {
        return Item::query()
            ->select('item_group')
            ->whereNotNull('item_group')
            ->distinct()
            ->orderBy('item_group')
            ->pluck('item_group', 'item_group')
            ->toArray();
    }

    private function getUOMs(): array
    {
        return Item::query()
            ->select('uom')
            ->whereNotNull('uom')
            ->distinct()
            ->orderBy('uom')
            ->pluck('uom', 'uom')
            ->toArray();
    }
}