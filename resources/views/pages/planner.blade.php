@extends('layouts.site')
@section('header_light', '1')
@section('no_popup', '1')
@section('body_class', 'is-planner')

@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/planner.css') }}?v=1.0">
@endpush

@section('content')
<section class="planner-head wrap">
    @include('partials.crumbs')
    <h1>Chalk out your India</h1>
    <p class="lede muted">
        @if($startFrom)
            You are starting from <strong>{{ $startFrom->title }}</strong>. Change the nights, swap places, add experiences — then send it to us.
        @else
            Add the places that call to you, set the nights and drop in experiences. Or start from one of our classic journeys.
        @endif
    </p>
</section>

<div class="planner wrap" data-planner>
    {{-- Catalogue --}}
    <section class="catalogue" aria-labelledby="cat-title">
        <h2 class="sr-only" id="cat-title">Places and experiences</h2>
        <div class="tabs" role="tablist">
            <button class="tab" role="tab" aria-selected="true" aria-controls="pane-places" id="tab-places" data-tab="places">Places</button>
            <button class="tab" role="tab" aria-selected="false" aria-controls="pane-exp" id="tab-exp" data-tab="exp" tabindex="-1">Experiences</button>
            <button class="tab" role="tab" aria-selected="false" aria-controls="pane-classics" id="tab-classics" data-tab="classics" tabindex="-1">Classic journeys</button>
        </div>

        <div class="pane" id="pane-places" role="tabpanel" aria-labelledby="tab-places">
            <div class="filters" data-region-filter></div>
            <div class="cat-grid" data-places></div>
        </div>
        <div class="pane" id="pane-exp" role="tabpanel" aria-labelledby="tab-exp" hidden>
            <div class="filters">
                <label class="sr-only" for="exp-filter">Show experiences in</label>
                <select id="exp-filter" class="select-inline" data-exp-filter><option value="">All places</option></select>
            </div>
            <div class="cat-grid" data-experiences></div>
        </div>
        <div class="pane" id="pane-classics" role="tabpanel" aria-labelledby="tab-classics" hidden>
            <div class="classic-list" data-classics></div>
        </div>
    </section>

    {{-- The album: the plan being built --}}
    <aside class="album-panel" aria-label="Your trip" data-album-panel>
        <button class="album-toggle" type="button" aria-expanded="false" data-album-toggle>
            <span data-summary-short>Your trip is empty</span>
            <span aria-hidden="true">Show</span>
        </button>
        <div class="album-body">
            <div class="album-head">
                <h2>Your India</h2>
                <p class="muted" data-summary>Nothing added yet.</p>
            </div>
            <ol class="plan" data-plan aria-live="polite"></ol>
            <div class="plan-empty" data-plan-empty>
                <div class="ghost-stamp stamp"><div class="stamp__inner"><span>Your first stop goes here</span></div></div>
                <p class="muted">Choose a place on the left, or start from a classic journey.</p>
            </div>
            <div class="album-actions">
                <button class="btn" type="button" data-send disabled>Send to a planner</button>
                <div class="album-links">
                    <button class="text-btn" type="button" data-copy disabled>Copy link to this plan</button>
                    <button class="text-btn" type="button" data-clear disabled>Start again</button>
                </div>
                <p class="muted small">Free and without obligation. A draft itinerary with hotels and a clear price comes back within 48 hours.</p>
            </div>
        </div>
    </aside>
</div>

{{-- Send form --}}
<div class="popup" role="dialog" aria-modal="true" aria-labelledby="send-title" aria-hidden="true" data-send-dialog>
    <div class="popup__card stamp stamp--lg" style="width:min(100%,720px)">
        <div class="popup__inner" style="grid-template-columns:1fr">
            <div class="popup__body">
                <button class="popup__close" type="button" aria-label="Close" data-send-close>&times;</button>
                <h2 id="send-title">Send your plan</h2>
                <p class="muted" data-send-summary></p>
                <form class="form" data-lead-form data-type="builder" novalidate data-builder-form>
                    <input type="hidden" name="trip_plan" data-plan-input>
                    @if($startFrom)<input type="hidden" name="itinerary_id" value="{{ $startFrom->id }}">@endif
                    <div class="form-row form-row--2">
                        <div class="field"><label for="b-name">Your name</label><input id="b-name" name="name" autocomplete="name" required></div>
                        <div class="field"><label for="b-email">Email</label><input id="b-email" type="email" name="email" autocomplete="email" required></div>
                    </div>
                    <div class="form-row form-row--2">
                        <div class="field"><label for="b-phone">WhatsApp or phone <span class="opt">(optional)</span></label><input id="b-phone" type="tel" name="phone" autocomplete="tel"></div>
                        <div class="field"><label for="b-country">Travelling from</label><input id="b-country" name="country" autocomplete="country-name"></div>
                    </div>
                    <div class="form-row form-row--3">
                        <div class="field">
                            <label for="b-month">Month</label>
                            <select id="b-month" name="travel_month">
                                <option value="">Flexible</option>
                                @for($m = 0; $m < 15; $m++)<option>{{ now()->startOfMonth()->addMonths($m)->format('F Y') }}</option>@endfor
                            </select>
                        </div>
                        <div class="field"><label for="b-adults">Adults</label><input id="b-adults" type="number" name="adults" min="1" max="60" value="2" inputmode="numeric"></div>
                        <div class="field"><label for="b-children">Children</label><input id="b-children" type="number" name="children" min="0" max="30" value="0" inputmode="numeric"></div>
                    </div>
                    <div class="field">
                        <label for="b-budget">Budget per person, excluding flights</label>
                        <select id="b-budget" name="budget">
                            <option value="">I would rather discuss it</option>
                            <option>Under US$3,000</option>
                            <option>US$3,000–6,000</option>
                            <option>US$6,000–10,000</option>
                            <option>Over US$10,000</option>
                        </select>
                    </div>
                    <fieldset class="field" style="border:0;padding:0;margin:0">
                        <legend class="label" style="margin-bottom:6px">Stays you prefer</legend>
                        <div class="chip-group">
                            @foreach(['Palace & heritage hotels', 'Boutique havelis', 'Luxury resorts', 'Homestays with families'] as $i => $s)
                                <input type="checkbox" id="b-s{{ $i }}" name="interests[]" value="{{ $s }}"><label for="b-s{{ $i }}">{{ $s }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="field"><label for="b-msg">Anything else we should know? <span class="opt">(optional)</span></label><textarea id="b-msg" name="message" rows="3" placeholder="Celebrations, dietary needs, mobility, pace"></textarea></div>
                    <label class="consent"><input type="checkbox" name="consent" value="1"> Send me the monthly letter from India too.</label>
                    <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <button class="btn" type="submit">Send my plan</button>
                    <div data-form-msg role="status" aria-live="polite"></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.IC_PLANNER = {
        catalogue: @json($catalogue),
        initial: @json($initial),
        fromClassic: @json($startFrom?->slug)
    };
</script>
<script src="{{ asset('assets/js/planner.js') }}?v=1.0" defer></script>
@endpush
