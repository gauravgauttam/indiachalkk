@extends('admin.layout')
@section('title', 'Leads')
@section('crumb', 'Leads')
@section('actions')<a class="btn ghost sm" href="{{ route('admin.leads.export', request()->query()) }}">Export CSV</a>@endsection

@section('content')
<h1>Leads</h1>
<div class="toolbar">
    <form method="get">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email or reference" aria-label="Search leads">
        <select name="status" onchange="this.form.submit()" aria-label="Status">
            <option value="">Every status</option>
            @foreach(\App\Models\Lead::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }} ({{ $counts[$k] ?? 0 }})</option>@endforeach
        </select>
        <select name="type" onchange="this.form.submit()" aria-label="Source">
            <option value="">Every source</option>
            @foreach(\App\Models\Lead::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach
        </select>
        <button class="btn ghost">Search</button>
    </form>
</div>

@if($leads->isEmpty())
    <div class="panel"><p style="margin:0">No leads match. New enquiries from the pop-up, journeys, trip builder and contact page land here and in your inbox.</p></div>
@else
<table class="list">
    <thead><tr><th>Reference</th><th>Name</th><th>Source</th><th>Travel</th><th>Asked about</th><th>Status</th><th>Received</th></tr></thead>
    <tbody>
    @foreach($leads as $l)
        <tr>
            <td><a class="title" href="{{ route('admin.leads.show', $l) }}">{{ $l->reference }}</a></td>
            <td>{{ $l->name }}<br><span style="color:var(--soft);font-size:13px">{{ $l->email }}</span></td>
            <td>{{ \App\Models\Lead::TYPES[$l->type] ?? $l->type }}</td>
            <td>{{ $l->travel_month }}@if($l->adults)<br><span style="color:var(--soft);font-size:13px">{{ $l->adults }} adults{{ $l->children ? ', '.$l->children.' children' : '' }}</span>@endif</td>
            <td>{{ $l->context ?? $l->itinerary?->title ?? ($l->trip_plan ? count($l->trip_plan).' stops, '.$l->nights.' nights' : '') }}@if($l->heard_about)<br><span style="color:var(--soft);font-size:13px">via {{ $l->heard_about }}</span>@endif</td>
            <td><span class="pill {{ $l->status }}">{{ \App\Models\Lead::STATUSES[$l->status] ?? $l->status }}</span></td>
            <td title="{{ $l->created_at }}">{{ $l->created_at->diffForHumans() }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $leads->links('admin.partials.pager') }}
@endif
@endsection
