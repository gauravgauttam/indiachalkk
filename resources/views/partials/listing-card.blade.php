{{-- Listing card with two actions: Request quote (opens the quote form for this item) and View.
     Pass either $experience or $journey. --}}
@if(isset($journey))
    @php
        $regions = $journey->stops()->pluck('destination')->filter()->pluck('region')->filter()->unique('id');
    @endphp
    <article class="lcard">
        <a class="lcard__media" href="{{ $journey->url() }}" tabindex="-1" aria-hidden="true">
            <img src="{{ img($journey->hero_image) }}" alt="" loading="lazy" width="600" height="450">
            <span class="denom"><b>{{ $journey->days_count() }}</b><small>days</small></span>
        </a>
        <div class="lcard__body">
            <div class="lcard__tags">
                @foreach($regions as $r)<span style="--c: {{ $r->color }}"><i></i>{{ $r->name }}</span>@endforeach
            </div>
            <h3><a href="{{ $journey->url() }}">{{ $journey->title }}</a></h3>
            <p>{{ \Illuminate\Support\Str::limit($journey->tagline ?: $journey->summary, 150) }}</p>
            <dl class="lcard__meta">
                <div><dt>Length</dt><dd>{{ $journey->days_count() }} days / {{ $journey->nights }} nights</dd></div>
                <div><dt>Price</dt><dd>{{ $journey->price_from ? 'From US$'.number_format($journey->price_from) : 'On request' }}</dd></div>
            </dl>
            <div class="lcard__actions">
                <button class="btn btn--sm" type="button" data-quote data-quote-kind="journey" data-quote-id="{{ $journey->id }}" data-quote-title="{{ $journey->title }}">Request quote</button>
                <a class="btn btn--sm btn--ghost" href="{{ $journey->url() }}">View journey</a>
            </div>
        </div>
    </article>
@else
    <article class="lcard">
        <a class="lcard__media" href="{{ $experience->url() }}" tabindex="-1" aria-hidden="true">
            <img src="{{ img($experience->hero_image) }}" alt="" loading="lazy" width="600" height="450">
            @if($experience->is_signature)<span class="lcard__flag">Signature</span>@endif
        </a>
        <div class="lcard__body">
            <div class="lcard__tags">
                @if($experience->theme)<a href="{{ route('experiences.theme', $experience->theme->slug) }}" style="--c: {{ $experience->theme->color }}"><i></i>{{ $experience->theme->name }}</a>@endif
                @if($experience->destination)<a href="{{ $experience->destination->url() }}" style="--c: {{ $experience->destination->color() }}"><i></i>{{ $experience->destination->name }}</a>@endif
            </div>
            <h3><a href="{{ $experience->url() }}">{{ $experience->title }}</a></h3>
            <p>{{ $experience->tagline }}</p>
            <dl class="lcard__meta">
                @if($experience->duration)<div><dt>Time</dt><dd>{{ $experience->duration }}</dd></div>@endif
                <div><dt>Price</dt><dd>{{ $experience->price_from ? 'From US$'.number_format($experience->price_from) : 'On request' }}</dd></div>
                @if($experience->host_name || $experience->host_role)<div class="wide"><dt>Host</dt><dd>{{ $experience->host_name ?: $experience->host_role }}</dd></div>@endif
            </dl>
            <div class="lcard__actions">
                <button class="btn btn--sm" type="button" data-quote data-quote-kind="experience" data-quote-id="{{ $experience->id }}" data-quote-title="{{ $experience->title }}">Request quote</button>
                <a class="btn btn--sm btn--ghost" href="{{ $experience->url() }}">View experience</a>
            </div>
        </div>
    </article>
@endif
