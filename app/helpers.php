<?php

use Illuminate\Support\Str;

if (! function_exists('media_url')) {
    function media_url(?string $path, ?string $fallback = null): ?string
    {
        if (! $path) {
            return $fallback;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (Str::startsWith($path, 'storage/')) {
            $path = substr($path, 8);
        }

        if (str_contains($path, ':') || in_array('..', explode('/', $path), true)) {
            return $fallback;
        }

        // asset() uses the current request's base path, including XAMPP subfolders.
        return asset('storage/'.$path);
    }
}

if (! function_exists('safe_link')) {
    function safe_link(?string $url, string $fallback = '#'): string
    {
        $url = trim($url ?? '');
        if ($url === '' || preg_match('/[\x00-\x20\\\\]/', $url)) return $fallback;
        if (preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL)) return $url;
        if (str_starts_with($url, '#') || (str_starts_with($url, '/') && ! str_starts_with($url, '//'))) return $url;
        return $fallback;
    }
}

if (! function_exists('csv_cell')) {
    function csv_cell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[\s]*[=+@-]|^[\t\r\n]/', $value) ? "'".$value : $value;
    }
}

if (! function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        return number_format((float) $amount, 2);
    }
}
