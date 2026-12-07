@php $affiliations = \Illuminate\Support\Facades\Cache::remember('footer.affiliations', 600, fn () => \App\Models\Affiliation::orderBy('sort')->get()); @endphp
<footer class="site-footer">
    <div class="wrap">
        <div class="footer-grid">
            <div class="footer-brand">
                <img src="{{ asset('images/brand/logo-white-400.png') }}" alt="India Chalk" width="400" height="320" loading="lazy">
                <p class="muted" style="max-width:36ch">India Chalk: experiential journeys across India, designed and run locally.</p>
                <form class="footer-news" data-lead-form data-type="newsletter" novalidate>
                    <label class="sr-only" for="news-email">Email address</label>
                    <input id="news-email" type="email" name="email" placeholder="Your email" autocomplete="email" required>
                    <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <button class="btn btn--light btn--sm" type="submit">Get the letter</button>
                </form>
                <p class="muted" style="font-size:.85rem;margin:0" data-form-msg-for="newsletter">A short letter from India, once a month.</p>
            </div>
            <div>
                <h2>Travel</h2>
                <ul>
                    <li><a href="{{ route('journeys.index') }}">Classic journeys</a></li>
                    <li><a href="{{ route('planner') }}">Plan your own trip</a></li>
                    <li><a href="{{ route('experiences.index') }}">Experiences</a></li>
                    <li><a href="{{ route('destinations.index') }}">Destinations</a></li>
                    @foreach($navThemes->take(4) as $t)
                        <li><a href="{{ route('experiences.theme', $t->slug) }}">{{ $t->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2>India Chalk</h2>
                <ul>
                    <li><a href="{{ route('journal.index') }}">Journal</a></li>
                    @foreach($footerPages as $p)
                        <li><a href="{{ url($p->slug) }}">{{ $p->title }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2>Talk to a planner</h2>
                <ul>
                    <li><a href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone', '')) }}">{{ setting('phone') }}</a></li>
                    <li><a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a></li>
                    @if(setting('office_hours'))<li class="muted">{{ setting('office_hours') }}</li>@endif
                    <li class="muted" style="margin-top:8px">{!! nl2br(e(setting('mumbai_address'))) !!}</li>
                </ul>
                <div class="socials" style="margin-top:18px">
                    @if(setting('instagram_url'))<a href="{{ setting('instagram_url') }}" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor"/></svg></a>@endif
                    @if(setting('facebook_url'))<a href="{{ setting('facebook_url') }}" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v8h4v-8h3l1-4h-4V8z"/></svg></a>@endif
                    @if(setting('linkedin_url'))<a href="{{ setting('linkedin_url') }}" target="_blank" rel="noopener" aria-label="LinkedIn"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M4 9h4v12H4zM6 3a2 2 0 1 1 0 4 2 2 0 0 1 0-4zm5 6h4v2c.6-1.1 2-2.2 4-2.2 4 0 5 2.6 5 6V21h-4v-5.5c0-1.5 0-3.4-2.1-3.4S15 13.7 15 15.4V21h-4z"/></svg></a>@endif
                    @if(setting('youtube_url'))<a href="{{ setting('youtube_url') }}" target="_blank" rel="noopener" aria-label="YouTube"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M23 7.5a3 3 0 0 0-2.1-2.1C19 5 12 5 12 5s-7 0-8.9.4A3 3 0 0 0 1 7.5 31 31 0 0 0 .6 12a31 31 0 0 0 .4 4.5 3 3 0 0 0 2.1 2.1C5 19 12 19 12 19s7 0 8.9-.4a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .4-4.5 31 31 0 0 0-.4-4.5zM9.7 15V9l5.6 3z"/></svg></a>@endif
                </div>
            </div>
        </div>

        @if($affiliations->isNotEmpty())
            <div class="affils">
                <span>Recognised by and members of</span>
                @foreach($affiliations as $a)
                    @php $inner = $a->logo ? '<img src="'.e(img($a->logo)).'" alt="'.e($a->name).'" loading="lazy">' : e($a->name); @endphp
                    @if($a->url)<a href="{{ $a->url }}" target="_blank" rel="noopener">{!! $inner !!}</a>@else<span>{!! $inner !!}</span>@endif
                @endforeach
            </div>
        @endif

        <div class="footer-base">
            <span>© {{ date('Y') }} {{ setting('legal_name', 'Kamaai India Chalk Pvt. Ltd.') }}</span>
            <span>Mumbai | Jaipur</span>
        </div>
    </div>
</footer>
