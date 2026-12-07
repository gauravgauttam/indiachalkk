<?php

namespace App\Console\Commands;

use App\Models\BlogCategory;
use App\Models\Destination;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Tag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pulls every post from the current WordPress site through its public REST API,
 * keeps the exact slug (so indiachalk.com/{slug}/ keeps ranking), copies images
 * locally, carries over Yoast titles/descriptions, links posts to destinations
 * they mention, flags each post with a content plan, and writes a CSV report.
 *
 *   php artisan indiachalk:import-wordpress
 *   php artisan indiachalk:import-wordpress --no-images --limit=20
 */
class ImportWordPress extends Command
{
    protected $signature = 'indiachalk:import-wordpress
        {--url= : WordPress site URL (defaults to LEGACY_WP_URL)}
        {--no-images : Keep image URLs pointing at the old site instead of copying them}
        {--limit=0 : Import only this many posts (for a trial run)}
        {--update : Overwrite posts that were already imported}';

    protected $description = 'Import all posts, categories and tags from the old WordPress site, preserving URLs.';

    /** Posts about other countries (template or off-brand content) are not imported; their URLs 301 to the journal. */
    private const FOREIGN = ['dubai', 'maldives', 'morocco', 'madrid', 'belgrade', 'balkan', 'serbia', 'indo-american', 'nepal', 'bhutan', 'sri-lanka', 'thailand', 'bali', 'europe', 'usa'];

    /**
     * Images whose file name, alt text or caption suggests they came from someone else
     * (stock sites, Pinterest, Wikipedia, another travel company) are dropped on import.
     */
    private const UNVERIFIED_IMAGE = ['source', 'pinterest', 'dreamstime', 'alphonso', 'shutterstock', 'gettyimages', 'getty-images', 'istock',
        'wikimedia', 'wikipedia', 'alamy', '123rf', 'depositphotos', 'freepik', 'rawpixel', 'flickr', 'credit', 'courtesy', 'tripadvisor', 'booking-com'];

    /** Corrections from the Nov 2026 audit and home page copy, keyed by slug. */
    private const FIXES = [
        'jaisamand-lake-worlds-oldest-lake' => ['title' => 'Jaisamand Lake: Rajasthan’s 17th-century “Ocean of Victory”', 'tier' => 'refresh'],
        'uncover-the-beauty-of-similipal-national-park-with-sambit' => ['title' => 'Similipal National Park: Odisha’s wild heart', 'excerpt' => 'Waterfalls, sal forest and wildlife in one of India’s lesser-visited reserves.', 'featured' => true],
        'exploring-the-unexplored-rishikesh-with-nitya' => ['title' => 'Rishikesh beyond the yoga studios', 'excerpt' => 'Old ghats, river mornings and the town locals love.', 'featured' => true],
        'travel-hacks-for-kids-every-new-parent-should-know' => ['tier' => 'consolidate', 'featured' => false],
    ];

    private int $imagesRemoved = 0;

    private array $categoryMap = [];
    private array $tagMap = [];
    private array $imageCache = [];

