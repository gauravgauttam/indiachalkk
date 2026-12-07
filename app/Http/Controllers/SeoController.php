<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\Destination;
use App\Models\Experience;
use App\Models\Itinerary;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function sitemap()
    {
        $xml = Cache::remember('sitemap.xml', 3600, function () {
            $urls = [
                ['loc' => url('/'), 'lastmod' => now(), 'priority' => '1.0'],
                ['loc' => route('journeys.index'), 'priority' => '0.9'],
                ['loc' => route('experiences.index'), 'priority' => '0.9'],
                ['loc' => route('destinations.index'), 'priority' => '0.8'],
                ['loc' => route('planner'), 'priority' => '0.8'],
                ['loc' => route('journal.index'), 'priority' => '0.8'],
            ];
            foreach (Itinerary::published()->where('noindex', false)->get() as $m) {
                $urls[] = ['loc' => $m->url(), 'lastmod' => $m->updated_at, 'priority' => '0.9', 'image' => $m->seoImage()];
            }
            foreach (Experience::published()->where('noindex', false)->get() as $m) {
                $urls[] = ['loc' => $m->url(), 'lastmod' => $m->updated_at, 'priority' => '0.8', 'image' => $m->seoImage()];
            }
            foreach (Destination::where('noindex', false)->get() as $m) {
                $urls[] = ['loc' => $m->url(), 'lastmod' => $m->updated_at, 'priority' => '0.7', 'image' => $m->seoImage()];
            }
            foreach (\App\Models\Theme::where('noindex', false)->get() as $m) {
                $urls[] = ['loc' => route('experiences.theme', $m->slug), 'lastmod' => $m->updated_at, 'priority' => '0.8'];
            }
            foreach (BlogCategory::where('noindex', false)->whereHas('posts', fn ($q) => $q->published())->get() as $m) {
                $urls[] = ['loc' => $m->url(), 'lastmod' => $m->updated_at, 'priority' => '0.5'];
            }
            foreach (Page::where('status', 'published')->where('noindex', false)->get() as $m) {
                $urls[] = ['loc' => $m->url(), 'lastmod' => $m->updated_at, 'priority' => '0.5'];
            }
            foreach (Post::published()->where('noindex', false)->latest('published_at')->get() as $m) {
                $urls[] = ['loc' => $m->url(), 'lastmod' => $m->content_updated_at ?? $m->updated_at, 'priority' => '0.6', 'image' => $m->seoImage()];
            }

            return view('seo.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /enquire',
            'Disallow: /pay/',
            'Disallow: /webhooks/',
            'Disallow: /journal?q=',
            '',
            '# AI search and answer engines are welcome to read and cite our journal.',
            'User-agent: GPTBot',
            'Allow: /',
            'User-agent: OAI-SearchBot',
            'Allow: /',
            'User-agent: PerplexityBot',
            'Allow: /',
            'User-agent: ClaudeBot',
            'Allow: /',
            'User-agent: Google-Extended',
            'Allow: /',
            '',
            'Sitemap: '.route('sitemap'),
        ];
        if (app()->environment('staging') || setting('block_search_engines') === '1') {
            $lines = ['User-agent: *', 'Disallow: /'];
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
    }

    /** llms.txt: a plain summary that helps AI assistants describe and cite India Chalk correctly (GEO). */
    public function llms()
    {
        $body = Cache::remember('llms.txt', 3600, fn () => view('seo.llms', [
            'journeys' => Itinerary::published()->orderByDesc('is_classic')->orderBy('sort')->get(),
            'experiences' => Experience::published()->with('destination')->orderBy('sort')->get(),
            'destinations' => Destination::orderBy('name')->get(),
            'posts' => Post::published()->where('content_tier', '!=', 'consolidate')->latest('published_at')->take(60)->get(),
        ])->render());

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function feed()
    {
        $posts = Post::published()->latest('published_at')->take(30)->get();

        return response(view('seo.feed', compact('posts'))->render(), 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
