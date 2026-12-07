{{-- Recognition & partners: logo, title and a link to the proof. Managed in Admin → Recognition & partners. --}}
@php $full = $grouped ?? false; $grouped = $full && $affiliations->count() > 8 && $affiliations->pluck('type')->unique()->count() > 1; @endphp
@if($affiliations->isNotEmpty())
<section class="section{{ $full ? '' : '--tight' }} on-bone partners" id="recognition" aria-labelledby="partners-title">
    <div class="wrap">
        <div class="section-head">
            <h2 id="partners-title">{{ $full ? 'Recognition, memberships and partners' : 'Recognised and trusted' }}</h2>
            <p class="muted">Select a logo to see the award, membership or partnership for yourself.</p>
        </div>
        @php $sets = $grouped ? $affiliations->groupBy('type')->sortBy(fn ($v, $k) => array_search($k, array_keys(\App\Models\Affiliation::TYPES))) : collect(['all' => $affiliations]); @endphp
        @foreach($sets as $type => $items)
            @if($grouped)<h3 class="partners__group">{{ \App\Models\Affiliation::TYPES[$type] ?? 'Partners' }}</h3>@endif
            <ul class="partners__grid">
                @foreach($items as $a)
                    <li>
                        @php $tag = $a->url ? 'a' : 'div'; @endphp
                        <{{ $tag }} class="partner" @if($a->url) href="{{ $a->url }}" target="_blank" rel="{{ $a->rel() }}" @endif>
                            <span class="partner__logo">
                                @if($a->logo)<img src="{{ img($a->logo) }}" alt="" loading="lazy">@else<span class="partner__word">{{ $a->name }}</span>@endif
                            </span>
                            <span class="partner__name {{ $a->logo ? '' : 'sr-only' }}">{{ $a->name }}</span>@if($a->url)<span class="sr-only"> (opens in a new tab)</span>@endif
                            @if($a->description)<span class="partner__line">{{ $a->description }}</span>@endif
                            @unless($grouped)<span class="partner__type">{{ $a->typeLabel() }}</span>@endunless
                        </{{ $tag }}>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </div>
</section>
@endif
