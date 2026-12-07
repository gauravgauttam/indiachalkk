@php
    app(\App\Services\Seo::class)->set('Page not found', 'This page has moved or no longer exists.', null, null, true);
@endphp
@extends('layouts.site')
@section('header_light', '1')

@section('content')
<section class="section" style="padding-top:clamp(140px,16vw,200px)">
    <div class="wrap" style="display:grid;gap:40px;align-items:center;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr))">
        <div>
            <h1>This road isn’t on our map</h1>
            <p class="lede muted">The page may have moved when we rebuilt the site. Search the journal, or head somewhere we know well.</p>
            <form class="search-form" action="{{ route('journal.index') }}" role="search" style="margin:28px 0">
                <label class="sr-only" for="nf-q">Search</label>
                <input id="nf-q" type="search" name="q" value="{{ str_replace(['/', '-'], ['', ' '], request()->path()) }}">
                <button class="btn" type="submit">Search</button>
            </form>
            <div class="filters">
                <a class="chip" href="{{ route('journeys.index') }}">Journeys</a>
                <a class="chip" href="{{ route('experiences.index') }}">Experiences</a>
                <a class="chip" href="{{ route('journal.index') }}">Journal</a>
                <a class="chip" href="{{ route('planner') }}">Plan your trip</a>
            </div>
        </div>
        <div class="stamp stamp--lg" style="--stamp-bg:var(--bone);aspect-ratio:5/4;transform:rotate(var(--tilt))">
            <div class="stamp__inner" style="display:grid;place-items:center;font-family:var(--display);font-size:clamp(4rem,12vw,9rem)">404</div>
        </div>
    </div>
</section>
@endsection
