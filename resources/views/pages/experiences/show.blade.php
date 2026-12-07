@extends('layouts.site')

@section('content')
<section class="page-hero page-hero--image">
    <div class="page-hero__bg"><img src="{{ img($experience->hero_image) }}" alt="{{ $experience->title }}" fetchpriority="high"></div>
    <div class="wrap">
        @include('partials.crumbs')
        <h1>{{ $experience->title }}</h1>
        @if($experience->tagline)<p class="lede">{{ $experience->tagline }}</p>@endif
        <dl class="facts">
            @if($experience->destination)<div><dt>Where</dt><dd>{{ $experience->destination->name }}</dd></div>@endif
            @if($experience->duration)<div><dt>Time</dt><dd>{{ $experience->duration }}</dd></div>@endif
            @if($experience->theme)<div><dt>Theme</dt><dd>{{ $experience->theme->name }}</dd></div>@endif
        </dl>
    </div>
</section>

<section class="section">
    <div class="wrap detail">
        <div>
            @if($experience->summary)<p class="lede" style="max-width:52ch">{{ $experience->summary }}</p>@endif

            @if($experience->host_name || $experience->host_role)
                <div class="host-card">
                    @if($experience->host_image)
                        <img src="{{ img($experience->host_image) }}" alt="{{ $experience->host_name }}" loading="lazy">
                    @else
                        <span class="initials" aria-hidden="true">{{ mb_substr($experience->host_name ?: $experience->host_role, 0, 1) }}</span>
                    @endif
                    <div>
                        <span class="muted" style="font-size:.9rem">Your host</span>
                        <h3 style="margin:2px 0 6px">{{ $experience->host_name ?: $experience->host_role }}</h3>
                        @if($experience->host_name && $experience->host_role)<p class="muted" style="font-size:.95rem">{{ $experience->host_role }}</p>@endif
                        @if($experience->host_bio)<p style="margin-top:8px">{{ $experience->host_bio }}</p>@endif
                    </div>
                </div>
            @endif

            @if($experience->highlights)
                <h2>What you will do</h2>
                <ul class="highlights">@foreach($experience->highlights as $h)<li>{{ $h }}</li>@endforeach</ul>
            @endif

            @if($experience->description && plain($experience->description, 400) !== plain($experience->summary, 400))
                <div class="prose">{!! $experience->description !!}</div>
            @endif

            @if($experience->inclusions)
                <h3 style="margin-top:40px">Included</h3>
                <div class="prose" style="font-size:1rem">{!! $experience->inclusions !!}</div>
            @endif

            @if($experience->gallery)
                <div class="gallery">@foreach($experience->gallery as $g)<img src="{{ img($g) }}" alt="{{ $experience->title }}" loading="lazy">@endforeach</div>
            @endif

            @if($journeys->isNotEmpty())
                <h2 style="margin-top:56px">Journeys that pass through {{ $experience->destination?->name }}</h2>
                <div class="grid" style="margin-top:24px">
                    @foreach($journeys as $journey)@include('partials.journey-stamp', ['journey' => $journey])@endforeach
                </div>
            @endif
        </div>

        <div class="aside-card">
            <span class="strip" aria-hidden="true"></span>
            <div class="price">{{ $experience->price_from ? money_from($experience->price_from) : 'Included in tailor-made journeys' }}</div>
            <dl>
                @if($experience->duration)<dt>Time</dt><dd>{{ $experience->duration }}</dd>@endif
                @if($experience->group_size)<dt>Group</dt><dd>{{ $experience->group_size }}</dd>@endif
                @if($experience->best_time_of_day)<dt>Best time</dt><dd>{{ $experience->best_time_of_day }}</dd>@endif
                @if($experience->destination)<dt>Where</dt><dd><a href="{{ $experience->destination->url() }}">{{ $experience->destination->name }}</a></dd>@endif
            </dl>
            <button class="btn btn--light" type="button" data-quote data-quote-kind="experience" data-quote-id="{{ $experience->id }}" data-quote-title="{{ $experience->title }}" data-track="experience_quote">Request a quote</button>
            <a class="btn btn--ghost btn--light" href="{{ route('planner', ['add' => $experience->slug]) }}" data-track="add_experience_to_trip">Add to my trip</a>
        </div>
    </div>
</section>

@if($more->isNotEmpty())
<section class="section on-bone">
    <div class="wrap">
        <h2 style="margin-bottom:32px">You might also like</h2>
        <div class="lgrid lgrid--3">@foreach($more as $experience2)@include('partials.listing-card', ['experience' => $experience2])@endforeach</div>
    </div>
</section>
@endif

@include('partials.enquire-band', ['title' => 'Ask about this experience', 'experienceId' => $experience->id, 'prefill' => 'I would love to include “'.$experience->title.'” in my trip.'])

<div class="sticky-cta" data-sticky-cta>
    <a class="btn btn--sm btn--ghost" href="{{ route('planner', ['add' => $experience->slug]) }}">Add to trip</a>
    <button class="btn btn--sm" type="button" data-quote data-quote-kind="experience" data-quote-id="{{ $experience->id }}" data-quote-title="{{ $experience->title }}">Request a quote</button>
</div>
@endsection
