@extends('layouts.site')

@section('content')
<section class="page-hero">
    <div class="wrap">
        @include('partials.crumbs')
        <h1>{{ $page->title }}</h1>
        @if($page->intro)<p class="lede">{{ $page->intro }}</p>@endif
    </div>
</section>

<section class="section">
    <div class="wrap" style="max-width:900px">
        @if(trim(strip_tags($body)))<div class="prose" style="margin-bottom:40px">{!! $body !!}</div>@endif
        @foreach($faqs as $group => $items)
            <h2 style="font-size:var(--fs-3);margin-top:48px">{{ $group }}</h2>
            <div class="faq-list" style="margin-top:12px">
                @foreach($items as $f)
                    <details>
                        <summary>{{ $f->question }}</summary>
                        <div class="answer prose" style="font-size:1rem">{!! $f->answer !!}</div>
                    </details>
                @endforeach
            </div>
        @endforeach
    </div>
</section>

@include('partials.enquire-band', ['title' => 'Still wondering about something?'])
@endsection
