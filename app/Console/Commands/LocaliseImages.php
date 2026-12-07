<?php

namespace App\Console\Commands;

use App\Models;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Copies every image still hotlinked from the old WordPress site into
 * storage/app/public/uploads/legacy and rewrites the database to the local copy.
 * Run it once before switching the domain to the new site.
 */
class LocaliseImages extends Command
{
    protected $signature = 'indiachalk:localise-images {--dry-run : List what would be copied}';

    protected $description = 'Copy images hotlinked from the old site into local storage.';

    private array $done = [];

    public function handle(): int
    {
        $host = parse_url(config('indiachalk.legacy_wp_url'), PHP_URL_HOST);
        $targets = [
            Models\Setting::class => ['value'],
            Models\Region::class => ['hero_image'],
            Models\Destination::class => ['hero_image'],
            Models\Theme::class => ['image'],
            Models\Experience::class => ['hero_image', 'host_image'],
            Models\Itinerary::class => ['hero_image'],
            Models\Post::class => ['featured_image', 'body'],
            Models\Page::class => ['hero_image', 'body'],
        ];

        $count = 0;
        foreach ($targets as $model => $cols) {
            foreach ($model::all() as $row) {
                $dirty = false;
                foreach ($cols as $col) {
                    $value = (string) $row->{$col};
                    if (! str_contains($value, $host.'/wp-content/uploads/')) {
                        continue;
                    }
                    $new = preg_replace_callback('#https?://(?:www\.)?'.preg_quote($host, '#').'/wp-content/uploads/[^"\'\s)]+#i', function ($m) use (&$count, $col) {
                        $local = $this->copy($m[0]);
                        if ($local) {
                            $count++;

                            return in_array($col, ['body', 'value'], true) ? Storage::disk('public')->url($local) : $local;
                        }

                        return $m[0];
                    }, $value);
                    if ($new !== $value) {
                        $row->{$col} = $new;
                        $dirty = true;
                    }
                }
                if ($dirty && ! $this->option('dry-run')) {
                    $row->saveQuietly();
                }
            }
        }

        $this->info(($this->option('dry-run') ? 'Would copy ' : 'Copied ').$count.' image references.');

        return self::SUCCESS;
    }

    private function copy(string $url): ?string
    {
        if (isset($this->done[$url])) {
            return $this->done[$url];
        }
        $path = 'uploads/legacy/'.Str::after(parse_url($url, PHP_URL_PATH), '/wp-content/uploads/');
        if ($this->option('dry-run')) {
            $this->line('  '.$url);

            return $this->done[$url] = $path;
        }
        if (! Storage::disk('public')->exists($path)) {
            try {
                $res = Http::timeout(60)->get($url);
                if (! $res->ok()) {
                    $this->warn('  Could not fetch '.$url);

                    return $this->done[$url] = null;
                }
                Storage::disk('public')->put($path, $res->body());
            } catch (\Throwable $e) {
                $this->warn('  '.$e->getMessage());

                return $this->done[$url] = null;
            }
        }
        $this->line('  ✓ '.$path);

        return $this->done[$url] = $path;
    }
}
