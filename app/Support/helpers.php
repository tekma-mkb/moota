<?php

use App\Models\Setting;

if (! function_exists('setting')) {
    /**
     * Resolve a setting's typed value by key.
     *
     * @template T
     *
     * @param  string  $key
     * @param  T|null  $default
     * @return mixed|T|null
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::valueForKey($key, $default);
    }
}
