@extends('layouts.site')
@section('header_light', '1')

@section('content')
<article>
    <header class="wrap article-head">
        @include('partials.crumbs')
        <h1>{{ $post->title }}</h1>
        @if($post->excerpt)<p class="lede muted" style="max-width:52ch">{{ $post->excerpt }}</p>@endif
        <div class="byline">
            <span>By {{ $post->authorName() }}</span>
            @if($post->published_at)<time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('j F Y') }}</time>@endif
            @if($post->content_updated_at && $post->published_at && $post->content_updated_at->gt($post->published_at->copy()->addDays(30)))
                <span>Updated {{ $post->content_updated_at->format('F Y') }}</span>
            @endif
            <span>{{ $post->reading_minutes }} min read</span>
        </div>
        @if($post->featured_image)
            <figure class="article-cover">
                <img src="{{ img($post->featured_image) }}" alt="{{ $post->featured_image_alt ?: $post->title }}" fetchpriority="high" width="1600" height="900">
            </figure>
        @endif
    </header>

    <div class="wrap article">
        <nav class="toc" aria-label="In this story">
            @if($toc)
                <div>
                    <p style="font-weight:500;margin-bottom:12px">In this story</p>
                    <ol>@foreach($toc as $item)<li class="lvl-{{ $item['level'] }}"><a href="#{{ $item['id'] }}" data-toc-link>{{ $item['text'] }}</a></li>@endforeach</ol>
                </div>
            @endif
        </nav>

        <div>
            @if($post->takeawayList())
                <aside class="takeaways" aria-label="Key takeaways">
                    <h2>The short version</h2>
                    <ul>@foreach($post->takeawayList() as $t)<li>{{ $t }}</li>@endforeach</ul>
                </aside>
            @endif

            <div class="prose">{!! $body !!}</div>

            @if($post->faqs && collect($post->faqs)->filter(fn ($f) => !empty($f['question']))->isNotEmpty())
                <section class="faq-list" aria-labelledby="faq-h">
                    <h2 id="faq-h" style="font-size:var(--fs-3);margin:32px 0 8px">Questions travellers ask</h2>
                    @foreach($post->faqs as $f)
                        @continue(empty($f['question']))
                        <details>
                            <summary>{{ $f['question'] }}</summary>
                            <div class="answer">{{ $f['answer'] ?? '' }}</div>
                        </details>
                    @endforeach
                </section>
            @endif

            @if($post->tags->isNotEmpty())
                <div class="tags">@foreach($post->tags as $t)<a href="{{ route('journal.tag', $t->slug) }}">{{ $t->name }}</a>@endforeach</div>
            @endif

            <div class="author-box">
                @if($post->author?->avatar)
                    <img src="{{ img($post->author->avatar) }}" alt="{{ $post->authorName() }}" style="width:64px;height:64px;border-radius:50%;object-fit:cover">
                @else
                    <span class="initials" aria-hidden="true">{{ mb_substr($post->authorName(), 0, 1) }}</span>
                @endif
                <div>
                    <strong>{{ $post->authorName() }}</strong>
                    <p class="muted" style="margin:4px 0 0;font-size:.95rem">{{ $post->author?->bio ?: 'Written for India Chalk, an experiential luxury DMC in Mumbai and Jaipur.' }}</p>
                </div>
            </div>
        </div>

        <div class="article-aside">
            <div>
                @if($post->destinations->isNotEmpty())
                    <div class="aside-box" style="margin-bottom:20px">
                        <h3>Places in this story</h3>
                        <ul style="list-style:none;padding:0;margin:0;display:grid;gap:8px">
                            @foreach($post->destinations as $d)<li><a class="link" href="{{ $d->url() }}">{{ $d->name }}</a> <span class="muted">{{ $d->region?->name }}</span></li>@endforeach
                        </ul>
                    </div>
                @endif
                @foreach($post->experiences->take(2) as $e)
                    <a class="card" href="{{ $e->url() }}" style="margin-bottom:20px">
                        <div class="card__media"><img src="{{ img($e->hero_image) }}" alt="{{ $e->title }}" loading="lazy"></div>
                        <h3 style="font-size:1.15rem">{{ $e->title }}</h3>
                        <p>Add this to your journey</p>
                    </a>
                @endforeach
                <div class="aside-box" style="background:var(--ink);color:#fff;border-color:var(--ink)">
                    <h3>Want to go?</h3>
                    <p style="font-size:.95rem">Our planners can build this into a private journey.</p>
                    <a class="btn btn--light btn--sm" href="#enquire" data-track="post_sidebar_enquire">Ask a planner</a>
                </div>
            </div>
        </div>
    </div>
</article>

@if($related->isNotEmpty())
<section class="section on-bone">
    <div class="wrap">
        <h2 style="margin-bottom:32px">Keep reading</h2>
        <div class="grid">@foreach($related as $r)@include('partials.post-card', ['post' => $r, 'showExcerpt' => true])@endforeach</div>
    </div>
</section>
@endif

@include('partials.enquire-band', ['title' => 'Turn this story into a journey', 'prefill' => 'I read “'.$post->title.'” and would like to go.'])
@endsection
