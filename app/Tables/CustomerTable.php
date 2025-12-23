<?php

namespace App\Tables;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Customer;
use App\Datatable\Table;
use App\Datatable\Column;
use App\Datatable\Filters\BooleanFilter;

class CustomerTable extends Table
{
    public function query(): Builder
    {
        return Customer::query();
    }

    public function columns(): array
    {
        return [
            Column::make('id', 'ID')
                ->hidden(),

            Column::make('name', 'Name')
                ->sortable()
                ->searchable(),

            Column::make('phone', 'Phone')
                ->sortable()
                ->searchable(),

            Column::make('erpnext_docname', 'ERPNext Docname')
                ->sortable()
                ->searchable(),
        ];
    }

    protected function filters(): array
    {
        return [
            'has_erpnext' => new BooleanFilter('erpnext_docname'),
        ];
    }
}