<?php

namespace App\Tables;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Shipment;
use App\Datatable\Table;
use App\Datatable\Column;
use App\Datatable\Filters\SelectFilter;
use App\Datatable\Filters\DateRangeFilter;

class ShipmentTable extends Table
{
    public function query(): Builder
    {
        return Shipment::query();
    }

    public function columns(): array
    {
        return [
            Column::make('id', 'ID')
                ->hidden(),

            Column::make('awb', 'AWB')
                ->sortable()
                ->searchable(),

            Column::make('status', 'Status')
                ->sortable()
                ->searchable(),

            Column::make('shipping_date', 'Shipping Date')
                ->sortable(),

            Column::make('total_items', 'Items')
                ->sortable(),

            Column::make('total_weight', 'Weight (kg)')
                ->sortable()
                ->format(fn ($row) => number_format($row->total_weight, 3)),

            Column::make('notes', 'Notes')
                ->searchable(),
        ];
    }

    protected function filters(): array
    {
        return [
            'status' => new SelectFilter('status', [
                'Draft' => 'Draft',
                'In Progress' => 'In Progress',
                'Completed' => 'Completed',
                'Cancelled' => 'Cancelled',
            ]),
            'shipping_date' => new DateRangeFilter('shipping_date'),
        ];
    }
}