<?php

use Illuminate\Support\Facades\Schedule;

// Publish scheduled posts is implicit (published_at in the future stays hidden).
// Rebuild cached SEO files nightly so new content always appears.
Schedule::call(function () {
    foreach (['sitemap.xml', 'llms.txt', 'content.link-targets'] as $key) {
        cache()->forget($key);
    }
})->dailyAt('03:00');

// Keep the 404 log useful and small: drop rows not seen for 90 days.
Schedule::call(fn () => \App\Models\NotFoundLog::where('updated_at', '<', now()->subDays(90))->delete())->weekly();
