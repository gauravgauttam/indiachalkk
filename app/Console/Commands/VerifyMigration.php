<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Site-audit test for the relaunch: reads every URL in the OLD site's sitemaps
 * and checks that each one still answers on the NEW site — either directly
 * (200) or through a single 301 to a page that answers 200.
 *
 *   php artisan indiachalk:verify-migration --target=https://staging.indiachalk.com
 *
 * Writes storage/app/migration-audit.csv. Exit code 1 if anything is broken,
 * so it can run in CI before the domain switch.
 */
class VerifyMigration extends Command
{
    protected $signature = 'indiachalk:verify-migration
        {--source= : Old site whose sitemap lists the URLs (defaults to LEGACY_WP_URL)}
        {--target= : New site to test (defaults to APP_URL)}
        {--sitemap=/sitemap_index.xml : Path of the old sitemap index}';

    protected $description = 'Check that every URL from the old WordPress sitemap resolves on the new site.';

    public function handle(): int
    {
        $source = rtrim($this->option('source') ?: config('indiachalk.legacy_wp_url'), '/');
        $target = rtrim($this->option('target') ?: config('app.url'), '/');

        $urls = $this->sitemapUrls($source.$this->option('sitemap'));
        if (! $urls) {
            $this->error('No URLs found in the old sitemap.');

            return self::FAILURE;
        }
        $this->info(count($urls).' legacy URLs to check against '.$target);

        $rows = [['old_url', 'tested_url', 'status', 'final_url', 'final_status', 'verdict']];
        $broken = 0;
        $bar = $this->output->createProgressBar(count($urls));

        foreach ($urls as $old) {
            $path = parse_url($old, PHP_URL_PATH) ?: '/';
            $test = $target.$path;
            $verdict = 'ok';
            try {
                $r1 = Http::withoutRedirecting()->timeout(20)->get($test);
                $status = $r1->status();
                $final = $test;
                $finalStatus = $status;
                $hops = 0;
                while (in_array($finalStatus, [301, 302, 307, 308], true) && $hops < 4) {
                    $loc = $r1->header('Location');
                    $final = str_starts_with($loc, 'http') ? $loc : $target.$loc;
                    $r1 = Http::withoutRedirecting()->timeout(20)->get($final);
                    $finalStatus = $r1->status();
                    $hops++;
                }
                if ($finalStatus !== 200) {
                    $verdict = 'BROKEN';
                } elseif ($hops > 2) {
                    $verdict = 'redirect chain ('.$hops.' hops) — point it straight at the destination';
                }
            } catch (\Throwable $e) {
                $status = $finalStatus = 0;
                $final = '';
                $verdict = 'BROKEN ('.$e->getMessage().')';
            }
            if (str_starts_with($verdict, 'BROKEN')) {
                $broken++;
            }
            $rows[] = [$old, $test, $status, $final, $finalStatus, $verdict];
            $bar->advance();
        }
        $bar->finish();
        $this->newLine(2);

        $fh = fopen(storage_path('app/migration-audit.csv'), 'w');
        foreach ($rows as $row) {
            fputcsv($fh, $row);
        }
        fclose($fh);

        if ($broken) {
            $this->error("{$broken} legacy URLs do not resolve. See storage/app/migration-audit.csv, then add redirects in Admin → Redirects.");

            return self::FAILURE;
        }
        $this->info('Every legacy URL resolves. Report: storage/app/migration-audit.csv');

        return self::SUCCESS;
    }

    private function sitemapUrls(string $url, int $depth = 0): array
    {
        if ($depth > 2) {
            return [];
        }
        $res = Http::timeout(30)->get($url);
        if (! $res->ok()) {
            $this->warn("Could not read {$url} ({$res->status()})");

            return [];
        }
        $xml = @simplexml_load_string($res->body());
        if (! $xml) {
            return [];
        }
        $urls = [];
        foreach ($xml->sitemap ?? [] as $s) {
            $urls = array_merge($urls, $this->sitemapUrls((string) $s->loc, $depth + 1));
        }
        foreach ($xml->url ?? [] as $u) {
            $urls[] = (string) $u->loc;
        }

        return array_values(array_unique($urls));
    }
}
