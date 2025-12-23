<?php

namespace App\Datatable\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \App\Datatable\VoltiaDatatable
 */
class VoltiaDatatable extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \App\Datatable\VoltiaDatatable::class;
    }
}
