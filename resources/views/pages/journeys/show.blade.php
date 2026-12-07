@extends('layouts.site')

@section('content')
<section class="page-hero page-hero--image">
    <div class="page-hero__bg"><img src="{{ img($journey->hero_image) }}" alt="{{ $journey->title }}" fetchpriority="high"></div>
    <div class="wrap">
        @include('partials.crumbs')
        <h1>{{ $journey->title }}</h1>
        @if($journey->tagline)<p class="lede" style="max-width:46ch">{{ $journey->tagline }}</p>@endif
        <div class="hero__ctas" style="margin-top:24px">
            <button class="btn btn--light" type="button" data-quote data-quote-kind="journey" data-quote-id="{{ $journey->id }}" data-quote-title="{{ $journey->title }}" data-track="journey_hero_quote">Request a quote</button>
            <a class="btn btn--ghost btn--light" href="{{ route('planner', ['from' => $journey->slug]) }}">Customise it yourself</a>
        </div>
    </div>
</section>

<nav class="section-tabs" aria-label="On this page">
    <div class="wrap section-tabs__row">
        <a href="#overview" data-section-tab>Overview</a>
        <a href="#days" data-section-tab>Day by day</a>
        <a href="#included" data-section-tab>What’s included</a>
        @if($enhance->isNotEmpty())<a href="#enhance" data-section-tab>Enhance your journey</a>@endif
        @if($others->isNotEmpty())<a href="#similar" data-section-tab>Similar journeys</a>@endif
        <button class="btn btn--sm" type="button" data-quote data-quote-kind="journey" data-quote-id="{{ $journey->id }}" data-quote-title="{{ $journey->title }}">Request a quote</button>
    </div>
</nav>

