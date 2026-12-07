@extends('layouts.site')

@section('content')
<section class="page-hero {{ $page->hero_image ? 'page-hero--image' : '' }}">
    @if($page->hero_image)<div class="page-hero__bg"><img src="{{ img($page->hero_image) }}" alt=""></div>@endif
    <div class="wrap">
        @include('partials.crumbs')
        <h1>{{ $page->title }}</h1>
        @if($page->intro)<p class="lede">{{ $page->intro }}</p>@endif
    </div>
</section>
<section class="section">
    <div class="wrap"><div class="prose">{!! $body !!}</div></div>
</section>
@endsection
