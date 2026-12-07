<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotFoundLog extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['last_seen_at' => 'datetime'];

    public static function record(string $path, ?string $referrer): void
    {
        try {
            $log = static::firstOrNew(['path' => mb_substr($path, 0, 250)]);
            $log->hits = $log->exists ? $log->hits + 1 : 1;
            $log->referrer = $referrer ? mb_substr($referrer, 0, 250) : $log->referrer;
            $log->last_seen_at = now();
            $log->save();
        } catch (\Throwable) {
            // Never let logging break a page.
        }
    }
}
