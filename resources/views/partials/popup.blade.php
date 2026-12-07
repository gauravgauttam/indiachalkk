@if(setting('popup_enabled', '1') === '1')
<div class="popup" role="dialog" aria-modal="true" aria-labelledby="popup-title" aria-hidden="true" data-popup>
    <div class="popup__card stamp stamp--lg">
        <div class="popup__inner">
            <div class="popup__media" aria-hidden="true">
                <img src="{{ img(setting('home_hero_image')) }}" alt="" loading="lazy">
            </div>
            <div class="popup__body">
                <button class="popup__close" type="button" aria-label="Close" data-popup-close>&times;</button>
                <h2 id="popup-title">{{ setting('popup_title', 'Let us chalk out your India') }}</h2>
                <p class="muted">{{ setting('popup_text') }}</p>
                <form class="form" data-lead-form data-type="popup" novalidate>
                    <div class="form-row form-row--2">
                        <div class="field"><label for="pp-name">Your name</label><input id="pp-name" name="name" autocomplete="name" required></div>
                        <div class="field"><label for="pp-email">Email</label><input id="pp-email" type="email" name="email" autocomplete="email" required></div>
                    </div>
                    <div class="form-row form-row--2">
                        <div class="field">
                            <label for="pp-month">When would you travel?</label>
                            <select id="pp-month" name="travel_month">
                                <option value="">Not sure yet</option>
                                @for($m = 0; $m < 15; $m++)
                                    @php $d = now()->startOfMonth()->addMonths($m); @endphp
                                    <option value="{{ $d->format('F Y') }}">{{ $d->format('F Y') }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="field"><label for="pp-phone">WhatsApp or phone <span class="opt">(optional)</span></label><input id="pp-phone" type="tel" name="phone" autocomplete="tel"></div>
                    </div>
                    <fieldset class="field" style="border:0;padding:0;margin:0">
                        <legend class="label" style="margin-bottom:6px">What draws you to India?</legend>
                        <div class="chip-group">
                            @foreach(['Crafts', 'Food', 'Wildlife', 'Himalaya', 'Spiritual', 'Village life'] as $i => $interest)
                                <input type="checkbox" id="pp-i{{ $i }}" name="interests[]" value="{{ $interest }}"><label for="pp-i{{ $i }}">{{ $interest }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                    <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <button class="btn" type="submit">Send my trip idea</button>
                    <p class="muted" style="font-size:.82rem;margin:0">We’ll reply within 24 hours. We’ll never share your details.</p>
                    <div data-form-msg role="status" aria-live="polite"></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif
