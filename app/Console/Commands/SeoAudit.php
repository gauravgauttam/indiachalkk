<?php

namespace App\Console\Commands;

use DOMDocument;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Crawls the site the way a search engine does, starting at the home page and the
 * sitemap, and reports SEO and internal-linking problems.
 *
 *   php artisan indiachalk:seo-audit                       (crawls APP_URL)
 *   php artisan indiachalk:seo-audit --url=https://staging.indiachalk.com
 *
 * Errors (exit code 1): broken pages or links, missing titles/H1s, wrong canonicals,
 * noindex pages in the sitemap, invalid structured data.
 * Warnings: lengths, duplicates, links to redirects, deep or orphan pages, alt text.
 * Full report: storage/app/seo-audit.csv
 */
class SeoAudit extends Command
{
    protected $signature = 'indiachalk:seo-audit {--url= : Site to crawl (defaults to APP_URL)} {--max=600 : Stop after this many pages}';

    protected $description = 'Crawl the site and report SEO and internal-linking issues.';

    private string $base;
    private string $host;
    /** @var array<string, array> url => page facts */
    private array $pages = [];
    /** @var array<string, array{0:int,1:?string}> url => [status, location] */
    private array $status = [];
    /** @var array<string, array<string, true>> target => [source => true] */
    private array $inlinks = [];
    private array $issues = [];

    public function handle(): int
    {
        $this->base = rtrim($this->option('url') ?: config('app.url'), '/');
        $this->host = parse_url($this->base, PHP_URL_HOST);
        $max = (int) $this->option('max');

        $this->info('Crawling '.$this->base);
        $this->checkRobots();
        $sitemap = $this->sitemapUrls();

        // Breadth-first crawl from the home page; depth = clicks from home.
        $queue = [[$this->base.'/', 0]];
        $depth = [$this->base.'/' => 0];
        while ($queue && count($this->pages) < $max) {
            [$url, $d] = array_shift($queue);
            $page = $this->fetchPage($url);
            if (! $page) {
                continue;
            }
            $page['depth'] = $d;
            $this->pages[$url] = $page;
            foreach ($page['links'] as $link) {
                $this->inlinks[$link][$url] = true;
                if (! isset($depth[$link]) && $this->crawlable($link)) {
                    $depth[$link] = $d + 1;
                    $queue[] = [$link, $d + 1];
                }
            }
        }

        // Sitemap URLs the crawl never reached are orphans (no internal link points to them).
        foreach ($sitemap as $url) {
            if (! isset($this->pages[$url])) {
                $page = $this->fetchPage($url);
                if ($page) {
                    $page['depth'] = null;
                    $this->pages[$url] = $page;
                }
                if (empty($this->inlinks[$url])) {
                    $this->issue('warning', $url, 'orphan', 'In the sitemap but no page links to it');
                }
            }
        }

        $this->checkPages($sitemap);
        $this->checkLinks();
        $this->report();

        return collect($this->issues)->contains('level', 'error') ? self::FAILURE : self::SUCCESS;
    }

    private function crawlable(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '/';

        return ! preg_match('#^/(admin|enquire|storage|assets|images|vendor|fonts|feed|pay)\b#', $path)
            && ! preg_match('#\.(xml|txt|jpg|jpeg|png|webp|gif|svg|pdf|css|js|ico)$#i', $path);
    }

    private function head(string $url): array
    {
        if (isset($this->status[$url])) {
            return $this->status[$url];
        }
        try {
            $r = Http::withoutRedirecting()->timeout(20)->get($url);

            return $this->status[$url] = [$r->status(), $r->header('Location') ?: null];
        } catch (\Throwable $e) {
            return $this->status[$url] = [0, null];
        }
    }

    private function fetchPage(string $url): ?array
    {
        try {
            $r = Http::withoutRedirecting()->timeout(30)->get($url);
        } catch (\Throwable $e) {
            $this->status[$url] = [0, null];
            $this->issue('error', $url, 'unreachable', $e->getMessage());

            return null;
        }
        $this->status[$url] = [$r->status(), $r->header('Location') ?: null];
        if ($r->status() !== 200 || ! str_contains((string) $r->header('Content-Type'), 'html')) {
            return null;
        }

        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">'.$r->body());
        libxml_clear_errors();
        $xp = new DOMXPath($doc);

        $meta = fn (string $q) => ($n = $xp->query($q)->item(0)) ? trim($n->getAttribute('content')) : null;
        $robots = strtolower((string) $meta('//meta[@name="robots"]'));

        $links = [];
        foreach ($xp->query('//a[@href]') as $a) {
            $abs = $this->absolute($a->getAttribute('href'), $url);
            if ($abs) {
                $links[$abs] = true;
            }
        }
        $images = [];
        $noAlt = 0;
        foreach ($xp->query('//img') as $img) {
            if (! $img->hasAttribute('alt')) {
                $noAlt++;
            }
            if ($src = $this->absolute($img->getAttribute('src'), $url, true)) {
                $images[$src] = true;
            }
        }
        $schemas = [];
        foreach ($xp->query('//script[@type="application/ld+json"]') as $s) {
            $json = json_decode($s->textContent, true);
            if ($json === null) {
                $this->issue('error', $url, 'schema', 'Structured data block is not valid JSON');

                continue;
            }
            $schemas[] = $json['@type'] ?? '?';
        }
        $main = $xp->query('//main')->item(0);
        $text = $main ? preg_replace('/\s+/', ' ', $main->textContent) : '';

        return [
            'title' => trim((string) $xp->query('//title')->item(0)?->textContent),
            'description' => $meta('//meta[@name="description"]'),
            'canonical' => ($c = $xp->query('//link[@rel="canonical"]')->item(0)) ? $c->getAttribute('href') : null,
            'noindex' => str_contains($robots, 'noindex'),
            'h1' => array_map(fn ($h) => trim(preg_replace('/\s+/', ' ', $h->textContent)), iterator_to_array($xp->query('//h1'))),
            'og_image' => $meta('//meta[@property="og:image"]'),
            'links' => array_keys($links),
            'images' => array_keys($images),
            'no_alt' => $noAlt,
            'schemas' => $schemas,
            'words' => str_word_count(strip_tags($text)),
            'lang' => $doc->documentElement?->getAttribute('lang'),
        ];
    }

    /** Resolve an href to an absolute internal URL without fragment, or null for external/non-page links. */
    private function absolute(string $href, string $from, bool $any = false): ?string
    {
        $href = trim($href);
        if ($href === '' || str_starts_with($href, '#') || preg_match('#^(mailto|tel|sms|javascript|data|whatsapp):#i', $href)) {
            return null;
        }
        if (str_starts_with($href, '//')) {
            $href = 'https:'.$href;
        }
        if (! preg_match('#^https?://#i', $href)) {
            $href = $this->base.(str_starts_with($href, '/') ? '' : '/').ltrim($href, '/');
        }
        $parts = parse_url($href);
        if (($parts['host'] ?? '') !== $this->host) {
            return null;
        }
        $path = $parts['path'] ?? '/';
        $url = $this->base.($path === '' ? '/' : $path).(isset($parts['query']) ? '?'.$parts['query'] : '');

        return $url === $this->base ? $this->base.'/' : $url;
    }

    private function checkRobots(): void
    {
        try {
            $r = Http::timeout(15)->get($this->base.'/robots.txt');
            if (preg_match('#^Disallow:\s*/\s*$#mi', $r->body()) && ! preg_match('#^Disallow:\s*/\S#mi', $r->body())) {
                $this->issue('error', $this->base.'/robots.txt', 'robots', 'robots.txt blocks the whole site');
            }
            if (! str_contains($r->body(), 'Sitemap:')) {
                $this->issue('warning', $this->base.'/robots.txt', 'robots', 'robots.txt does not point to the sitemap');
            }
        } catch (\Throwable) {
            $this->issue('error', $this->base.'/robots.txt', 'robots', 'robots.txt could not be fetched');
        }
    }

