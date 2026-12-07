@php
    $wa = preg_replace('/\D/', '', setting('whatsapp', ''));
    $popular = [
        ['Trips under 10 days', route('journeys.index', ['length' => 'short'])],
        ['Best for first-timers', route('journeys.index', ['for' => 'first-time'])],
        ['Rajasthan journeys', route('journeys.index', ['region' => 'rajasthan'])],
        ['South India and Kerala', route('journeys.index', ['region' => 'south-india'])],
        ['Hosted day experiences', route('experiences.index')],
    ];
@endphp

{{-- Slim contact bar: every way to reach the team, on every page --}}
<aside class="contact-bar" data-contact-bar aria-label="Contact our team">
    <div class="wrap contact-bar__row">
        <span class="contact-bar__lead">Talk to our team in India</span>
        <a href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone', '')) }}">{{ setting('phone') }}</a>
        @if($wa)<a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Hello India Chalk, I’d like help planning a trip to India.') }}" target="_blank" rel="noopener" data-track="contactbar_whatsapp">Chat on WhatsApp</a>@endif
        <a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a>
        <a href="{{ url('travel-partners') }}">For travel partners</a>
        @if(setting('tripadvisor_url'))<a href="{{ setting('tripadvisor_url') }}" target="_blank" rel="noopener">Read our reviews</a>@endif
    </div>
</aside>

<header class="site-header {{ $light ? 'site-header--light is-solid' : '' }}" data-header>
    <div class="wrap header-bar">
        <a class="brand" href="{{ route('home') }}" aria-label="India Chalk home">
            <img class="logo-black" src="{{ asset('images/brand/logo-black-400.png') }}" alt="India Chalk" width="400" height="320">
            <img class="logo-white" src="{{ asset('images/brand/logo-white-400.png') }}" alt="" width="400" height="320">
        </a>
        <nav class="nav" aria-label="Main">
            <div class="nav-item" data-mega>
                <button type="button" aria-expanded="false" @if(request()->is('journeys*')) aria-current="page" @endif>Journeys</button>
                <div class="mega">
                    <div class="mega__col">
                        <p class="mega__h">Signature journeys</p>
                        <ul>
                            @foreach($navJourneys as $j)<li><a href="{{ $j->url() }}">{{ $j->title }} <span>{{ $j->days_count() }} days</span></a></li>@endforeach
                        </ul>
                        <a class="mega__all" href="{{ route('journeys.index') }}">All journeys</a>
                    </div>
                    <div class="mega__col">
                        <p class="mega__h">Popular searches</p>
                        <ul>@foreach($popular as [$label, $href])<li><a href="{{ $href }}">{{ $label }}</a></li>@endforeach</ul>
                    </div>
                    <div class="mega__col mega__cta">
                        <p class="mega__h">Your own route</p>
                        <p>Pick places and experiences, set the nights, and send it to us. A draft with a clear price comes back within 48 hours.</p>
                        <a class="btn btn--sm" href="{{ route('planner') }}">Design my own journey</a>
                    </div>
                </div>
            </div>
            <div class="nav-item" data-mega>
                <button type="button" aria-expanded="false" @if(request()->is('experiences*')) aria-current="page" @endif>Experiences</button>
                <div class="mega">
                    <div class="mega__col">
                        <p class="mega__h">By interest</p>
                        <ul>@foreach($navThemes as $t)<li><a href="{{ route('experiences.theme', $t->slug) }}"><i class="dot" style="--c: {{ $t->color }}"></i>{{ $t->name }}</a></li>@endforeach</ul>
                        <a class="mega__all" href="{{ route('experiences.index') }}">All experiences</a>
                    </div>
                    <div class="mega__col">
                        <p class="mega__h">By region</p>
                        <ul>@foreach($navRegions as $r)<li><a href="{{ route('experiences.index', ['region' => [$r->slug]]) }}">{{ $r->name }}</a></li>@endforeach</ul>
                    </div>
                    <div class="mega__col mega__cta">
                        <p class="mega__h">Something specific?</p>
                        <p>A textile route, a cooking week, a festival. Tell us and we’ll find the right host.</p>
                        <button class="btn btn--sm" type="button" data-quote data-quote-context="Menu: Experiences">Ask our team</button>
                    </div>
                </div>
            </div>
            <div class="nav-item" data-mega>
                <button type="button" aria-expanded="false" @if(request()->is('destinations*')) aria-current="page" @endif>Destinations</button>
                <div class="mega mega--wide">
                    @foreach($navRegions as $r)
                        <div class="mega__col">
                            <p class="mega__h"><i class="dot" style="--c: {{ $r->color }}"></i>{{ $r->name }}</p>
                            <ul>@foreach($r->destinations->take(7) as $d)<li><a href="{{ $d->url() }}">{{ $d->name }}</a></li>@endforeach</ul>
                        </div>
                    @endforeach
                    <a class="mega__all" href="{{ route('destinations.index') }}" style="grid-column:1/-1">All destinations</a>
                </div>
            </div>
            <a href="{{ url('about-us') }}" @if(request()->is('about-us')) aria-current="page" @endif>About</a>
            <a href="{{ route('journal.index') }}" @if(request()->is('journal*')) aria-current="page" @endif>Journal</a>
        </nav>
        <div class="header-actions">
            <a class="btn btn--sm" href="{{ route('planner') }}" data-track="cta_header_plan">Plan my trip</a>
            <button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-nav" data-menu-open><span></span></button>
        </div>
    </div>
</header>

<div class="mobile-nav" id="mobile-nav" aria-hidden="true" data-menu>
    <div class="mobile-nav__top">
        <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/brand/logo-white-400.png') }}" alt="India Chalk" width="400" height="320"></a>
        <button class="close-x" type="button" aria-label="Close menu" data-menu-close>&times;</button>
    </div>
    <nav aria-label="Mobile">
        <a href="{{ route('journeys.index') }}">Journeys</a>
        <a href="{{ route('experiences.index') }}">Experiences</a>
        <a href="{{ route('destinations.index') }}">Destinations</a>
        <a href="{{ url('about-us') }}">About</a>
        <a href="{{ route('journal.index') }}">Journal</a>
        <a href="{{ route('planner') }}">Plan my trip</a>
    </nav>
    <div class="mobile-nav__chips">
        @foreach($popular as [$label, $href])<a href="{{ $href }}">{{ $label }}</a>@endforeach
    </div>
    <div class="mobile-nav__foot">
        @if($wa)<a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">Chat on WhatsApp</a>@endif
        <a href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone', '')) }}">{{ setting('phone') }}</a>
        <a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a>
        <span>Mumbai | Jaipur</span>
    </div>
</div>
