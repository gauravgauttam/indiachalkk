<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (! function_exists('setting')) {
    /** Read a site setting managed in Admin → Settings. */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('img')) {
    /**
     * Resolve an image value to a URL. Values can be a full URL, a path on the
     * public disk (uploads/...), or a path inside /public (images/...).
     */
    function img(?string $path, string $fallback = 'images/placeholder.svg'): string
    {
        if (! $path) {
            return asset($fallback);
        }
        if (Str::startsWith($path, ['http://', 'https://', '//', 'data:'])) {
            return $path;
        }
        if (Str::startsWith($path, ['images/', 'assets/', '/images/', '/assets/'])) {
            return asset(ltrim($path, '/'));
        }

        return Storage::disk('public')->url(ltrim($path, '/'));
    }
}

if (! function_exists('money_from')) {
    function money_from(?int $amount): string
    {
        return $amount ? 'From US$'.number_format($amount).' per person' : 'Price on request';
    }
}

if (! function_exists('plain')) {
    /** Strip HTML to a clean, single-line string (for meta descriptions). */
    function plain(?string $html, int $limit = 160): string
    {
        $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES)));

        return Str::limit($text, $limit, '…');
    }
}
