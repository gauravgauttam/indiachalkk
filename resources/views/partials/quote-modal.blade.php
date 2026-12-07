{{-- One reusable "Request a quote" form. Any element with data-quote opens it, carrying what was clicked:
     data-quote-title="The Royal Heart of India" data-quote-kind="journey|experience|destination" data-quote-id="3" --}}
<div class="popup" role="dialog" aria-modal="true" aria-labelledby="quote-title" aria-hidden="true" data-quote-dialog>
    <div class="popup__card stamp stamp--lg" style="width:min(100%,760px)">
        <div class="popup__inner" style="grid-template-columns:1fr">
            <div class="popup__body">
                <button class="popup__close" type="button" aria-label="Close" data-quote-close>&times;</button>
                <p class="muted" style="margin:0 0 4px" data-quote-kicker>Request a quote</p>
                <h2 id="quote-title" data-quote-heading>Tell us about your trip</h2>
                <p class="muted" style="margin-bottom:20px">We’ll reply within 24 hours with questions, ideas and a clear price. No obligation.</p>
                <form class="form" data-lead-form data-type="quote" novalidate>
                    <input type="hidden" name="itinerary_id" data-quote-itinerary>
                    <input type="hidden" name="experience_id" data-quote-experience>
                    <input type="hidden" name="context" data-quote-context>
                    <div class="form-row form-row--2">
                        <div class="field"><label for="q-name">Name</label><input id="q-name" name="name" autocomplete="name" required></div>
                        <div class="field"><label for="q-email">Email</label><input id="q-email" type="email" name="email" autocomplete="email" required></div>
                    </div>
                    <div class="form-row form-row--2">
                        <div class="field"><label for="q-phone">Phone or WhatsApp, with country code</label><input id="q-phone" type="tel" name="phone" autocomplete="tel" placeholder="+44 7700 900123"></div>
                        <div class="field"><label for="q-country">Country</label><input id="q-country" name="country" autocomplete="country-name"></div>
                    </div>
                    <div class="form-row form-row--3">
                        <div class="field">
                            <label for="q-month">Travel month</label>
                            <select id="q-month" name="travel_month">
                                <option value="">Flexible</option>
                                @for($m = 0; $m < 15; $m++)<option>{{ now()->startOfMonth()->addMonths($m)->format('F Y') }}</option>@endfor
                            </select>
                        </div>
                        <div class="field"><label for="q-adults">Travellers</label><input id="q-adults" type="number" name="adults" min="1" max="60" value="2" inputmode="numeric"></div>
                        <div class="field">
                            <label for="q-heard">How did you hear about us?</label>
                            <select id="q-heard" name="heard_about">
                                <option value="">Choose one</option>
                                @foreach(\App\Models\Lead::HEARD_ABOUT as $h)<option>{{ $h }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="field">
                        <label for="q-msg">Your trip <span class="opt">(dates, who’s travelling, budget, anything special)</span></label>
                        <textarea id="q-msg" name="message" rows="3"></textarea>
                    </div>
                    <label class="consent"><input type="checkbox" name="consent" value="1"> Send me the occasional letter from India too.</label>
                    <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <button class="btn" type="submit">Request my quote</button>
                    <p class="muted" style="font-size:.82rem;margin:0">We’ll never share your details.</p>
                    <div data-form-msg role="status" aria-live="polite"></div>
                </form>
            </div>
        </div>
    </div>
</div>
