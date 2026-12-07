@extends('layouts.site')

@section('content')
<section class="page-hero page-hero--compact">
    <div class="wrap">
        @include('partials.crumbs')
        <h1>Signature journeys</h1>
        <p class="lede">Five of our favourite routes, each tested on the ground. Take one as it is, or let us shape it around your dates, interests and pace.</p>
    </div>
</section>

<section class="section listing-section">
    <div class="wrap">
        <nav class="popular" aria-label="Popular searches">
            <span>Popular searches</span>
            <a class="chip {{ $chosen['length'] === ['short'] ? 'is-active' : '' }}" href="{{ route('journeys.index', ['length' => 'short']) }}">Trips under 10 days</a>
            <a class="chip {{ $chosen['for'] ? 'is-active' : '' }}" href="{{ route('journeys.index', ['for' => 'first-time']) }}">Best for first-timers</a>
            <a class="chip {{ $chosen['region'] === ['rajasthan'] ? 'is-active' : '' }}" href="{{ route('journeys.index', ['region' => 'rajasthan']) }}">Rajasthan</a>
            <a class="chip {{ $chosen['region'] === ['south-india'] ? 'is-active' : '' }}" href="{{ route('journeys.index', ['region' => 'south-india']) }}">South India and Kerala</a>
            <a class="chip {{ $chosen['theme'] === ['spiritual-india'] ? 'is-active' : '' }}" href="{{ route('journeys.index', ['theme' => 'spiritual-india']) }}">Spiritual India</a>
        </nav>

        <div class="listing">
            <aside class="filters-panel" id="journey-filters" aria-label="Filter journeys">
                <form method="get" action="{{ route('journeys.index') }}" data-filter-form>
                    <div class="filters-panel__head">
                        <h2>Tailor your search</h2>
                        @if($filterCount)<a href="{{ route('journeys.index') }}">Clear all</a>@endif
                    </div>
                    @if($sort !== 'recommended')<input type="hidden" name="sort" value="{{ $sort }}">@endif
                    @if($chosen['for'])<input type="hidden" name="for" value="first-time">@endif
                    <fieldset>
                        <legend>Journey length</legend>
                        @foreach($lengths as $k => $label)
                            <label><input type="checkbox" name="length[]" value="{{ $k }}" @checked(in_array($k, $chosen['length'], true))> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                    <fieldset>
                        <legend>Region</legend>
                        @foreach($regions as $r)
                            <label><input type="checkbox" name="region[]" value="{{ $r->slug }}" @checked(in_array($r->slug, $chosen['region'], true))> <i class="dot" style="--c: {{ $r->color }}"></i>{{ $r->name }}</label>
                        @endforeach
                    </fieldset>
                    <fieldset>
                        <legend>Interests</legend>
                        @foreach($themes as $t)
                            <label><input type="checkbox" name="theme[]" value="{{ $t->slug }}" @checked(in_array($t->slug, $chosen['theme'], true))> <i class="dot" style="--c: {{ $t->color }}"></i>{{ $t->name }}</label>
                        @endforeach
                    </fieldset>
                    <noscript><button class="btn btn--sm" type="submit">Apply filters</button></noscript>
                </form>
                <div class="filters-panel__cta">
                    <p>Prefer your own route?</p>
                    <a class="btn btn--sm" href="{{ route('planner') }}">Design my own journey</a>
                </div>
            </aside>

            <div class="results">
                <div class="results__bar">
                    <button class="btn btn--sm btn--ghost filters-toggle" type="button" aria-expanded="false" aria-controls="journey-filters" data-filter-toggle>
                        Filters @if($filterCount)<span class="badge">{{ $filterCount }}</span>@endif
                    </button>
                    <p class="results__count"><b>{{ $journeys->count() }}</b> {{ \Illuminate\Support\Str::plural('journey', $journeys->count()) }}</p>
                    <form method="get" class="results__sort">
                        @foreach(['length', 'region', 'theme'] as $k)@foreach($chosen[$k] as $v)<input type="hidden" name="{{ $k }}[]" value="{{ $v }}">@endforeach @endforeach
                        @if($chosen['for'])<input type="hidden" name="for" value="first-time">@endif
                        <label for="j-sort">Sort by</label>
                        <select id="j-sort" name="sort" class="select-inline" onchange="this.form.submit()">
                            <option value="recommended" @selected($sort === 'recommended')>Recommended</option>
                            <option value="shortest" @selected($sort === 'shortest')>Shortest first</option>
                            <option value="longest" @selected($sort === 'longest')>Longest first</option>
                        </select>
                    </form>
                </div>

                @if($journeys->isEmpty())
                    <div class="empty">
                        <p>No signature journey matches those filters. We design most trips from scratch anyway, so tell us what you have in mind.</p>
                        <button class="btn" type="button" data-quote data-quote-context="Journeys: no match for filters">Ask our team</button>
                    </div>
                @else
                    <div class="lgrid">
                        @foreach($journeys as $journey)
                            @include('partials.listing-card', ['journey' => $journey])
                        @endforeach
                        <div class="inline-cta">
                            <h3>None of these quite right?</h3>
                            <p>Pick places and experiences, set the nights, and send it to us. A draft with a clear price comes back within 48 hours.</p>
                            <a class="btn btn--light btn--sm" href="{{ route('planner') }}">Design my own journey</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

@include('partials.enquire-band')
@endsection