    private function sitemapUrls(): array
    {
        try {
            $r = Http::timeout(30)->get($this->base.'/sitemap.xml');
            $xml = @simplexml_load_string($r->body());
        } catch (\Throwable) {
            $xml = null;
        }
        if (! $xml) {
            $this->issue('error', $this->base.'/sitemap.xml', 'sitemap', 'Sitemap missing or not valid XML');

            return [];
        }
        $urls = [];
        foreach ($xml->url as $u) {
            // The sitemap is built from APP_URL; compare paths so a staging crawl still works.
            $path = parse_url((string) $u->loc, PHP_URL_PATH) ?: '/';
            $q = parse_url((string) $u->loc, PHP_URL_QUERY);
            $urls[] = $this->base.$path.($q ? '?'.$q : '');
        }

        return array_values(array_unique($urls));
    }

    private function checkPages(array $sitemap): void
    {
        $inSitemap = array_flip($sitemap);
        $titles = $descs = [];

        foreach ($this->pages as $url => $p) {
            $indexable = ! $p['noindex'];
            $path = parse_url($url, PHP_URL_PATH);

            if ($p['title'] === '') {
                $this->issue('error', $url, 'title', 'Missing <title>');
            } elseif ($indexable) {
                $len = mb_strlen($p['title']);
                if ($len > 65) {
                    $this->issue('warning', $url, 'title', "Title is {$len} characters; Google shows about 60");
                } elseif ($len < 25) {
                    $this->issue('warning', $url, 'title', "Title is only {$len} characters");
                }
                $titles[$p['title']][] = $url;
            }

            if ($indexable) {
                if (! $p['description']) {
                    $this->issue('error', $url, 'description', 'Missing meta description');
                } else {
                    $len = mb_strlen($p['description']);
                    if ($len > 165) {
                        $this->issue('warning', $url, 'description', "Meta description is {$len} characters; aim for 120–160");
                    } elseif ($len < 70) {
                        $this->issue('warning', $url, 'description', "Meta description is only {$len} characters");
                    }
                    $descs[$p['description']][] = $url;
                }
            }

            if (count($p['h1']) === 0) {
                $this->issue('error', $url, 'h1', 'No H1 heading');
            } elseif (count($p['h1']) > 1) {
                $this->issue('warning', $url, 'h1', count($p['h1']).' H1 headings: '.implode(' | ', $p['h1']));
            }

            if (! $p['canonical']) {
                $this->issue('error', $url, 'canonical', 'No canonical link');
            } elseif ($indexable) {
                $canon = parse_url($p['canonical'], PHP_URL_PATH) ?: '/';
                $canonQ = parse_url($p['canonical'], PHP_URL_QUERY);
                $selfQ = parse_url($url, PHP_URL_QUERY);
                if ($canon !== ($path ?: '/') || ($canonQ && $canonQ !== $selfQ)) {
                    $this->issue('warning', $url, 'canonical', 'Indexable page canonicalises elsewhere: '.$p['canonical']);
                }
            }

            if ($p['noindex'] && isset($inSitemap[$url])) {
                $this->issue('error', $url, 'sitemap', 'Page is noindex but listed in the sitemap');
            }
            if ($indexable && ! isset($inSitemap[$url]) && ! parse_url($url, PHP_URL_QUERY)) {
                $this->issue('warning', $url, 'sitemap', 'Indexable page missing from the sitemap');
            }
            if ($indexable && ! $p['og_image']) {
                $this->issue('warning', $url, 'social', 'No og:image for sharing');
            }
            if ($p['no_alt']) {
                $this->issue('warning', $url, 'images', $p['no_alt'].' image(s) without an alt attribute');
            }
            if ($indexable && $p['words'] < 120) {
                $this->issue('warning', $url, 'content', "Thin page: about {$p['words']} words of content");
            }
            if ($p['depth'] !== null && $p['depth'] > 3 && $indexable) {
                $this->issue('warning', $url, 'depth', "{$p['depth']} clicks from the home page; keep key pages within 3");
            }
            if ($indexable && count($this->inlinks[$url] ?? []) === 1 && $url !== $this->base.'/') {
                $this->issue('notice', $url, 'links', 'Only one internal link points here');
            }
            if (! $p['lang']) {
                $this->issue('warning', $url, 'lang', 'No lang attribute on <html>');
            }
        }

        foreach ($titles as $t => $urls) {
            if (count($urls) > 1) {
                $this->issue('warning', $urls[0], 'title', 'Duplicate title on '.count($urls).' pages: '.implode(', ', array_map(fn ($u) => parse_url($u, PHP_URL_PATH), $urls)));
            }
        }
        foreach ($descs as $d => $urls) {
            if (count($urls) > 1) {
                $this->issue('warning', $urls[0], 'description', 'Duplicate meta description on '.count($urls).' pages: '.implode(', ', array_map(fn ($u) => parse_url($u, PHP_URL_PATH), $urls)));
            }
        }
    }

