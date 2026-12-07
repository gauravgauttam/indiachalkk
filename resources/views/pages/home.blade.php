@extends('layouts.site')

@section('content')
{{-- 2. Hero --}}
<section class="hero" data-hero>
    <div class="hero__stamp stamp stamp--lg" data-hero-stamp>
        <div class="stamp__inner">
            @if(setting('home_hero_video'))
                <video class="hero__media" autoplay muted loop playsinline preload="metadata" @if(setting('home_hero_image')) poster="{{ img(setting('home_hero_image')) }}" @endif>
                    <source src="{{ setting('home_hero_video') }}" type="video/mp4">
                </video>
            @elseif(setting('home_hero_image'))
                <img class="hero__media" src="{{ img(setting('home_hero_image')) }}" alt="{{ setting('home_hero_alt', 'Travellers with an artisan in India') }}" width="1600" height="1280" fetchpriority="high">
            @else
                {{-- Until a real hero photo is uploaded: the brand's colourful stamp treatment --}}
                <div class="hero__fallback" aria-hidden="true"><img src="{{ asset('images/brand/logo-white-400.png') }}" alt=""></div>
            @endif
        </div>
    </div>
    @include('partials.postmark')
    <div class="wrap hero__grid">
        <h1 class="hero__title">{{ setting('home_hero_title', 'India, up close.') }}</h1>
        <p class="hero__text">{{ setting('home_hero_text') }}</p>
        <div class="hero__ctas">
            <a class="btn btn--light" href="#journeys" data-track="cta_hero_journeys">Explore our journeys</a>
            <a class="btn btn--ghost btn--light" href="#enquire" data-track="cta_hero_plan">Plan a trip with us</a>
        </div>
        <p class="hero__note">{{ setting('home_hero_note', 'Tailor-made for you. Reply within 24 hours.') }}</p>
    </div>
    <span class="scroll-cue" aria-hidden="true"></span>
</section>

{{-- 3. Trust bar --}}
<div class="wrap">
    <ul class="trust" aria-label="Why travellers trust us">
        @foreach(array_filter(preg_split('/\r\n|\n/', (string) setting('home_trust_points'))) as $point)
            <li>{{ $point }}</li>
        @endforeach
    </ul>
</div>

{{-- 4. Why India Chalk --}}
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2>Why travel with India Chalk</h2>
            <p class="muted">India rewards travellers who go slowly and go with someone who knows it. That’s what we do.</p>
        </div>
        <div class="reasons">
            <div><h3>We live here.</h3><p>You plan with the people who run your trip, not a call centre abroad. Our team knows the roads, the seasons, the festivals and the families we work with.</p></div>
            <div><h3>Experiences, not checklists.</h3><p>Learn block printing from a master craftsman, cook with a family in their home, spend a night in a village. We include the moments most tours drive past.</p></div>
            <div><h3>Comfort you can count on.</h3><p>Hand-picked heritage hotels and homestays, clean and safe, with private transfers and a pace that leaves time to breathe.</p></div>
            <div><h3>Always looked after.</h3><p>From airport pickup to departure, one person knows your trip and is a WhatsApp message away, day or night.</p></div>
        </div>
        <div class="manifesto" style="margin-top:clamp(56px,7vw,96px)">
            <p>{{ setting('home_manifesto') }}</p>
            <img class="manifesto__mark" src="{{ asset('images/brand/logo-black-400.png') }}" alt="" width="400" height="320" loading="lazy">
        </div>
    </div>
</section>

{{-- 5. Signature journeys --}}
@if($classics->isNotEmpty())
<section class="section on-bone" id="journeys">
    <div class="wrap">
        <div class="section-head">
            <h2>Signature journeys</h2>
            <p class="muted">Five of our favourite routes. Take one as it is, or let us shape it around your dates, interests and pace.</p>
        </div>
        <nav class="popular" aria-label="Popular searches">
            <span>Popular searches</span>
            <a class="chip" href="{{ route('journeys.index', ['length' => 'short']) }}">Trips under 10 days</a>
            <a class="chip" href="{{ route('journeys.index', ['for' => 'first-time']) }}">Best for first-timers</a>
            <a class="chip" href="{{ route('journeys.index', ['region' => 'rajasthan']) }}">Rajasthan</a>
            <a class="chip" href="{{ route('journeys.index', ['region' => 'south-india']) }}">South India and Kerala</a>
        </nav>
        <div class="sheet" tabindex="0" aria-label="Signature journeys, scroll sideways">
            @foreach($classics as $journey)
                <div class="sheet-item">
                    @include('partials.journey-stamp', ['journey' => $journey])
                    <div class="sheet-item__actions">
                        <button class="text-link" type="button" data-quote data-quote-kind="journey" data-quote-id="{{ $journey->id }}" data-quote-title="{{ $journey->title }}">Request quote</button>
                        <a class="text-link" href="{{ $journey->url() }}">View trip</a>
                    </div>
                </div>
            @endforeach
        </div>
        <div style="display:flex;gap:12px;flex-wrap:wrap">
            <a class="btn" href="{{ route('planner') }}" data-track="cta_design_own">Design my own journey</a>
            <a class="btn btn--ghost" href="{{ route('journeys.index') }}">View all journeys</a>
        </div>
    </div>
</section>
@endif

{{-- 6. Experiences by theme --}}
@if($themes->isNotEmpty())
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2>Travel India your way</h2>
            <p class="muted">Start with what you love. We’ll build the journey around it.</p>
        </div>
        <div class="themes">
            @foreach($themes as $t)
                <a class="theme-tile" href="{{ route('experiences.theme', $t->slug) }}" style="--c: {{ $t->color }}" @if(in_array(strtoupper($t->color), ['#B0CB1F', '#D39F4C'])) data-light @endif>
                    @if($t->experiences_count)<span class="count">{{ $t->experiences_count }} {{ \Illuminate\Support\Str::plural('experience', $t->experiences_count) }}</span>@endif
                    <h3>{{ $t->name }}</h3>
                    <p>{{ $t->tagline }}</p>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 7. How it works (a real sequence) --}}
