@extends('layouts.site')

@section('content')
<section class="page-hero">
    <div class="wrap">
        @include('partials.crumbs')
        <h1>Where we travel</h1>
        <p class="lede">Every place here is one we know on foot, with hosts we trust. Pick a few and we will join them into a journey.</p>
    </div>
</section>

@foreach($regions as $region)
    @if($region->destinations->isNotEmpty())
    <section class="section {{ $loop->even ? 'on-bone' : '' }}" id="{{ $region->slug }}" style="--c: {{ $region->color }}">
        <div class="wrap">
            <div class="section-head">
                <div style="display:flex;gap:16px;align-items:center">
                    <span aria-hidden="true" style="width:28px;height:22px;background:var(--c);transform:rotate(var(--tilt));flex:none"></span>
                    <h2>{{ $region->name }}</h2>
                </div>
                <p class="muted">{{ $region->tagline }}</p>
            </div>
            <div class="grid">
                @foreach($region->destinations as $d)
                    <a class="card" href="{{ $d->url() }}">
                        <div class="card__media"><img src="{{ img($d->hero_image) }}" alt="{{ $d->name }}" loading="lazy" width="600" height="450"></div>
                        <h3>{{ $d->name }}</h3>
                        <p>{{ $d->tagline }}</p>
                        <div class="meta">
                            @if($d->best_time)<span>Best {{ \Illuminate\Support\Str::lcfirst($d->best_time) }}</span>@endif
                            @if($d->experiences_count)<span>{{ $d->experiences_count }} {{ \Illuminate\Support\Str::plural('experience', $d->experiences_count) }}</span>@endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif
@endforeach

@include('partials.enquire-band')
@endsection
