{{-- "The team behind India Chalk": a boutique collective, presented without names. Copy lives in Admin → Site settings → Team. --}}
@php
    $points = collect(preg_split('/\r\n|\n/', (string) setting('team_points')))->map('trim')->filter()->map(function ($line) {
        [$t, $d] = array_pad(array_map('trim', explode(':', $line, 2)), 2, null);
        return ['title' => $t, 'text' => $d];
    });
    $credentials = collect(preg_split('/\r\n|\n/', (string) setting('team_credentials')))->map('trim')->filter();
    $compact = $compact ?? false;
@endphp
@if(setting('team_intro'))
<section class="section {{ $compact ? 'on-bone' : '' }} collective" id="team">
    <div class="wrap">
        <div class="collective__head">
            <h2>{{ setting('team_title', 'The team behind your journey') }}</h2>
            <div class="collective__copy">
                <p class="lede">{{ setting('team_intro') }}</p>
                @if(! $compact && setting('team_body'))<p>{{ setting('team_body') }}</p>@endif
            </div>
        </div>

        @if($points->isNotEmpty())
            <ul class="collective__points">
                @foreach($points as $p)
                    <li><h3>{{ $p['title'] }}</h3>@if($p['text'])<p>{{ $p['text'] }}</p>@endif</li>
                @endforeach
            </ul>
        @endif

        @if($credentials->isNotEmpty())
            <div class="collective__creds">
                <p class="collective__creds-label">Our team’s work has been recognised by, and delivered for</p>
                <ul>@foreach($credentials as $c)<li>{{ $c }}</li>@endforeach</ul>
            </div>
        @endif

        @if($compact)<p style="margin-top:32px"><a class="link" href="{{ url('about-us') }}#team">More about how we work</a></p>@endif
    </div>
</section>
@endif
