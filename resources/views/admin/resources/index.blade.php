@extends('admin.layout')
@section('title', $r['label'])
@section('crumb', $r['group'].' / '.$r['label'])
@section('actions')<a class="btn sm" href="{{ route('admin.resources.create', $r['key']) }}">Add {{ $r['singular'] }}</a>@endsection

@section('content')
<h1>{{ $r['label'] }}</h1>

<div class="toolbar">
    <form method="get">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search {{ strtolower($r['label']) }}" aria-label="Search">
        @foreach($r['filters'] ?? [] as $col => $opts)
            <select name="{{ $col }}" onchange="this.form.submit()" aria-label="{{ $col }}">
                <option value="">Any {{ str_replace('_', ' ', $col) }}</option>
                @foreach($opts as $v => $l)<option value="{{ $v }}" @selected(request($col) === $v)>{{ $l }}</option>@endforeach
            </select>
        @endforeach
        <button class="btn ghost">Search</button>
        @if(request()->hasAny(array_merge(['q'], array_keys($r['filters'] ?? []))))<a class="btn ghost" href="{{ route('admin.resources.index', $r['key']) }}">Clear</a>@endif
    </form>
    <span style="color:var(--soft)">{{ number_format($items->total()) }} {{ \Illuminate\Support\Str::plural($r['singular'], $items->total()) }}</span>
</div>

@if($items->isEmpty())
    <div class="panel"><p style="margin:0">Nothing here yet. <a href="{{ route('admin.resources.create', $r['key']) }}">Add the first {{ $r['singular'] }}</a>.</p></div>
@else
<table class="list">
    <thead><tr>@foreach($r['columns'] as $label)<th>{{ $label }}</th>@endforeach<th></th></tr></thead>
    <tbody>
    @foreach($items as $item)
        <tr>
            @foreach($r['columns'] as $col => $label)
                @php $v = \App\Http\Controllers\Admin\ResourceController::cell($item, $col); @endphp
                <td>
                    @if($loop->first)
                        <a class="title" href="{{ route('admin.resources.edit', [$r['key'], $item->getKey()]) }}">{{ \Illuminate\Support\Str::limit((string) $v, 70) ?: '(untitled)' }}</a>
                    @elseif(is_bool($v) || in_array($col, ['is_classic', 'is_signature', 'is_featured', 'in_builder'], true))
                        {{ $v ? 'Yes' : '' }}
                    @elseif(in_array($col, ['status', 'content_tier'], true))
                        <span class="pill {{ $v }}">{{ ucfirst((string) $v) }}</span>
                    @elseif($col === 'color')
                        <span class="swatch" style="background:{{ $v }}"></span> {{ $v }}
                    @elseif($v instanceof \Carbon\CarbonInterface || in_array($col, ['published_at'], true))
                        {{ $v ? \Illuminate\Support\Carbon::parse($v)->format('j M Y') : '' }}
                    @else
                        {{ \Illuminate\Support\Str::limit(is_array($v) ? implode(', ', $v) : (string) $v, 60) }}
                    @endif
                </td>
            @endforeach
            <td style="white-space:nowrap;text-align:right">
                @if(isset($r['view']))<a class="btn ghost sm" href="{{ ($r['view'])($item) }}" target="_blank">View</a>@endif
                <a class="btn ghost sm" href="{{ route('admin.resources.edit', [$r['key'], $item->getKey()]) }}">Edit</a>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $items->links('admin.partials.pager') }}
@endif
@endsection
