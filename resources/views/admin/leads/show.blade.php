@extends('admin.layout')
@section('title', $lead->reference)
@section('crumb')<a href="{{ route('admin.leads.index') }}">Leads</a> / {{ $lead->reference }}@endsection
@section('actions')<a class="btn sm" href="{{ route('admin.payments.create', ['lead' => $lead->id]) }}">Request a payment</a><a class="btn ghost sm" href="mailto:{{ $lead->email }}?subject={{ rawurlencode('Your India Chalk journey ('.$lead->reference.')') }}">Reply by email</a>@if($lead->phone)<a class="btn ghost sm" href="https://wa.me/{{ preg_replace('/\D/', '', $lead->phone) }}" target="_blank">WhatsApp</a>@endif @endsection

@section('content')
<h1>{{ $lead->name ?: $lead->email }}</h1>
<p style="color:var(--soft);margin-top:-6px">{{ \App\Models\Lead::TYPES[$lead->type] ?? $lead->type }} · received {{ $lead->created_at->format('j M Y, H:i') }} ({{ $lead->created_at->diffForHumans() }})</p>

<div class="form-grid">
    <div>
        <div class="panel">
            <h2>Traveller</h2>
            <dl class="dl">
                <dt>Email</dt><dd><a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a></dd>
                @if($lead->phone)<dt>Phone</dt><dd><a href="tel:{{ $lead->phone }}">{{ $lead->phone }}</a></dd>@endif
                @if($lead->country)<dt>Travelling from</dt><dd>{{ $lead->country }}</dd>@endif
                @if($lead->travel_month)<dt>Month</dt><dd>{{ $lead->travel_month }}</dd>@endif
                @if($lead->nights)<dt>Nights</dt><dd>{{ $lead->nights }}</dd>@endif
                @if($lead->adults)<dt>Travellers</dt><dd>{{ $lead->adults }} adults{{ $lead->children ? ', '.$lead->children.' children' : '' }}</dd>@endif
                @if($lead->budget)<dt>Budget</dt><dd>{{ $lead->budget }}</dd>@endif
                @if($lead->interests)<dt>Interests</dt><dd>{{ implode(', ', $lead->interests) }}</dd>@endif
                @if($lead->context)<dt>Asked about</dt><dd>{{ $lead->context }}</dd>@endif
                @if($lead->heard_about)<dt>Heard about us</dt><dd>{{ $lead->heard_about }}</dd>@endif
                @if($lead->itinerary)<dt>Journey</dt><dd><a href="{{ $lead->itinerary->url() }}" target="_blank">{{ $lead->itinerary->title }}</a></dd>@endif
                @if($lead->experience)<dt>Experience</dt><dd><a href="{{ $lead->experience->url() }}" target="_blank">{{ $lead->experience->title }}</a></dd>@endif
                <dt>Newsletter</dt><dd>{{ $lead->consent ? 'Yes, opted in' : 'No' }}</dd>
            </dl>
        </div>

        @if($stops->isNotEmpty())
            <div class="panel">
                <h2>Their plan from the trip builder</h2>
                <ol class="plan-list">
                    @foreach($stops as $s)
                        <li><strong>{{ $s['destination'] }}</strong>, {{ $s['nights'] }} {{ \Illuminate\Support\Str::plural('night', $s['nights']) }}
                            @if($s['experiences'])<br><span style="color:var(--soft)">{{ implode(' · ', $s['experiences']) }}</span>@endif
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif

        @if($lead->message)
            <div class="panel"><h2>Message</h2><p style="white-space:pre-line;margin:0">{{ $lead->message }}</p></div>
        @endif

        <div class="panel">
            <h2>Where they came from</h2>
            <dl class="dl">
                <dt>Page</dt><dd style="word-break:break-all">{{ $lead->source_url }}</dd>
                @foreach($lead->utm ?? [] as $k => $v)<dt>{{ $k }}</dt><dd>{{ $v }}</dd>@endforeach
            </dl>
        </div>
    </div>

    <div class="form-side">
        @if($lead->payments->isNotEmpty())
            <div class="panel">
                <h2>Payments</h2>
                @foreach($lead->payments as $p)
                    <p style="margin:0 0 8px"><a href="{{ route('admin.payments.show', $p) }}">{{ $p->formatted() }} {{ $p->currency }}</a> <span class="pill {{ $p->isExpired() ? 'expired' : $p->status }}">{{ $p->statusLabel() }}</span><br><span style="color:var(--soft);font-size:13px">{{ \Illuminate\Support\Str::limit($p->description, 50) }}</span></p>
                @endforeach
            </div>
        @endif
        <form class="panel" method="post" action="{{ route('admin.leads.update', $lead) }}">
            @csrf @method('PUT')
            <div class="f">
                <label for="status">Status</label>
                <select id="status" name="status">@foreach(\App\Models\Lead::STATUSES as $k => $l)<option value="{{ $k }}" @selected($lead->status === $k)>{{ $l }}</option>@endforeach</select>
            </div>
            <div class="f">
                <label for="assigned_to">Planner</label>
                <select id="assigned_to" name="assigned_to"><option value="">Unassigned</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected($lead->assigned_to === $u->id)>{{ $u->name }}</option>@endforeach</select>
            </div>
            <div class="f"><label for="notes">Internal notes</label><textarea id="notes" name="notes" rows="8">{{ $lead->notes }}</textarea></div>
            <button class="btn" type="submit" style="width:100%;justify-content:center">Save</button>
        </form>
        <form method="post" action="{{ route('admin.leads.destroy', $lead) }}" onsubmit="return confirm('Delete this lead permanently?')">
            @csrf @method('DELETE')<button class="btn danger sm">Delete lead</button>
        </form>
    </div>
</div>
@endsection
