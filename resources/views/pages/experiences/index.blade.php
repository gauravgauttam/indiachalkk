@extends('layouts.site')

@section('content')
<section class="page-hero page-hero--compact">
    <div class="wrap">
        @include('partials.crumbs')
        @if($theme)
            <h1>{{ $theme->name }}</h1>
            <p class="lede">{{ $theme->tagline }}. {{ $experiences->count() }} hosted {{ \Illuminate\Support\Str::plural('experience', $experiences->count()) }} across India, each one ready to add to a private journey.</p>
        @else
            <h1>Experiences across India</h1>
            <p class="lede">Hands in the dye vat, a seat at a family table, a tiger at dawn. Every experience is led by someone we know, and each one can be added to your journey.</p>
        @endif
    </div>
</section>

<section class="section listing-section">
    <div class="wrap listing">
        {{-- Filters --}}
        <aside class="filters-panel" id="exp-filters" aria-label="Filter experiences">
            <form method="get" action="{{ $theme ? route('experiences.theme', $theme->slug) : route('experiences.index') }}" data-filter-form>
                <div class="filters-panel__head">
                    <h2>Tailor your search</h2>
                    @if($filterCount)<a href="{{ $theme ? route('experiences.theme', $theme->slug) : route('experiences.index') }}">Clear all</a>@endif
                </div>
                @if($sort !== 'recommended')<input type="hidden" name="sort" value="{{ $sort }}">@endif

                @if(! $theme)
                    <fieldset>
                        <legend>Interests</legend>
                        @foreach($themes as $t)
                            <label><input type="checkbox" name="theme[]" value="{{ $t->slug }}" @checked(in_array($t->slug, $chosen['theme'], true))> <i class="dot" style="--c: {{ $t->color }}"></i>{{ $t->name }} <span>{{ $t->experiences_count }}</span></label>
                        @endforeach
                    </fieldset>
                @else
                    <fieldset>
                        <legend>Other interests</legend>
                        @foreach($otherThemes as $t)
                            <a class="filter-link" href="{{ route('experiences.theme', $t->slug) }}"><i class="dot" style="--c: {{ $t->color }}"></i>{{ $t->name }}</a>
                        @endforeach
                        <a class="filter-link" href="{{ route('experiences.index') }}">All experiences</a>
                    </fieldset>
                @endif

                <fieldset>
                    <legend>Region</legend>
                    @foreach($regions as $r)
                        <label><input type="checkbox" name="region[]" value="{{ $r->slug }}" @checked(in_array($r->slug, $chosen['region'], true))> <i class="dot" style="--c: {{ $r->color }}"></i>{{ $r->name }}</label>
                    @endforeach
                </fieldset>

                <fieldset>
                    <legend>City</legend>
                    <div class="filter-scroll">
                        @foreach($destinations as $d)
                            <label><input type="checkbox" name="destination[]" value="{{ $d->slug }}" @checked(in_array($d->slug, $chosen['destination'], true))> {{ $d->name }}</label>
                        @endforeach
                    </div>
                </fieldset>
                <noscript><button class="btn btn--sm" type="submit">Apply filters</button></noscript>
            </form>

            <div class="filters-panel__cta">
                <p>Can’t find what you’re looking for?</p>
                <button class="btn btn--sm" type="button" data-quote data-quote-context="Experiences: custom request">Ask our team</button>
            </div>
        </aside>

        {{-- Results --}}
        <div class="results">
            <div class="results__bar">
                <button class="btn btn--sm btn--ghost filters-toggle" type="button" aria-expanded="false" aria-controls="exp-filters" data-filter-toggle>
                    Filters @if($filterCount)<span class="badge">{{ $filterCount }}</span>@endif
                </button>
                <p class="results__count"><b>{{ $experiences->count() }}</b> {{ \Illuminate\Support\Str::plural('experience', $experiences->count()) }}</p>
                <form method="get" class="results__sort">
                    @foreach(['theme', 'region', 'destination'] as $k)
                        @if(! ($theme && $k === 'theme'))
                            @foreach($chosen[$k] as $v)<input type="hidden" name="{{ $k }}[]" value="{{ $v }}">@endforeach
                        @endif
                    @endforeach
                    <label for="exp-sort">Sort by</label>
                    <select id="exp-sort" name="sort" class="select-inline" onchange="this.form.submit()">
                        <option value="recommended" @selected($sort === 'recommended')>Recommended</option>
                        <option value="az" @selected($sort === 'az')>A to Z</option>
                        <option value="za" @selected($sort === 'za')>Z to A</option>
                        <option value="newest" @selected($sort === 'newest')>Newest</option>
                    </select>
                </form>
            </div>

            @if($experiences->isEmpty())
                <div class="empty">
                    <p>Nothing matches those filters yet. Tell us what you’d love to do and we’ll find the right host.</p>
                    <button class="btn" type="button" data-quote data-quote-context="Experiences: no match for filters">Ask our team</button>
                </div>
            @else
                <div class="lgrid">
                    @foreach($experiences as $experience)
                        @include('partials.listing-card', ['experience' => $experience])
                        @if($loop->iteration === 6 && $experiences->count() > 8)
                            <div class="inline-cta">
                                <h3>Want these woven into one trip?</h3>
                                <p>Pick a few you like and we’ll build a private journey around them, with hotels, car and guide.</p>
                                <a class="btn btn--light btn--sm" href="{{ route('planner') }}">Design my own journey</a>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

@if($theme && ($journeys ?? collect())->isNotEmpty())
<section class="section on-bone">
    <div class="wrap">
        <div class="section-head">
            <h2>Journeys with {{ \Illuminate\Support\Str::lower($theme->name) }}</h2>
            <p class="muted">Signature journeys that include experiences from this interest. Each one can be changed day by day.</p>
        </div>
        <div class="lgrid lgrid--3">@foreach($journeys as $journey)@include('partials.listing-card', ['journey' => $journey])@endforeach</div>
    </div>
</section>
@endif

@include('partials.enquire-band', $theme ? ['title' => 'Plan a trip around '.\Illuminate\Support\Str::lower($theme->name), 'prefill' => 'I’m interested in '.\Illuminate\Support\Str::lower($theme->name).'.'] : [])
@endsection