<section class="section">
    <div class="wrap detail">
        <div id="overview">
            <h2 class="sr-only">At a glance</h2>
            <dl class="glance">
                <div><dt>Duration</dt><dd>{{ $journey->days_count() }} days / {{ $journey->nights }} nights</dd></div>
                @if($journey->route)<div><dt>Route</dt><dd>{{ $journey->route }}</dd></div>@endif
                @if($journey->best_season)<div><dt>Best time</dt><dd>{{ $journey->best_season }}</dd></div>@endif
                @if($journey->travel_style)<div><dt>Travel style</dt><dd>{{ $journey->travel_style }}</dd></div>@endif
                @if($journey->ideal_for)<div><dt>Ideal for</dt><dd>{{ $journey->ideal_for }}</dd></div>@endif
            </dl>

            @if($journey->overview)
                <h2>Overview</h2>
                <div class="prose" style="margin-bottom:48px">{!! $journey->overview !!}</div>
            @elseif($journey->summary)
                <p class="lede" style="max-width:52ch;margin-bottom:40px">{{ $journey->summary }}</p>
            @endif

            @if($journey->highlights)
                <h2>Highlights</h2>
                <ul class="highlights">@foreach($journey->highlights as $h)<li>{{ $h }}</li>@endforeach</ul>
            @endif

            @if($stops->isNotEmpty())
                <h2 style="margin-top:24px" id="days">Day by day</h2>
                <ol class="timeline" style="margin-top:32px">
                    @php $prevDest = null; @endphp
                    @foreach($stops as $s)
                        @php
                            $showImg = $s['destination']?->hero_image && $s['destination']->id !== $prevDest;
                            $prevDest = $s['destination']?->id;
                        @endphp
                        <li class="stop" style="--c: {{ $s['destination']?->color() ?? '#1C1B17' }}">
                            <span class="stop__dot" aria-hidden="true">{{ $s['day_from'] }}</span>
                            <div>
                                <span class="stop__days">{{ $s['day_from'] === $s['day_to'] ? 'Day '.$s['day_from'] : 'Days '.$s['day_from'].'–'.$s['day_to'] }}</span>
                                <h3>{{ $s['title'] ?? $s['destination']?->name }}</h3>
                                <div class="stop__body {{ $showImg ? 'has-image' : '' }}">
                                    <div>
                                        <div class="prose" style="font-size:1.05rem">{!! $s['body'] ?? '' !!}</div>
                                        <div class="stop__meta">
                                            @if(!empty($s['stay']))<span>Overnight: @if($s['destination'] && $s['stay'] === $s['destination']->name)<a href="{{ $s['destination']->url() }}">{{ $s['stay'] }}</a>@else{{ $s['stay'] }}@endif</span>@endif
                                            @if(!empty($s['meals']))<span>Meals: {{ $s['meals'] }}</span>@endif
                                        </div>
                                        @if($s['experiences']->isNotEmpty())
                                            <div class="exp-chips">@foreach($s['experiences'] as $e)<a href="{{ $e->url() }}">{{ $e->title }}</a>@endforeach</div>
                                        @endif
                                    </div>
                                    @if($showImg)
                                        <img src="{{ img($s['destination']->hero_image) }}" alt="{{ $s['destination']->name }}" loading="lazy" width="400" height="300">
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif

            @if($journey->inclusions || $journey->exclusions)
                <div class="grid" id="included" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr));margin-top:24px">
                    @if($journey->inclusions)<div><h3>Included</h3><div class="prose" style="font-size:1rem">{!! $journey->inclusions !!}</div></div>@endif
                    @if($journey->exclusions)<div><h3>Not included</h3><div class="prose" style="font-size:1rem">{!! $journey->exclusions !!}</div></div>@endif
                </div>
            @endif

            <div class="price-band">
                <h3>Price</h3>
                <p>{{ $journey->price_from ? 'From US$'.number_format($journey->price_from).' per person, based on 2 travellers sharing.' : 'Priced to your dates, hotels and group size. Ask us for a quote; we reply within 24 hours.' }}@if($journey->price_note) {{ $journey->price_note }}@endif</p>
            </div>

            @if($journey->good_to_know)
                <h2 style="margin-top:48px">Good to know</h2>
                <ul class="highlights">@foreach($journey->good_to_know as $g)<li>{{ $g }}</li>@endforeach</ul>
            @endif

            @if($journey->make_it_yours)
                <h2 style="margin-top:24px">Make it yours</h2>
                <div class="exp-chips" style="margin-bottom:24px">@foreach($journey->make_it_yours as $m)<span class="idea">{{ $m }}</span>@endforeach</div>
                <a class="btn" href="{{ route('planner', ['from' => $journey->slug]) }}" data-track="customise_journey">Customise this journey</a>
            @endif

            @if($journey->gallery)
                <div class="gallery">@foreach($journey->gallery as $g)<img src="{{ img($g) }}" alt="{{ $journey->title }}" loading="lazy">@endforeach</div>
            @endif
        </div>

        <div class="aside-card">
            <span class="strip" aria-hidden="true"></span>
            <div class="price">{{ $journey->price_from ? 'From US$'.number_format($journey->price_from).' pp' : 'Price on request' }}</div>
            <dl>
                <dt>Length</dt><dd>{{ $journey->days_count() }} days / {{ $journey->nights }} nights</dd>
                @if($journey->best_season)<dt>Best time</dt><dd>{{ $journey->best_season }}</dd>@endif
                <dt>Style</dt><dd>Private, tailor-made</dd>
                <dt>Guides</dt><dd>English; Italian on request</dd>
            </dl>
            <button class="btn btn--light" type="button" data-quote data-quote-kind="journey" data-quote-id="{{ $journey->id }}" data-quote-title="{{ $journey->title }}" data-track="plan_this_journey">Plan this journey</button>
            <a class="btn btn--ghost btn--light" href="{{ route('planner', ['from' => $journey->slug]) }}">Customise it yourself</a>
            <p class="muted" style="font-size:.85rem;margin:0">Every day, hotel and experience can be changed. Reply within 24 hours.</p>
        </div>
    </div>
</section>

@if($enhance->isNotEmpty())
<section class="section on-bone" id="enhance">
    <div class="wrap">
        <div class="section-head">
            <h2>Enhance your journey</h2>
            <p class="muted">Hosted experiences in the places this journey visits. Ask us to add any of them to your days.</p>
        </div>
        <div class="lgrid lgrid--3">@foreach($enhance as $experience)@include('partials.listing-card', ['experience' => $experience])@endforeach</div>
    </div>
</section>
@endif

@if($others->isNotEmpty())
<section class="section" id="similar">
    <div class="wrap">
        <h2 style="margin-bottom:32px">Similar journeys</h2>
        <div class="lgrid lgrid--3">
            @foreach($others as $journey2)@include('partials.listing-card', ['journey' => $journey2])@endforeach
        </div>
        <p style="margin-top:32px"><a class="link" href="{{ route('journeys.index') }}">View all journeys</a></p>
    </div>
</section>
@endif

@include('partials.enquire-band', ['title' => 'Plan '.$journey->title, 'itineraryId' => $journey->id, 'prefill' => 'I am interested in '.$journey->title.'.'])

<div class="sticky-cta" data-sticky-cta>
    <a class="btn btn--sm btn--ghost" href="{{ route('planner', ['from' => $journey->slug]) }}">Customise</a>
    <button class="btn btn--sm" type="button" data-quote data-quote-kind="journey" data-quote-id="{{ $journey->id }}" data-quote-title="{{ $journey->title }}">Request a quote</button>
</div>
@endsection
