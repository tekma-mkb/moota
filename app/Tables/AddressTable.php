<?php

namespace App\Tables;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Address;
use App\Datatable\Table;
use App\Datatable\Column;
use App\Datatable\Filters\BooleanFilter;
use App\Datatable\Filters\SelectFilter;

class AddressTable extends Table
{
    public function query(): Builder
    {
        return Address::query()->with('customer:id,name');
    }

    public function columns(): array
    {
        return [
            Column::make('id', 'ID')
                ->hidden(),

            Column::make('title', 'Title')
                ->sortable()
                ->searchable(),

            Column::make('type', 'Type')
                ->sortable()
                ->searchable(),

            Column::make('erpnext_docname', 'ERPNext Docname')
                ->sortable()
                ->searchable(),

            Column::make('customer.name', 'Customer')
                ->sortable()
                ->searchable(),

            Column::make('contact_name', 'Contact Name')
                ->sortable()
                ->searchable(),

            Column::make('contact_phone', 'Contact Phone')
                ->sortable()
                ->searchable(),

            Column::make('district', 'District')
                ->sortable()
                ->searchable(),

            Column::make('city', 'City')
                ->sortable()
                ->searchable(),

            Column::make('province', 'Province')
                ->sortable()
                ->searchable(),

            Column::make('is_primary', 'Primary')
                ->sortable(),

            Column::make('coordinates', 'Coordinates')
                ->sortable(),

            Column::make('notes', 'Notes')
                ->searchable(),
        ];
    }

    protected function filters(): array
    {
        return [
            'is_primary' => new BooleanFilter('is_primary'),
            'type' => new SelectFilter('type', $this->getAddressTypes()),
        ];
    }

    private function getAddressTypes(): array
    {
        return Address::query()
            ->select('type')
            ->whereNotNull('type')
            ->distinct()
            ->orderBy('type')
            ->pluck('type', 'type')
            ->toArray();
    }
}