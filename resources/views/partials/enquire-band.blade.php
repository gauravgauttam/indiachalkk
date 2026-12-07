{{-- Enquiry form (copy from the home page brief). Optional: $title, $text, $itineraryId, $experienceId, $prefill. --}}
<section class="section on-ink" id="enquire">
    <div class="wrap enquire-band">
        <div>
            <h2>{{ $title ?? 'Let’s plan your India' }}</h2>
            <p class="lede muted">{{ $text ?? 'Tell us a little about your trip and we’ll reply within 24 hours with ideas and a draft plan. No obligation.' }}</p>
            <div class="contact-lines">
                <a href="https://wa.me/{{ preg_replace('/\D/', '', setting('whatsapp', '')) }}" target="_blank" rel="noopener">WhatsApp {{ setting('phone') }}</a>
                <a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a>
            </div>
        </div>
        <form class="form" data-lead-form data-type="enquiry" novalidate>
            @isset($itineraryId)<input type="hidden" name="itinerary_id" value="{{ $itineraryId }}">@endisset
            @isset($experienceId)<input type="hidden" name="experience_id" value="{{ $experienceId }}">@endisset
            <div class="form-row form-row--2">
                <div class="field"><label for="eq-name">Name</label><input id="eq-name" name="name" autocomplete="name" required></div>
                <div class="field"><label for="eq-email">Email</label><input id="eq-email" type="email" name="email" autocomplete="email" required></div>
            </div>
            <div class="form-row form-row--2">
                <div class="field"><label for="eq-country">Country</label><input id="eq-country" name="country" autocomplete="country-name"></div>
                <div class="field"><label for="eq-phone">WhatsApp number <span class="opt">(optional)</span></label><input id="eq-phone" type="tel" name="phone" autocomplete="tel"></div>
            </div>
            <div class="form-row form-row--3">
                <div class="field">
                    <label for="eq-month">Travel month</label>
                    <select id="eq-month" name="travel_month">
                        <option value="">Flexible</option>
                        @for($m = 0; $m < 15; $m++)<option>{{ now()->startOfMonth()->addMonths($m)->format('F Y') }}</option>@endfor
                    </select>
                </div>
                <div class="field"><label for="eq-adults">Travellers</label><input id="eq-adults" type="number" name="adults" min="1" max="60" value="2" inputmode="numeric"></div>
                <div class="field">
                    <label for="eq-budget">Budget per person</label>
                    <select id="eq-budget" name="budget">
                        <option value="">Prefer to discuss</option>
                        <option>Under US$2,000</option>
                        <option>US$2,000–4,000</option>
                        <option>US$4,000–7,000</option>
                        <option>Over US$7,000</option>
                    </select>
                </div>
            </div>
            <fieldset class="field" style="border:0;padding:0;margin:0">
                <legend class="label" style="margin-bottom:6px">Interests</legend>
                <div class="chip-group">
                    @foreach(['Crafts', 'Food', 'Wildlife', 'Himalaya', 'Spiritual', 'Village life'] as $i => $interest)
                        <input type="checkbox" id="eq-i{{ $i }}" name="interests[]" value="{{ $interest }}"><label for="eq-i{{ $i }}">{{ $interest }}</label>
                    @endforeach
                </div>
            </fieldset>
            <div class="field">
                <label for="eq-heard">How did you hear about us?</label>
                <select id="eq-heard" name="heard_about">
                    <option value="">Choose one</option>
                    @foreach(\App\Models\Lead::HEARD_ABOUT as $h)<option>{{ $h }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="eq-msg">Anything else we should know? <span class="opt">(optional)</span></label>
                <textarea id="eq-msg" name="message" rows="3">{{ $prefill ?? '' }}</textarea>
            </div>
            <label class="consent"><input type="checkbox" name="consent" value="1"> Send me the occasional letter from India too.</label>
            <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
            <div><button class="btn btn--light" type="submit">Send my trip idea</button></div>
            <p class="muted" style="font-size:.85rem;margin:0">We’ll never share your details.</p>
            <div data-form-msg role="status" aria-live="polite"></div>
        </form>
    </div>
</section>
