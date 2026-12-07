@extends('admin.layout')
@section('title', 'Dashboard')
@section('crumb', 'Dashboard')
@section('actions')<a class="btn sm" href="{{ route('admin.resources.create', 'posts') }}">New journal post</a>@endsection

@section('content')
<h1>Good to see you, {{ strtok(auth()->user()->name, ' ') }}</h1>

<div class="kpis">
    <a class="kpi" href="{{ route('admin.leads.index', ['status' => 'new']) }}" style="text-decoration:none"><span>New leads waiting</span><b>{{ $newLeads }}</b></a>
    <div class="kpi"><span>Leads, last 30 days</span><b>{{ $leads30 }}</b></div>
    <div class="kpi"><span>Booked, last 30 days</span><b>{{ $won30 }}</b></div>
    @foreach($counts as $label => $n)<div class="kpi"><span>{{ $label }}</span><b>{{ $n }}</b></div>@endforeach
</div>

<div class="cols">
    <div>
        <div class="panel">
            <h2>Leads, last 14 days</h2>
            @php $max = max(1, $chart->max('count')); @endphp
            <div class="bars" role="img" aria-label="Leads per day for the last 14 days">
                @foreach($chart as $d)
                    <div title="{{ $d['label'] }}: {{ $d['count'] }}"><i style="height: {{ round($d['count'] / $max * 110) }}px"></i>{{ \Illuminate\Support\Str::before($d['label'], ' ') }}</div>
                @endforeach
            </div>
            <p style="color:var(--soft);font-size:13px;margin:12px 0 0">
                By source (30 days):
                @forelse($byType as $type => $c){{ \App\Models\Lead::TYPES[$type] ?? $type }} {{ $c }}@if(!$loop->last), @endif @empty no leads yet @endforelse
            </p>
        </div>
        <div class="panel">
            <h2>Latest leads</h2>
            @if($recent->isEmpty())
                <p style="color:var(--soft)">No leads yet. They appear here the moment someone sends a form.</p>
            @else
                <table class="list">
                    <thead><tr><th>Name</th><th>From</th><th>Type</th><th>Status</th><th>When</th></tr></thead>
                    <tbody>
                    @foreach($recent as $l)
                        <tr>
                            <td><a class="title" href="{{ route('admin.leads.show', $l) }}">{{ $l->name ?: $l->email }}</a></td>
                            <td>{{ $l->country }}</td>
                            <td>{{ \App\Models\Lead::TYPES[$l->type] ?? $l->type }}</td>
                            <td><span class="pill {{ $l->status }}">{{ \App\Models\Lead::STATUSES[$l->status] ?? $l->status }}</span></td>
                            <td>{{ $l->created_at->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
    <div>
        <div class="panel">
            <h2>How leads found us (30 days)</h2>
            @forelse($byHeard as $h => $c)
                <div style="display:flex;justify-content:space-between;padding:3px 0"><span>{{ $h }}</span><b>{{ $c }}</b></div>
            @empty
                <p style="color:var(--soft);margin:0">Answers to “How did you hear about us?” appear here.</p>
            @endforelse
        </div>
        <div class="panel">
            <h2>Most read stories</h2>
            <ol style="margin:0;padding-left:18px">@forelse($topPosts as $p)<li><a href="{{ route('admin.resources.edit', ['posts', $p->id]) }}">{{ $p->title }}</a> <span style="color:var(--soft)">{{ number_format($p->views) }}</span></li>@empty<li style="color:var(--soft)">No views yet</li>@endforelse</ol>
        </div>
        <div class="panel">
            <h2>Content plan</h2>
            <p>{{ $refresh }} imported {{ \Illuminate\Support\Str::plural('post', $refresh) }} are marked <span class="pill refresh">Refresh</span> for the luxury relaunch.</p>
            <a class="btn ghost sm" href="{{ route('admin.resources.index', ['posts', 'content_tier' => 'refresh']) }}">Review them</a>
        </div>
        <div class="panel">
            <h2>Missed URLs (404s)</h2>
            @forelse($missing as $m)
                <div style="display:flex;justify-content:space-between;gap:8px;font-size:14px;padding:4px 0"><code style="overflow:hidden;text-overflow:ellipsis">{{ $m->path }}</code><span>{{ $m->hits }}</span></div>
            @empty
                <p style="color:var(--soft)">None recorded. Old links are landing safely.</p>
            @endforelse
            <a class="btn ghost sm" href="{{ route('admin.tools') }}" style="margin-top:10px">Fix with redirects</a>
        </div>
    </div>
</div>
@endsection
