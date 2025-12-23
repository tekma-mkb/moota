<?php

namespace App\Tables;

use Illuminate\Database\Eloquent\Builder;
use App\Models\DeliveryNote;
use App\Datatable\Table;
use App\Datatable\Column;
use App\Datatable\Filters\SelectFilter;
use App\Datatable\Filters\AutocompleteFilter;
use App\Datatable\Filters\DateRangeFilter;

class DeliveryNoteTable extends Table
{
    public function query(): Builder
    {
        return DeliveryNote::query();
    }

    public function columns(): array
    {
        return [
            Column::make('id', 'ID')
                ->hidden(),

            Column::make('erpnext_docname', 'ERPNext Docname')
                ->sortable()
                ->searchable(),

            Column::make('customer.name', 'Customer')
                ->sortable()
                ->searchable(),

            Column::make('delivery_date', 'Delivery Date')
                ->sortable(),

            Column::make('status', 'Status')
                ->sortable(),

            Column::make('deliveryNoteItems_count', 'Items')
                ->sortable()
                ->format(fn ($row) => $row->delivery_note_items_count ?? 0),
        ];
    }

    protected function filters(): array
    {
        return [
            'customer' => new AutocompleteFilter(
                'customer.id',
                route('customers.search'),
                'name',
                'id',
                'Search customer...'
            ),
            'status' => new SelectFilter('status', [
                'Completed' => 'Completed',
                'To Bill' => 'To Bill',
                'Return Issued' => 'Return Issued',
                'Cancelled' => 'Cancelled',
                'Closed' => 'Closed',
                'Draft' => 'Draft',
            ]),
            'delivery_date' => new DateRangeFilter('delivery_date'),
        ];
    }
}
