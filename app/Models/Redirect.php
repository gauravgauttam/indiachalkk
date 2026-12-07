<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Redirect extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['last_hit_at' => 'datetime'];

    public static function normalise(string $path): string
    {
        $path = '/'.trim(parse_url($path, PHP_URL_PATH) ?? $path, '/');

        return strtolower(rawurldecode($path));
    }

    public static function map(): array
    {
        return Cache::rememberForever('redirects.map', fn () => static::query()
            ->get(['id', 'from_path', 'to_path', 'status_code'])
            ->keyBy('from_path')->map(fn ($r) => [$r->id, $r->to_path, $r->status_code])->all());
    }

    protected static function booted(): void
    {
        static::saving(fn (Redirect $r) => $r->from_path = static::normalise($r->from_path));
        static::saved(fn () => Cache::forget('redirects.map'));
        static::deleted(fn () => Cache::forget('redirects.map'));
    }
}
