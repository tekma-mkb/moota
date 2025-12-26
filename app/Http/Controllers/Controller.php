<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Inertia\Inertia;

abstract class Controller
{
    use AuthorizesRequests, ValidatesRequests;

    protected function lazyLoad(callable $callback, string $key = 'data'): array
    {
        if (request()->header('X-Inertia-Lazy-Load')) {
            return Inertia::lazy($callback());
        }

        return [$key => $callback()];
    }
}
