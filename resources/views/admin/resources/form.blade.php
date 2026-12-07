@extends('admin.layout')
@php
    $isNew = ! $item->exists;
    $main = array_filter($r['fields'], fn ($f) => empty($f['side']) && $f['type'] !== 'seo');
    $side = array_filter($r['fields'], fn ($f) => ! empty($f['side']));
    $hasSeo = collect($r['fields'])->contains('type', 'seo');
    $titleField = $r['fields'][0]['name'];
@endphp
@section('title', $isNew ? 'Add '.$r['singular'] : ($item->{$titleField} ?? 'Edit'))
@section('crumb')<a href="{{ route('admin.resources.index', $r['key']) }}">{{ $r['label'] }}</a> / {{ $isNew ? 'New' : \Illuminate\Support\Str::limit($item->{$titleField}, 50) }}@endsection
@section('actions')
    @if(!$isNew && isset($r['view']))<a class="btn ghost sm" href="{{ ($r['view'])($item) }}" target="_blank">Preview</a>@endif
@endsection

@section('content')
<h1>{{ $isNew ? 'Add '.$r['singular'] : 'Edit '.$r['singular'] }}</h1>

<form method="post" action="{{ $isNew ? route('admin.resources.store', $r['key']) : route('admin.resources.update', [$r['key'], $item->getKey()]) }}" data-resource-form>
    @csrf
    @unless($isNew) @method('PUT') @endunless

    <div class="form-grid">
        <div>
            <div class="panel">
                @foreach($main as $f)
                    @include('admin.partials.field', ['f' => $f, 'name' => $f['name'], 'value' => old($f['name'], $f['type'] === 'multiselect' && !empty($f['relation']) ? ($item->exists ? $item->{$f['relation']}->pluck('id')->all() : []) : ($item->{$f['name']} ?? $f['default'] ?? null))])
                @endforeach
            </div>

            @if($hasSeo)
                <details class="box" {{ $errors->hasAny(['seo_title', 'meta_description']) ? 'open' : '' }}>
                    <summary>Search & sharing</summary>
                    <div class="seo-preview" data-seo-preview>
                        <div class="t" data-seo-t>{{ $item->seo_title ?: ($item->{$titleField} ?? 'Page title') }} | India Chalk</div>
                        <div class="u">{{ isset($r['view']) && $item->exists ? ($r['view'])($item) : url('/') }}</div>
                        <div class="d" data-seo-d>{{ $item->meta_description ?: 'The description that appears in Google results.' }}</div>
                    </div>
                    <div class="f"><label for="seo_title">SEO title <span class="counter" data-count="seo_title" data-max="60"></span></label><input type="text" id="seo_title" name="seo_title" value="{{ old('seo_title', $item->seo_title) }}" maxlength="190"><div class="help">Leave empty to use the title. Aim for 50–60 characters.</div></div>
                    <div class="f"><label for="meta_description">Meta description <span class="counter" data-count="meta_description" data-max="158"></span></label><textarea id="meta_description" name="meta_description" rows="3" maxlength="320">{{ old('meta_description', $item->meta_description) }}</textarea><div class="help">One or two sentences, around 150 characters, that make someone want to click.</div></div>
                    @include('admin.partials.field', ['f' => ['name' => 'og_image', 'type' => 'image', 'label' => 'Social sharing image', 'help' => 'Defaults to the hero image. 1200 × 630 works best.'], 'name' => 'og_image', 'value' => old('og_image', $item->og_image)])
                    <div class="f"><label for="canonical_url">Canonical URL</label><input type="text" id="canonical_url" name="canonical_url" value="{{ old('canonical_url', $item->canonical_url) }}"><div class="help">Only if this content also lives elsewhere. Usually leave empty.</div></div>
                    <div class="f"><label class="toggle"><input type="checkbox" name="noindex" value="1" @checked(old('noindex', $item->noindex))> Hide from search engines (noindex)</label></div>
                </details>
            @endif
        </div>

        <div class="form-side">
            <div class="panel">
                <button class="btn" type="submit" style="width:100%;justify-content:center;margin-bottom:16px">{{ $isNew ? 'Create '.$r['singular'] : 'Save changes' }}</button>
                @foreach($side as $f)
                    @include('admin.partials.field', ['f' => $f, 'name' => $f['name'], 'value' => old($f['name'], $f['type'] === 'multiselect' && !empty($f['relation']) ? ($item->exists ? $item->{$f['relation']}->pluck('id')->all() : []) : ($item->{$f['name']} ?? $f['default'] ?? null))])
                @endforeach
                @unless($isNew)
                    <p style="color:var(--soft);font-size:13px;margin:0">Last saved {{ $item->updated_at?->diffForHumans() }}</p>
                @endunless
            </div>
        </div>
    </div>
</form>

@unless($isNew)
    <form method="post" action="{{ route('admin.resources.destroy', [$r['key'], $item->getKey()]) }}" onsubmit="return confirm('Delete this {{ $r['singular'] }}? This cannot be undone.')" style="margin-top:8px">
        @csrf @method('DELETE')
        <button class="btn danger sm">Delete {{ $r['singular'] }}</button>
        @if($r['key'] === 'posts')<span style="color:var(--soft);font-size:13px;margin-left:8px">Its URL will redirect to the journal so no visitor hits a dead end.</span>@endif
    </form>
@endunless
@endsection
