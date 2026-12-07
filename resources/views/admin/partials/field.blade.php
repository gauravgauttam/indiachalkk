{{-- One admin form field. $f = definition, $name = input name, $value = current value. --}}
@php
    $id = 'f_'.preg_replace('/[^a-z0-9_]/i', '_', $name);
    $type = $f['type'];
    $label = $f['label'] ?? ucfirst($f['name']);
@endphp
<div class="f {{ !empty($f['small']) ? 'small' : '' }}">
@switch($type)
    @case('text')
    @case('password')
        <label for="{{ $id }}">{{ $label }}</label>
        <input type="{{ $type === 'password' ? 'password' : 'text' }}" id="{{ $id }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : $value }}" @if(!empty($f['readonly'])) readonly @endif @if($type === 'password') autocomplete="new-password" @endif>
        @break

    @case('slug')
        <label for="{{ $id }}">{{ $label }}</label>
        <div class="prefix">@isset($f['prefix'])<span>{{ $f['prefix'] }}</span>@endisset<input type="text" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" data-slug-from="{{ $f['from'] }}" pattern="[a-z0-9]+(?:-[a-z0-9]+)*"></div>
        @break

    @case('textarea')
        <label for="{{ $id }}">{{ $label }}</label>
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $f['rows'] ?? 4 }}">{{ $value }}</textarea>
        @break

    @case('lines')
        <label for="{{ $id }}">{{ $label }}</label>
        <textarea id="{{ $id }}" name="{{ $name }}" rows="5">{{ is_array($value) ? implode("\n", $value) : $value }}</textarea>
        @break

    @case('editor')
        <label for="{{ $id }}">{{ $label }}</label>
        <textarea id="{{ $id }}" name="{{ $name }}" data-editor>{{ $value }}</textarea>
        @break

    @case('number')
        <label for="{{ $id }}">{{ $label }}</label>
        <input type="number" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" step="{{ $f['step'] ?? '1' }}">
        @break

    @case('datetime')
        <label for="{{ $id }}">{{ $label }}</label>
        <input type="datetime-local" id="{{ $id }}" name="{{ $name }}" value="{{ $value ? \Illuminate\Support\Carbon::parse($value)->format('Y-m-d\TH:i') : '' }}">
        @break

    @case('toggle')
        <input type="hidden" name="{{ $name }}" value="0">
        <label class="toggle"><input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="1" @checked((bool) $value)> {{ $label }}</label>
        @break

    @case('select')
        <label for="{{ $id }}">{{ $label }}</label>
        <select id="{{ $id }}" name="{{ $name }}">
            @if(!empty($f['nullable']) || isset($f['model']))<option value="">None</option>@endif
            @foreach(\App\Http\Controllers\Admin\ResourceController::options($f) as $v => $l)
                <option value="{{ $v }}" @selected((string) $value === (string) $v)>{{ $l }}</option>
            @endforeach
        </select>
        @break

    @case('multiselect')
        <span class="lbl">{{ $label }}</span>
        @php $selected = array_map('strval', (array) $value); @endphp
        <div class="checklist" data-checklist>
            <input type="search" placeholder="Filter" aria-label="Filter {{ strtolower($label) }}">
            <div class="opts">
                <input type="hidden" name="{{ $name }}[]" value="" disabled>
                @foreach(\App\Http\Controllers\Admin\ResourceController::options($f) as $v => $l)
                    <label><input type="checkbox" name="{{ $name }}[]" value="{{ $v }}" @checked(in_array((string) $v, $selected, true))> {{ $l }}</label>
                @endforeach
            </div>
        </div>
        @break

    @case('color')
        <span class="lbl">{{ $label }}</span>
        <div class="colors">
            @foreach($f['options'] as $hex => $l)
                <label title="{{ $l }}"><input type="radio" name="{{ $name }}" value="{{ $hex }}" @checked(strtoupper((string) $value) === strtoupper($hex))><span style="background:{{ $hex }}"></span><span class="sr-only" style="position:absolute;width:1px;height:1px;overflow:hidden">{{ $l }}</span></label>
            @endforeach
        </div>
        @break

    @case('image')
        <span class="lbl">{{ $label }}</span>
        <div class="img-field" data-image-field>
            <div class="preview" data-preview style="{{ $value ? 'background-image:url('.e(img($value)).')' : '' }}">{{ $value ? '' : 'No image yet' }}</div>
            <div class="row">
                <input type="text" name="{{ $name }}" value="{{ $value }}" placeholder="Upload, choose or paste a URL" aria-label="{{ $label }} path">
            </div>
            <div class="row">
                <label class="btn ghost sm" style="cursor:pointer">Upload<input type="file" accept="image/*" hidden data-upload></label>
                <button class="btn ghost sm" type="button" data-library>Library</button>
                <button class="btn ghost sm" type="button" data-clear-img>Remove</button>
            </div>
        </div>
        @break

    @case('gallery')
        <span class="lbl">{{ $label }}</span>
        <div class="gallery-field" data-gallery data-name="{{ $name }}[]">
            <div class="items" data-items>
                @foreach((array) $value as $g)
                    <div class="item" style="background-image:url('{{ img($g) }}')"><input type="hidden" name="{{ $name }}[]" value="{{ $g }}"><button type="button" aria-label="Remove image" data-remove>&times;</button></div>
                @endforeach
            </div>
            <label class="btn ghost sm" style="cursor:pointer">Add images<input type="file" accept="image/*" multiple hidden data-upload-many></label>
        </div>
        @break

    @case('repeater')
        <span class="lbl">{{ $label }}</span>
        @php $rows = is_array($value) ? array_values($value) : []; @endphp
        <div class="repeater" data-repeater data-name="{{ $name }}">
            <div data-rows>
                @foreach($rows as $i => $row)
                    @include('admin.partials.repeater-row', ['f' => $f, 'name' => $name, 'i' => $i, 'row' => $row])
                @endforeach
            </div>
            <template data-template>
                @include('admin.partials.repeater-row', ['f' => $f, 'name' => $name, 'i' => '__I__', 'row' => []])
            </template>
            <button class="btn ghost sm" type="button" data-add-row>{{ $f['add'] ?? 'Add row' }}</button>
        </div>
        @break
@endswitch
@isset($f['help'])<div class="help">{{ $f['help'] }}</div>@endisset
@error($name)<div class="help" style="color:var(--red)">{{ $message }}</div>@enderror
</div>