<section class="section on-ink">
    <div class="wrap">
        <div class="section-head">
            <h2>From first message to first chai</h2>
        </div>
        <ol class="process">
            <li><h3>Tell us your idea.</h3><p>Dates, interests, travel style. A rough idea is enough.</p></li>
            <li><h3>Get your draft itinerary.</h3><p>{{ setting('home_draft_promise', 'Within 48 hours, a day-by-day plan with hotels and a clear price.') }}</p></li>
            <li><h3>Shape it together.</h3><p>We refine it with you by email, call or WhatsApp until it feels right.</p></li>
            <li><h3>Arrive and enjoy.</h3><p>We meet you at the airport and stay in touch every day of your trip.</p></li>
        </ol>
        <p style="margin-top:40px"><a class="btn btn--light" href="#enquire">Start planning</a></p>
    </div>
</section>

{{-- 7b. The team behind the journeys (no names) --}}
@include('partials.collective', ['compact' => true])

{{-- 8. Travel with confidence --}}
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2>Travel with confidence</h2>
            <p class="muted">First time in India? These are the questions we hear most, and how we handle them.</p>
        </div>
        <ul class="confidence">
            <li><b>Safety</b>Private vehicles with experienced drivers, licensed guides, and stays we’ve visited ourselves. Solo women travellers are welcome, and we plan with that in mind.</li>
            <li><b>Health and comfort</b>Trusted restaurants, bottled water in your car, sensible pacing, and help finding a doctor if you ever need one.</li>
            <li><b>Visas</b>Most nationalities can apply for an Indian e-Visa online. We’ll send you the official link and a simple checklist.</li>
            <li><b>Clear pricing</b>One all-inclusive quote, with no hidden extras. You’ll know exactly what’s included.</li>
            <li><b>Flexible changes</b>Plans change. Our booking terms are clear and fair, and we’ll always help you rearrange.</li>
        </ul>
        <a class="link" href="{{ url('faq') }}">Read our full travel FAQ</a>
    </div>
</section>

{{-- 9. What travellers say (appears once real reviews are added) --}}
@if($testimonials->isNotEmpty())
<section class="section on-bone">
    <div class="wrap">
        <h2 style="margin-bottom:48px">What our travellers say</h2>
        <div class="quotes">
            @foreach($testimonials as $q)
                <figure class="quote">
                    <blockquote>{{ $q->quote }}</blockquote>
                    <figcaption><b>{{ $q->name }}</b>{{ collect([$q->country, $q->trip])->filter()->implode(', ') }}</figcaption>
                </figure>
            @endforeach
        </div>
        @if(setting('tripadvisor_url'))<p style="margin-top:32px"><a class="link" href="{{ setting('tripadvisor_url') }}" target="_blank" rel="noopener">Read more reviews</a></p>@endif
    </div>
</section>
@endif

{{-- 10. Stories from the road --}}
@if($posts->isNotEmpty())
<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2>Stories from the road</h2>
            <p class="muted">Notes, guides and stories from our travellers and team.</p>
        </div>
        <div class="grid">
            @foreach($posts as $post)
                @include('partials.post-card', ['post' => $post, 'showExcerpt' => true])
            @endforeach
        </div>
        <p style="margin-top:40px"><a class="btn btn--ghost" href="{{ route('journal.index') }}">Read the journal</a></p>
    </div>
</section>
@endif

{{-- 11. Recognition & partners: logos you are allowed to use, each linking to its proof --}}
@include('partials.partners', ['affiliations' => $affiliations->where('show_on_home', true)->values()])

{{-- 12. Final call to action --}}
@include('partials.enquire-band', ['home' => true])
@endsection
