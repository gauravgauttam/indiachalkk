<div class="row-item" data-row>
    <div class="row-head">
        <strong data-row-title>{{ $row['title'] ?? $row['question'] ?? (is_numeric($i) ? 'Item '.($i + 1) : 'New item') }}</strong>
        <div class="row-tools">
            <button type="button" data-row-up aria-label="Move up">&uarr;</button>
            <button type="button" data-row-down aria-label="Move down">&darr;</button>
            <button type="button" data-row-remove aria-label="Remove">&times;</button>
        </div>
    </div>
    <div class="sub-grid">
        @foreach($f['fields'] as $sub)
            <div class="{{ in_array($sub['type'], ['editor', 'textarea', 'multiselect'], true) ? 'wide' : '' }}">
                @include('admin.partials.field', [
                    'f' => $sub + ($i === '__I__' && $sub['type'] === 'editor' ? ['template' => true] : []),
                    'name' => $name.'['.$i.']['.$sub['name'].']',
                    'value' => $row[$sub['name']] ?? ($sub['default'] ?? null),
                ])
            </div>
        @endforeach
    </div>
</div>
