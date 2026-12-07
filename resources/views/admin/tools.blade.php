@extends('admin.layout')
@section('title', 'Migration & 404s')
@section('crumb', 'SEO / Migration & 404s')
@section('actions')
    <form method="post" action="{{ route('admin.tools.cache') }}">@csrf<button class="btn ghost sm">Clear caches</button></form>
@endsection

@section('content')
<h1>Migration & 404s</h1>

<div class="kpis">
    <div class="kpi"><span>Posts imported from WordPress</span><b>{{ $imported }}</b></div>
    <div class="kpi"><span>Active redirects</span><b>{{ $redirectCount }}</b></div>
    @foreach(['keep' => 'Keep as is', 'refresh' => 'To refresh', 'consolidate' => 'Merge or retire'] as $k => $l)
        <a class="kpi" style="text-decoration:none" href="{{ route('admin.resources.index', ['posts', 'content_tier' => $k]) }}"><span>{{ $l }}</span><b>{{ $tiers[$k] ?? 0 }}</b></a>
    @endforeach
</div>

<div class="panel">
    <h2>Before switching the domain</h2>
    <ol style="margin:0;padding-left:20px;line-height:1.9">
        <li>Run <code>php artisan indiachalk:import-wordpress</code> to bring every post across with its exact URL.</li>
        <li>Run <code>php artisan indiachalk:localise-images</code> so no image depends on the old server.</li>
        <li>Run <code>php artisan indiachalk:verify-migration --target=https://your-staging-url</code>. It checks every URL in the old sitemap and fails if any one is broken.</li>
        <li>Fix anything it reports here or in <a href="{{ route('admin.resources.index', 'redirects') }}">Redirects</a>, then switch DNS and submit <code>{{ route('sitemap') }}</code> in Google Search Console.</li>
    </ol>
</div>

<div class="panel">
    <h2>URLs visitors tried that do not exist</h2>
    <p style="color:var(--soft)">Point each one at the most relevant live page. Once mapped, it disappears from this list.</p>
    @if($missing->isEmpty())
        <p style="margin:0">Nothing recorded yet.</p>
    @else
        <table class="list">
            <thead><tr><th>Path</th><th>Hits</th><th>Last seen</th><th>Send it to</th><th></th></tr></thead>
            <tbody>
            @foreach($missing as $m)
                <tr>
                    <td><code>{{ $m->path }}</code>@if($m->referrer)<br><span style="color:var(--soft);font-size:12px">from {{ \Illuminate\Support\Str::limit($m->referrer, 60) }}</span>@endif</td>
                    <td>{{ $m->hits }}</td>
                    <td>{{ $m->last_seen_at?->diffForHumans() }}</td>
                    <td>
                        <form method="post" action="{{ route('admin.tools.map', $m) }}" style="display:flex;gap:6px">
                            @csrf
                            <input type="text" name="to_path" placeholder="/journal" required style="min-height:32px;padding:4px 8px;border:1.5px solid var(--line)" aria-label="Redirect target for {{ $m->path }}">
                            <button class="btn sm">Redirect</button>
                        </form>
                    </td>
                    <td><form method="post" action="{{ route('admin.tools.ignore', $m) }}">@csrf @method('DELETE')<button class="link-btn">Ignore</button></form></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        {{ $missing->links('admin.partials.pager') }}
    @endif
</div>
@endsection
