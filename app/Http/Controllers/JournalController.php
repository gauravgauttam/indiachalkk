<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Services\ContentEnhancer;
use Illuminate\Http\Request;

class JournalController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $posts = Post::published()->with('category')
            ->when($q, fn ($query) => $query->where(fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhere('excerpt', 'like', "%{$q}%")))
            ->latest('published_at')->paginate(12)->withQueryString();

        $this->seo()->set(
            $q ? 'Search the journal: '.$q : setting('seo_journal_title', 'The India Chalk journal: stories, crafts and places'),
            setting('seo_journal_description', 'Field notes from across India — living crafts, hidden valleys, festivals and the people who make them.'),
            null,
            route('journal.index').($posts->currentPage() > 1 ? '?page='.$posts->currentPage() : ''),
            (bool) $q
        )->breadcrumbs(['Home' => url('/'), 'Journal' => null]);

        return view('pages.journal.index', [
            'posts' => $posts,
            'featured' => ($q || $posts->currentPage() > 1) ? null : Post::published()->where('is_featured', true)->latest('published_at')->first(),
            'categories' => BlogCategory::withCount(['posts' => fn ($p) => $p->published()])->orderBy('sort')->get(),
            'q' => $q,
            'category' => null,
        ]);
    }

    public function category(string $slug)
    {
        $category = BlogCategory::where('slug', $slug)->firstOrFail();
        $posts = $category->posts()->published()->latest('published_at')->paginate(12);

        $seo = $this->seo()->forModel($category, $category->url().($posts->currentPage() > 1 ? '?page='.$posts->currentPage() : ''));
        if ($posts->total() === 0) {
            $seo->noindex = true; // empty categories stay out of search until they have stories
        }
        $seo
            ->breadcrumbs(['Home' => url('/'), 'Journal' => route('journal.index'), $category->name => null]);

        return view('pages.journal.index', [
            'posts' => $posts,
            'featured' => null,
            'categories' => BlogCategory::withCount(['posts' => fn ($p) => $p->published()])->orderBy('sort')->get(),
            'q' => '',
            'category' => $category,
        ]);
    }

    public function tag(string $slug)
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();
        $posts = $tag->posts()->published()->latest('published_at')->paginate(12);
        $this->seo()->set('Stories tagged '.$tag->name, null, null, route('journal.tag', $slug), true);

        return view('pages.journal.index', [
            'posts' => $posts, 'featured' => null, 'q' => '', 'category' => null, 'tag' => $tag,
            'categories' => BlogCategory::withCount(['posts' => fn ($p) => $p->published()])->orderBy('sort')->get(),
        ]);
    }

    /**
     * Root-level slugs: journal posts keep their exact WordPress URLs
     * (indiachalk.com/{slug}/), and CMS pages like /about-us live here too.
     */
    public function resolve(string $slug, ContentEnhancer $enhancer)
    {
        if ($post = Post::published()->with('category', 'author', 'tags', 'destinations.region', 'experiences')->where('slug', $slug)->first()) {
            return $this->post($post, $enhancer);
        }

        $page = Page::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return app(PageController::class)->show($page, $enhancer);
    }

    private function post(Post $post, ContentEnhancer $enhancer)
    {
        Post::whereKey($post->id)->increment('views');

        $body = $enhancer->enhance($post->body, $post->auto_link, $post->url(), $post->title);
        $toc = $enhancer->toc;

        $crumbs = ['Home' => url('/'), 'Journal' => route('journal.index')];
        if ($post->category) {
            $crumbs[$post->category->name] = $post->category->url();
        }
        $crumbs[$post->title] = null;

        $seo = $this->seo()->forModel($post, $post->url())->type('article')->breadcrumbs($crumbs)->schema(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $post->seoDescription(),
            'image' => $post->seoImage(),
            'datePublished' => optional($post->published_at)->toIso8601String(),
            'dateModified' => optional($post->content_updated_at ?? $post->updated_at)->toIso8601String(),
            'author' => ['@type' => $post->author ? 'Person' : 'Organization', 'name' => $post->authorName()],
            'publisher' => ['@id' => url('/').'#organization'],
            'mainEntityOfPage' => $post->url(),
            'wordCount' => str_word_count(strip_tags((string) $post->body)),
            'about' => $post->destinations->map(fn ($d) => ['@type' => 'TouristDestination', 'name' => $d->name, 'url' => $d->url()])->values()->all() ?: null,
        ]));

        if ($post->faqs) {
            $seo->schema([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => collect($post->faqs)->filter(fn ($f) => ! empty($f['question']))->map(fn ($f) => [
                    '@type' => 'Question', 'name' => $f['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer'] ?? ''],
                ])->values()->all(),
            ]);
        }

        return view('pages.journal.show', [
            'post' => $post,
            'body' => $body,
            'toc' => count($toc) >= 3 ? $toc : [],
            'related' => $post->related(3),
        ]);
    }
}
