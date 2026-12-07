@extends('layouts.site')
@section('header_light', '1')

@section('content')
<section class="page-hero page-hero--paper">
    <div class="wrap">
        @include('partials.crumbs')
        @if($category ?? null)
            <h1>{{ $category->name }}</h1>
            @if($category->description)<p class="lede">{{ $category->description }}</p>@endif
        @elseif($tag ?? null)
            <h1>Stories about {{ $tag->name }}</h1>
        @elseif($q)
            <h1>Stories matching “{{ $q }}”</h1>
        @else
            <h1>The journal</h1>
            <p class="lede">Living crafts, hidden valleys, festivals and the people who keep them going — written by our team and our travellers since 2019.</p>
        @endif
        <form class="search-form" role="search" action="{{ route('journal.index') }}" style="margin-top:28px">
            <label class="sr-only" for="j-q">Search the journal</label>
            <input id="j-q" type="search" name="q" value="{{ $q }}" placeholder="Search places, crafts, festivals">
            <button class="btn" type="submit">Search</button>
        </form>
    </div>
</section>

<section class="section--tight" style="padding-top:0">
    <div class="wrap">
        <nav class="filters" aria-label="Journal categories">
            <a class="chip {{ !($category ?? null) && !$q ? 'is-active' : '' }}" href="{{ route('journal.index') }}">All stories</a>
            @foreach($categories->where('posts_count', '>', 0) as $c)
                <a class="chip {{ ($category ?? null)?->id === $c->id ? 'is-active' : '' }}" href="{{ $c->url() }}">{{ $c->name }} <span class="muted">{{ $c->posts_count }}</span></a>
            @endforeach
        </nav>

        @if($posts->isEmpty())
            <div class="empty">
                <p>No stories found{{ $q ? ' for “'.$q.'”' : '' }}. Try a place name like Jaipur or a craft like block printing.</p>
                <a class="btn" href="{{ route('journal.index') }}">See all stories</a>
            </div>
        @else
            <div class="grid">
                <h2 class="sr-only">Stories</h2>
                @if($featured)
                    @include('partials.post-card', ['post' => $featured, 'feature' => true])
                @endif
                @foreach($posts as $post)
                    @continue($featured && $post->id === $featured->id)
                    @include('partials.post-card', ['post' => $post, 'showExcerpt' => true])
                @endforeach
            </div>
            {{ $posts->links() }}
        @endif
    </div>
</section>

<section class="section on-ink">
    <div class="wrap teaser">
        <div>
            <h2>Read something you want to see?</h2>
            <p class="lede muted">Every story here can become a day in your journey. Tell us which one caught you.</p>
        </div>
        <div><a class="btn btn--light" href="{{ route('planner') }}">Start planning</a></div>
    </div>
</section>
@endsection
