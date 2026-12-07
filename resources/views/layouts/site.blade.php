<!doctype html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $seo->fullTitle() }}</title>
    <meta name="description" content="{{ $seo->description }}">
    <link rel="canonical" href="{{ $seo->canonical ?? url()->current() }}">
    @if($seo->noindex)<meta name="robots" content="noindex, follow">@else<meta name="robots" content="index, follow, max-image-preview:large">@endif
    <meta property="og:site_name" content="{{ setting('site_name', 'India Chalk') }}">
    <meta property="og:type" content="{{ $seo->type }}">
    <meta property="og:title" content="{{ $seo->fullTitle() }}">
    <meta property="og:description" content="{{ $seo->description }}">
    <meta property="og:url" content="{{ $seo->canonical ?? url()->current() }}">
    <meta property="og:image" content="{{ $seo->image ?? asset('images/brand/icon-512.png') }}">
    <meta property="og:locale" content="en_IN">
    <meta name="twitter:card" content="summary_large_image">
    @if(setting('google_site_verification'))<meta name="google-site-verification" content="{{ setting('google_site_verification') }}">@endif
    <meta name="theme-color" content="#1C1B17">
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon-64.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    <link rel="alternate" type="application/rss+xml" title="India Chalk journal" href="{{ route('feed') }}">

    {{-- Fallback faces for Reso / Mundo Sans (licensed files go in /public/fonts) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alegreya+Sans:wght@300;400;500;700&family=Saira+Semi+Condensed:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/site.css') }}?v=1.0">
    @stack('head')

    @foreach(array_merge([\App\Services\Seo::organisation()], $seo->schemas) as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endforeach

    @if(setting('gtm_id'))
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ setting('gtm_id') }}');</script>
    @elseif(setting('ga4_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ setting('ga4_id') }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ setting('ga4_id') }}');</script>
    @endif
    <script>document.documentElement.classList.add('js');document.addEventListener('error',function(e){var t=e.target;if(t.tagName==='IMG'&&!t.dataset.fallback){t.dataset.fallback='1';t.src='/images/placeholder.svg';}},true);</script>
</head>
<body class="@yield('body_class')">
<a class="skip" href="#main">Skip to content</a>

@include('partials.header', ['light' => trim($__env->yieldContent('header_light')) === '1'])

<main id="main">
    @yield('content')
</main>

@include('partials.footer')
@include('partials.popup')
@include('partials.quote-modal')

@if(setting('whatsapp'))
    <aside aria-label="WhatsApp">
    <a class="float-wa" href="https://wa.me/{{ preg_replace('/\D/', '', setting('whatsapp')) }}?text={{ rawurlencode('Hello India Chalk, I would like help planning a trip to India.') }}" target="_blank" rel="noopener" aria-label="Chat with our team in India" title="Chat with our team in India" data-track="whatsapp">
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.8-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 0 0 1.8-1.2 2.2 2.2 0 0 0 .1-1.3c0-.1-.2-.2-.4-.3Z"/></svg>
    </a>
    </aside>
@endif

<script>
    window.IC = {
        leadsUrl: @json(route('leads.store')),
        csrf: @json(csrf_token()),
        popup: {
            enabled: @json(setting('popup_enabled', '1') === '1'),
            delay: {{ (int) setting('popup_delay', 30) }},
            minScroll: {{ (int) setting('popup_min_scroll', 35) }},
            suppress: @json(trim($__env->yieldContent('no_popup')) === '1')
        }
    };
</script>
<script src="{{ asset('vendor/gsap/gsap.min.js') }}" defer></script>
<script src="{{ asset('vendor/gsap/ScrollTrigger.min.js') }}" defer></script>
<script src="{{ asset('assets/js/site.js') }}?v=1.0" defer></script>
@stack('scripts')
</body>
</html>
