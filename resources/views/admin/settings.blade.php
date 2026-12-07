@extends('admin.layout')
@section('title', 'Site settings')
@section('crumb', 'Settings')

@section('content')
<h1>Site settings</h1>
<form method="post" action="{{ route('admin.settings.update') }}">
    @csrf @method('PUT')
    @foreach($schema as $group => $fields)
        <div class="panel">
            <h2>{{ $group }}</h2>
            @foreach($fields as $key => $def)
                @php [$label, $type] = $def; $help = $def[2] ?? null; $val = setting($key); @endphp
                @if($type === 'image')
                    @include('admin.partials.field', ['f' => ['name' => $key, 'type' => 'image', 'label' => $label, 'help' => $help], 'name' => $key, 'value' => $val])
                @elseif($type === 'toggle')
                    <div class="f"><input type="hidden" name="{{ $key }}" value="0"><label class="toggle"><input type="checkbox" name="{{ $key }}" value="1" @checked($val === '1')> {{ $label }}</label>@if($help)<div class="help">{{ $help }}</div>@endif</div>
                @elseif($type === 'textarea')
                    <div class="f"><label for="s_{{ $key }}">{{ $label }}</label><textarea id="s_{{ $key }}" name="{{ $key }}" rows="3">{{ $val }}</textarea>@if($help)<div class="help">{{ $help }}</div>@endif</div>
                @else
                    <div class="f"><label for="s_{{ $key }}">{{ $label }}</label><input type="{{ $type === 'number' ? 'number' : 'text' }}" id="s_{{ $key }}" name="{{ $key }}" value="{{ $val }}">@if($help)<div class="help">{{ $help }}</div>@endif</div>
                @endif
            @endforeach
        </div>
    @endforeach
    <button class="btn" type="submit">Save settings</button>
</form>
@endsection
