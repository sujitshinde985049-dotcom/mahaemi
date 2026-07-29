<?php

/**
 * Global helper: get environment variable
 */
if (!function_exists('env')) {
    function env(string $key, string $default = ''): string
    {
        return \App\Core\App::env($key, $default);
    }
}

/**
 * Global helper: generate URL
 */
if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return \App\Core\Router::url($path);
    }
}
