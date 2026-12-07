<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') · India Chalk</title>
    <link rel="icon" href="{{ asset('images/brand/favicon-64.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Alegreya+Sans:wght@400;500;700&family=Saira+Semi+Condensed:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/ckeditor5/ckeditor5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}?v=1.0">
</head>
<body>
@php
    $newLeads = \App\Models\Lead::where('status', 'new')->count();
    $current = request()->route('resource');
@endphp
<div class="shell">
    <aside class="side">
        <a class="logo" href="{{ route('admin.dashboard') }}"><img src="{{ asset('images/brand/logo-white-400.png') }}" alt="India Chalk"><span>Admin</span></a>
        <a class="nav {{ request()->routeIs('admin.dashboard') ? 'on' : '' }}" href="{{ route('admin.dashboard') }}">Dashboard</a>
        <a class="nav {{ request()->routeIs('admin.leads.*') ? 'on' : '' }}" href="{{ route('admin.leads.index') }}">Leads @if($newLeads)<span class="badge">{{ $newLeads }}</span>@endif</a>
        <a class="nav {{ request()->routeIs('admin.payments.*') ? 'on' : '' }}" href="{{ route('admin.payments.index') }}">Payments</a>

        @foreach(\App\Support\AdminResources::nav() as $group => $items)
            @php $items = array_filter($items, fn ($r) => empty($r['full']) || auth()->user()->isAdmin()); @endphp
            @if($items)
                <h4>{{ $group }}</h4>
                @foreach($items as $key => $r)
                    <a class="nav {{ $current === $key ? 'on' : '' }}" href="{{ route('admin.resources.index', $key) }}">{{ $r['label'] }}</a>
                @endforeach
                @if($group === 'SEO')
                    <a class="nav {{ request()->routeIs('admin.tools') ? 'on' : '' }}" href="{{ route('admin.tools') }}">Migration & 404s</a>
                @endif
            @endif
        @endforeach
        @if(auth()->user()->isAdmin())
            <a class="nav {{ request()->routeIs('admin.settings') ? 'on' : '' }}" href="{{ route('admin.settings') }}">Site settings</a>
        @endif

        <form method="post" action="{{ route('admin.logout') }}">@csrf <button class="link-btn" style="color:#B9B5A7">Sign out {{ auth()->user()->name }}</button></form>
    </aside>

    <div class="main">
        <div class="topbar">
            <div class="crumb">@yield('crumb')</div>
            <div style="display:flex;gap:8px">@yield('actions')<a class="btn ghost sm" href="{{ url('/') }}" target="_blank">View site</a></div>
        </div>
        <div class="content">
            @if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
            @if(session('error'))<div class="flash error">{{ session('error') }}</div>@endif
            @if($errors->any())
                <div class="errors"><strong>Fix these before saving:</strong><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            @yield('content')
        </div>
    </div>
</div>

<div class="media-modal" data-media-modal>
    <div class="box">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
            <h2 style="margin:0">Media library</h2>
            <button class="btn ghost sm" type="button" data-media-close>Close</button>
        </div>
        <div class="grid" data-media-grid><p>Loading…</p></div>
    </div>
</div>

<script>
    window.ICA = { upload: @json(route('admin.upload')), media: @json(route('admin.media')), csrf: @json(csrf_token()) };
</script>
<script src="{{ asset('vendor/ckeditor5/ckeditor5.umd.js') }}"></script>
<script src="{{ asset('assets/js/admin.js') }}?v=1.0"></script>
@stack('scripts')
</body>
</html>