    public function handle(): int
    {
        $base = rtrim($this->option('url') ?: config('indiachalk.legacy_wp_url'), '/');
        $api = $base.'/wp-json/wp/v2';
        $this->info("Importing from {$api}");

        $this->importTerms($api.'/categories', 'categories');
        $this->importTerms($api.'/tags', 'tags');

        $destinations = Destination::get(['id', 'name']);
        $report = [['old_url', 'new_url', 'title', 'published', 'tier', 'result', 'images_removed']];
        $limit = (int) $this->option('limit');
        $count = 0;
        $page = 1;

        do {
            $res = Http::timeout(60)->retry(3, 2000)->get($api.'/posts', ['per_page' => 50, 'page' => $page, '_embed' => 1, 'status' => 'publish']);
            if ($res->status() === 400) {
                break; // past the last page
            }
            if (! $res->ok()) {
                $this->error('WordPress answered '.$res->status().' on page '.$page.'. Stopping.');

                return self::FAILURE;
            }
            $totalPages = (int) $res->header('X-WP-TotalPages') ?: $page;

            foreach ($res->json() as $wp) {
                if ($limit && $count >= $limit) {
                    break 2;
                }
                $count++;
                $slug = rawurldecode($wp['slug']);

                if ($this->isForeign($slug.' '.strip_tags($wp['title']['rendered']))) {
                    Post::where('wp_id', $wp['id'])->orWhere('slug', $slug)->delete();
                    Redirect::updateOrCreate(['from_path' => Redirect::normalise('/'.$slug)], ['to_path' => '/journal', 'status_code' => 301]);
                    $report[] = [$wp['link'], url('/journal'), html_entity_decode(strip_tags($wp['title']['rendered'])), $wp['date'], '-', 'not imported: about another country (301 to /journal)', 0];
                    $this->line("  – {$slug} (other country, redirected)");

                    continue;
                }
                $existing = Post::where('wp_id', $wp['id'])->orWhere('slug', $slug)->first();
                if ($existing && ! $this->option('update')) {
                    $report[] = [$wp['link'], url($slug), html_entity_decode($wp['title']['rendered']), $wp['date'], $existing->content_tier, 'skipped (already imported)', 0];

                    continue;
                }

                $title = html_entity_decode(strip_tags($wp['title']['rendered']), ENT_QUOTES);
                $this->imagesRemoved = 0;
                $body = \App\Support\HtmlSanitizer::clean($this->cleanBody($wp['content']['rendered'] ?? '', $base));
                $yoast = $wp['yoast_head_json'] ?? [];
                $featured = $wp['_embedded']['wp:featuredmedia'][0] ?? null;
                $featuredUrl = $featured['source_url'] ?? null;
                if ($featuredUrl && $this->unverified($featuredUrl.' '.($featured['alt_text'] ?? '').' '.strip_tags($featured['caption']['rendered'] ?? ''))) {
                    $featuredUrl = null;
                    $this->imagesRemoved++;
                }
                $fix = self::FIXES[$slug] ?? [];

                $post = $existing ?? new Post;
                $post->fill([
                    'wp_id' => $wp['id'],
                    'title' => $title,
                    'slug' => $slug,
                    'excerpt' => plain($wp['excerpt']['rendered'] ?? '', 300),
                    'body' => $body,
                    'featured_image' => $featuredUrl ? $this->image($featuredUrl) : null,
                    'featured_image_alt' => $featured['alt_text'] ?? $title,
                    'status' => 'published',
                    'published_at' => $wp['date'],
                    'content_updated_at' => $wp['modified'] ?? $wp['date'],
                    'author_name' => $wp['_embedded']['author'][0]['name'] ?? 'India Chalk',
                    'legacy_url' => $wp['link'],
                    'blog_category_id' => $this->categoryMap[$wp['categories'][0] ?? 0] ?? null,
                    'seo_title' => isset($yoast['title']) ? html_entity_decode($yoast['title'], ENT_QUOTES) : null,
                    'meta_description' => $yoast['description'] ?? null,
                    'content_tier' => $fix['tier'] ?? $this->tier($title, $wp['date']),
                ]);
                if (isset($fix['title'])) {
                    $post->title = $fix['title'];
                    $post->seo_title = $fix['title'];
                }
                if (isset($fix['excerpt'])) {
                    $post->excerpt = $fix['excerpt'];
                    $post->meta_description = $fix['excerpt'];
                }
                if (array_key_exists('featured', $fix)) {
                    $post->is_featured = $fix['featured'];
                }
                // "Nine lesser-known temples of Pune" from the home page copy
                if (str_contains($slug, 'temples-of-pune') || (str_contains(strtolower($title), 'pune') && str_contains(strtolower($title), 'temple'))) {
                    $post->title = 'Nine lesser-known temples of Pune';
                    $post->excerpt = 'A day among quiet shrines most visitors to Pune never see.';
                    $post->is_featured = true;
                }
                $post->save();

                $post->tags()->sync(collect($wp['tags'] ?? [])->map(fn ($id) => $this->tagMap[$id] ?? null)->filter()->all());

                // Link to every destination the story names — powers related stories and destination pages.
                $text = $title.' '.strip_tags($body);
                $post->destinations()->sync($destinations->filter(fn ($d) => preg_match('/\b'.preg_quote($d->name, '/').'\b/i', $text))->pluck('id')->all());

                $report[] = [$wp['link'], $post->url(), $post->title, $wp['date'], $post->content_tier, $existing ? 'updated' : 'imported', $this->imagesRemoved];
                $this->line("  ✓ {$slug}");
            }
            $page++;
        } while ($page <= $totalPages);

        $csv = fopen(storage_path('app/wp-import-report.csv'), 'w');
        foreach ($report as $row) {
            fputcsv($csv, $row);
        }
        fclose($csv);

        $this->newLine();
        $this->info("Done: {$count} posts processed. Report: storage/app/wp-import-report.csv");
        $this->line('Next: php artisan indiachalk:verify-migration --target='.config('app.url'));

        return self::SUCCESS;
    }

    private function importTerms(string $endpoint, string $kind): void
    {
        $page = 1;
        do {
            $res = Http::timeout(30)->retry(2, 1000)->get($endpoint, ['per_page' => 100, 'page' => $page]);
            if (! $res->ok()) {
                return;
            }
            foreach ($res->json() as $term) {
                $name = html_entity_decode($term['name'], ENT_QUOTES);
                if ($kind === 'categories') {
                    if ($term['slug'] === 'uncategorized') {
                        continue;
                    }
                    $cat = BlogCategory::firstOrCreate(['slug' => $term['slug']], ['name' => $name, 'description' => plain($term['description'] ?? '', 300) ?: null]);
                    $this->categoryMap[$term['id']] = $cat->id;
                    Redirect::firstOrCreate(['from_path' => '/category/'.$term['slug']], ['to_path' => '/journal/category/'.$term['slug']]);
                } else {
                    $tag = Tag::firstOrCreate(['slug' => $term['slug']], ['name' => $name]);
                    $this->tagMap[$term['id']] = $tag->id;
                    Redirect::firstOrCreate(['from_path' => '/tag/'.$term['slug']], ['to_path' => '/journal/tag/'.$term['slug']]);
                }
            }
            $pages = (int) $res->header('X-WP-TotalPages') ?: 1;
            $page++;
        } while ($page <= $pages);
        $this->info('  '.ucfirst($kind).' imported.');
    }

