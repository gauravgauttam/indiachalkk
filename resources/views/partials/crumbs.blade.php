@if(count($seo->breadcrumbs) > 1)
<nav aria-label="Breadcrumb">
    <ol class="crumbs">
        @foreach($seo->breadcrumbs as $label => $href)
            <li>@if($href)<a href="{{ $href }}">{{ $label }}</a>@else<span aria-current="page">{{ \Illuminate\Support\Str::limit($label, 48) }}</span>@endif</li>
        @endforeach
    </ol>
</nav>
@endif
