@extends('layouts.site')

@section('content')
<section class="page-hero page-hero--image">
    <div class="page-hero__bg"><img src="{{ img($destination->hero_image) }}" alt="{{ $destination->name }}" fetchpriority="high"></div>
    <div class="wrap">
        @include('partials.crumbs')
        <h1>{{ $destination->name }}</h1>
        @if($destination->tagline)<p class="lede">{{ $destination->tagline }}</p>@endif
        <dl class="facts">
            @if($destination->region)<div><dt>Region</dt><dd>{{ $destination->region->name }}</dd></div>@endif
            @if($destination->best_time)<div><dt>Best time</dt><dd>{{ $destination->best_time }}</dd></div>@endif
            <div><dt>Suggested stay</dt><dd>{{ $destination->suggested_nights }} {{ \Illuminate\Support\Str::plural('night', $destination->suggested_nights) }}</dd></div>
        </dl>
    </div>
</section>

<section class="section">
    <div class="wrap detail">
        <div>
            @if($destination->summary)<p class="lede" style="max-width:52ch">{{ $destination->summary }}</p>@endif
            @if($destination->description && plain($destination->description, 400) !== plain($destination->summary, 400))
                <div class="prose">{!! $destination->description !!}</div>
            @endif
            @if($destination->gallery)
                <div class="gallery">@foreach($destination->gallery as $g)<img src="{{ img($g) }}" alt="{{ $destination->name }}" loading="lazy">@endforeach</div>
            @endif
        </div>
        <div class="aside-card" style="--c: {{ $destination->color() }}">
            <span class="strip" aria-hidden="true" style="background:var(--c)"></span>
            <div class="price">Include {{ $destination->name }} in your trip</div>
            <p class="muted" style="margin:0;font-size:.95rem">Add it in the trip builder with the experiences you like, or ask us how it fits with the rest of India.</p>
            <button class="btn btn--light" type="button" data-quote data-quote-kind="destination" data-quote-title="{{ $destination->name }}">Request a quote</button>
            <a class="btn btn--ghost btn--light" href="{{ route('planner') }}">Open the trip builder</a>
        </div>
    </div>
</section>

@if($experiences->isNotEmpty())
<section class="section on-bone">
    <div class="wrap">
        <h2 style="margin-bottom:32px">Experiences in {{ $destination->name }}</h2>
        <div class="lgrid lgrid--3">@foreach($experiences as $experience)@include('partials.listing-card', ['experience' => $experience])@endforeach</div>
    </div>
</section>
@endif

@if($journeys->isNotEmpty())
<section class="section">
    <div class="wrap">
        <h2 style="margin-bottom:32px">Journeys through {{ $destination->name }}</h2>
        <div class="grid">@foreach($journeys as $journey)@include('partials.journey-stamp', ['journey' => $journey])@endforeach</div>
    </div>
</section>
@endif

@if($posts->isNotEmpty())
<section class="section {{ $journeys->isNotEmpty() ? 'on-bone' : '' }}">
    <div class="wrap">
        <h2 style="margin-bottom:32px">Read about {{ $destination->name }}</h2>
        <div class="grid">@foreach($posts as $post)@include('partials.post-card', ['post' => $post])@endforeach</div>
    </div>
</section>
@endif

@if($nearby->isNotEmpty())
<section class="section--tight">
    <div class="wrap">
        <h2 style="font-size:var(--fs-3)">Nearby in {{ $destination->region?->name }}</h2>
        <div class="filters">@foreach($nearby as $n)<a class="chip" style="--c: {{ $n->color() }}" href="{{ $n->url() }}"><i></i>{{ $n->name }}</a>@endforeach</div>
    </div>
</section>
@endif

@include('partials.enquire-band', ['title' => 'Plan '.$destination->name.' with us', 'prefill' => 'I would like to include '.$destination->name.'.'])
@endsection