    private function checkLinks(): void
    {
        foreach ($this->inlinks as $target => $sources) {
            [$code, $loc] = $this->head($target);
            $from = parse_url(array_key_first($sources), PHP_URL_PATH);
            $n = count($sources);
            if ($code >= 400 || $code === 0) {
                $this->issue('error', $target, 'broken-link', "Link returns {$code}, linked from {$n} page(s), e.g. {$from}");
            } elseif ($code >= 300) {
                $this->issue('warning', $target, 'redirect-link', "Internal link goes through a {$code} redirect to {$loc}, linked from {$n} page(s), e.g. {$from}");
            }
        }
        $images = [];
        foreach ($this->pages as $url => $p) {
            foreach ($p['images'] as $src) {
                $images[$src] ??= $url;
            }
        }
        foreach ($images as $src => $url) {
            [$code] = $this->head($src);
            if ($code !== 200) {
                $this->issue('error', $url, 'broken-image', "Image returns {$code}: {$src}");
            }
        }
    }

    private function issue(string $level, string $url, string $type, string $message): void
    {
        $this->issues[] = compact('level', 'url', 'type', 'message');
    }

    private function report(): void
    {
        $fh = fopen(storage_path('app/seo-audit.csv'), 'w');
        fputcsv($fh, ['level', 'type', 'url', 'message']);
        foreach ($this->issues as $i) {
            fputcsv($fh, [$i['level'], $i['type'], $i['url'], $i['message']]);
        }
        fclose($fh);

        $byLevel = collect($this->issues)->groupBy('level');
        $depths = collect($this->pages)->pluck('depth')->filter(fn ($d) => $d !== null);
        $this->newLine();
        $this->line(sprintf('Pages crawled: %d   Internal links checked: %d   Deepest page: %d clicks',
            count($this->pages), count($this->inlinks), $depths->max() ?? 0));
        $this->line(sprintf('Errors: %d   Warnings: %d   Notices: %d',
            count($byLevel['error'] ?? []), count($byLevel['warning'] ?? []), count($byLevel['notice'] ?? [])));
        foreach (['error', 'warning'] as $level) {
            foreach (collect($byLevel[$level] ?? [])->groupBy('type') as $type => $items) {
                $this->line(strtoupper($level)." · {$type} (".count($items).')');
                foreach ($items->take(5) as $i) {
                    $this->line('   '.Str::after($i['url'], $this->base).'  '.$i['message']);
                }
            }
        }
        $this->newLine();
        $this->info('Full report: storage/app/seo-audit.csv');
    }
}