    /** Strip page-builder clutter, copy images, and make old-domain links relative. */
    private function cleanBody(string $html, string $base): string
    {
        $html = preg_replace('#<!--.*?-->#s', '', $html);
        $html = preg_replace('#\s(class|style|id|data-[a-z\-]+|srcset|sizes)="[^"]*"#i', '', $html);
        $html = preg_replace('#<(script|style|iframe(?![^>]*(youtube|vimeo)))[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<p>\s*(&nbsp;)?\s*</p>#i', '', $html);
        $html = preg_replace('#</?(span|div|section|figure)[^>]*>#i', '', $html);

        // Drop credit lines such as "Source: Pinterest" or "Image courtesy …".
        $html = preg_replace('#<(p|figcaption|em|small)[^>]*>\s*(image\s+)?(source|credit|courtesy|photo\s*(by|credit))\b.*?</\1>#is', '', $html);

        $html = preg_replace_callback('#<img[^>]+src="([^"]+)"[^>]*>#i', function ($m) {
            $alt = preg_match('#alt="([^"]*)"#i', $m[0], $a) ? $a[1] : '';
            if ($this->unverified($m[1].' '.$alt)) {
                $this->imagesRemoved++;

                return '';
            }

            return '<img src="'.e(img($this->image($m[1]))).'" alt="'.e($alt).'">';
        }, $html);
        $html = preg_replace('#<figure>\s*(<figcaption>.*?</figcaption>)?\s*</figure>#is', '', $html);

        $host = preg_quote(parse_url($base, PHP_URL_HOST), '#');
        $html = preg_replace_callback('#href="https?://(www\.)?'.$host.'(/[^"]*)?"#i', function ($m) {
            $path = $m[2] ?? '/';
            if (str_contains($path, '/wp-content/')) {
                return $m[0];
            }

            return 'href="'.(rtrim($path, '/') ?: '/').'"';
        }, $html);

        return trim($html);
    }

    private function isForeign(string $text): bool
    {
        // Whole-word match on the slugified text, so "bali" never matches "kabali".
        $t = '-'.Str::lower(Str::slug($text)).'-';
        foreach (self::FOREIGN as $w) {
            if (str_contains($t, '-'.trim($w, '-').'-')) {
                return true;
            }
        }

        return false;
    }

    private function unverified(string $text): bool
    {
        $t = Str::lower($text);
        foreach (self::UNVERIFIED_IMAGE as $w) {
            if (str_contains($t, $w)) {
                return true;
            }
        }

        return false;
    }

    /** Copy an image to storage/app/public/uploads/legacy (or keep the remote URL). */
    private function image(string $url): string
    {
        if ($this->option('no-images')) {
            return $url;
        }
        if (isset($this->imageCache[$url])) {
            return $this->imageCache[$url];
        }
        try {
            $path = 'uploads/legacy/'.ltrim(Str::after(parse_url($url, PHP_URL_PATH), '/wp-content/uploads/'), '/');
            if (! Storage::disk('public')->exists($path)) {
                $res = Http::timeout(60)->get($url);
                if (! $res->ok()) {
                    return $this->imageCache[$url] = $url;
                }
                Storage::disk('public')->put($path, $res->body());
            }

            return $this->imageCache[$url] = $path;
        } catch (\Throwable) {
            return $this->imageCache[$url] = $url;
        }
    }

    /**
     * First-pass content plan for the luxury relaunch. Editors can change it per post.
     *  keep        — evergreen culture, craft, heritage and destination stories
     *  refresh     — good topic, but dated or written for budget travellers
     *  consolidate — off-brand listicles; merge into a stronger piece or retire with a 301
     */
    private function tier(string $title, string $date): string
    {
        $t = Str::lower($title);
        $offBrand = ['games for', 'get paid', 'apps', 'bollywood songs', 'web series', 'movies for', 'vloggers', 'influencers',
            'travel jargon', 'websites you should', 'budget trip', 'cheap', 'affordable', 'airline meals', 'theme parks',
            'pet-friendly', 'cameras', 'covid', 'restrictions', 'pandemic', 'revenge travel', 'shopping'];
        foreach ($offBrand as $w) {
            if (str_contains($t, $w)) {
                return 'consolidate';
            }
        }
        $dated = ['2020', '2021', '2022', 'backpacking', 'hostels', 'valentine', 'solo expedition', 'budget', 'trek to', 'with '];
        foreach ($dated as $w) {
            if (str_contains($t, $w)) {
                return 'refresh';
            }
        }

        return now()->diffInYears($date, true) > 3 ? 'refresh' : 'keep';
    }
}
