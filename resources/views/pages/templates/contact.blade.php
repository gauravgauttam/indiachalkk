@extends('layouts.site')
@section('no_popup', '1')

@section('content')
<section class="page-hero">
    <div class="wrap">
        @include('partials.crumbs')
        <h1>{{ $page->title }}</h1>
        @if($page->intro)<p class="lede">{{ $page->intro }}</p>@endif
    </div>
</section>

<section class="section">
    <div class="wrap enquire-band">
        <div>
            <div class="prose" style="margin-bottom:32px">{!! $body !!}</div>
            <dl style="display:grid;gap:20px;margin:0">
                <div><dt class="muted">Call or WhatsApp</dt><dd style="margin:0;font-size:1.3rem"><a href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone', '')) }}">{{ setting('phone') }}</a></dd></div>
                <div><dt class="muted">Email</dt><dd style="margin:0;font-size:1.3rem"><a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a></dd></div>
                @if(setting('office_hours'))<div><dt class="muted">Hours</dt><dd style="margin:0">{{ setting('office_hours') }}</dd></div>@endif
                <div><dt class="muted">Mumbai</dt><dd style="margin:0">{!! nl2br(e(setting('mumbai_address'))) !!}</dd></div>
                @if(setting('jaipur_address'))<div><dt class="muted">Jaipur</dt><dd style="margin:0">{!! nl2br(e(setting('jaipur_address'))) !!}</dd></div>@endif
            </dl>
        </div>
        <form class="form" data-lead-form data-type="contact" novalidate>
            <div class="form-row form-row--2">
                <div class="field"><label for="c-name">Your name</label><input id="c-name" name="name" autocomplete="name" required></div>
                <div class="field"><label for="c-email">Email</label><input id="c-email" type="email" name="email" autocomplete="email" required></div>
            </div>
            <div class="form-row form-row--2">
                <div class="field"><label for="c-phone">Phone <span class="opt">(optional)</span></label><input id="c-phone" type="tel" name="phone" autocomplete="tel"></div>
                <div class="field">
                    <label for="c-who">I am</label>
                    <select id="c-who" name="interests[]">
                        <option>Planning my own trip</option>
                        <option @selected($page->slug === 'travel-partners')>A tour operator or travel advisor</option>
                        <option>Planning an incentive or group</option>
                        <option>A host or partner in India</option>
                        <option>Press or something else</option>
                    </select>
                </div>
            </div>
            <div class="field"><label for="c-msg">How can we help?</label><textarea id="c-msg" name="message" rows="6" required></textarea></div>
            <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
            <div><button class="btn" type="submit">Send message</button></div>
            <div data-form-msg role="status" aria-live="polite"></div>
        </form>
    </div>
</section>
@endsection
