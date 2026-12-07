@extends('layouts.site')

@section('content')
<section class="page-hero {{ $page->hero_image ? 'page-hero--image' : '' }}">
    @if($page->hero_image)<div class="page-hero__bg"><img src="{{ img($page->hero_image) }}" alt=""></div>@endif
    <div class="wrap">
        @include('partials.crumbs')
        <h1>{{ $page->title }}</h1>
        @if($page->intro)<p class="lede">{{ $page->intro }}</p>@endif
    </div>
</section>

<section class="section">
    <div class="wrap manifesto">
        <div class="prose">{!! $body !!}</div>
        <img class="manifesto__mark" src="{{ asset('images/brand/logo-black-400.png') }}" alt="" width="400" height="320" loading="lazy">
    </div>
</section>

<section class="section on-ink">
    <div class="wrap">
        <h2>Two offices, one team</h2>
        <div class="grid" style="margin-top:32px;grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
            <div><h3>Mumbai</h3><p class="muted">{!! nl2br(e(setting('mumbai_address'))) !!}</p></div>
            <div><h3>Jaipur</h3><p class="muted">{!! nl2br(e(setting('jaipur_address') ?: 'Our operations base for Rajasthan.')) !!}</p></div>
        </div>
    </div>
</section>

@include('partials.collective')

@include('partials.partners', ['grouped' => true])

{{-- Named profiles appear only if added in Admin → Team --}}
@if($team->isNotEmpty())
<section class="section" id="team">
    <div class="wrap">
        <h2 style="margin-bottom:40px">The people who plan your trip</h2>
        <div class="grid">
            @foreach($team as $m)
                <div class="card">
                    <div class="card__media" style="aspect-ratio:4/5">
                        @if($m->image)<img src="{{ img($m->image) }}" alt="{{ $m->name }}" loading="lazy">@else<div style="height:100%;display:grid;place-items:center;font-family:var(--display);font-size:4rem;background:var(--bone)">{{ mb_substr($m->name, 0, 1) }}</div>@endif
                    </div>
                    <h3>{{ $m->name }}</h3>
                    <div class="meta"><span>{{ $m->role }}</span>@if($m->city)<span>{{ $m->city }}</span>@endif</div>
                    @if($m->bio)<p>{{ $m->bio }}</p>@endif
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($testimonials->isNotEmpty())
<section class="section on-bone">
    <div class="wrap quotes">
        @foreach($testimonials as $q)
            <figure class="quote"><blockquote>{{ $q->quote }}</blockquote><figcaption><b>{{ $q->name }}</b>{{ $q->country }}</figcaption></figure>
        @endforeach
    </div>
</section>
@endif

@include('partials.enquire-band', ['title' => 'Tell us what you’d love to experience', 'text' => 'Share a few details and we’ll come back within 24 hours with questions, ideas and a first plan.'])
@endsection
