{{--
    TEDI Map Layer item. INTERNAL: one node of `tedi:map-layer`'s tree, which
    renders it recursively. Use `tedi:map-layer`, not this component.

    Port of `renderItem()` in
    react/src/community/components/map-components/map-layer/map-layer.tsx.
    See map-layer.blade.php for the markup. It reads `checked`, `selects`,
    `check()` and `select()` from the enclosing `tediMapLayer` scope.
--}}
@props([
    /** One LayerOption. */
    'item',
])

@php
    $id = (string) $item['id'];
    $type = $item['type'] ?? 'checkbox';
    $label = (string) ($item['label'] ?? '');
    $children = array_values($item['children'] ?? []);
    $jsId = \Illuminate\Support\Js::from($id);
    $default = $item['defaultValue'] ?? null;
    $defaultValue = is_array($default) ? ($default['value'] ?? null) : $default;
@endphp

<div class="tedi-map-layer__item">
    <div class="tedi-map-layer__row">
        @if ($type === 'checkbox')
            <tedi:form.label color="primary" class="flex align-items-center gap-2">
                <tedi:checkbox
                    :id="$id"
                    :name="$id"
                    value=""
                    :checked="(bool) ($item['defaultChecked'] ?? false)"
                    x-bind:checked="checked[{{ $jsId }}]"
                    x-on:change="check({{ $jsId }}, $event.target.checked)"
                />
                {{ $label }}
            </tedi:form.label>
        @elseif ($type === 'select')
            <tedi:map-select
                :input-id="$id"
                :label="$label !== '' ? $label : null"
                :options="$item['options'] ?? []"
                :placeholder="$item['placeholder'] ?? ''"
                :value="$defaultValue"
                x-effect="$el.value = selects[{{ $jsId }}] ?? ''"
                x-on:change="select({{ $jsId }}, $event.target.value)"
            />
        @endif
        @if ($type === 'checkbox')
            <div class="tedi-map-layer__actions">
                <tedi:link icon-start="download" :underline="false" aria-label="Download" />
                <tedi:link icon-start="edit" :underline="false" aria-label="Edit" />
                <tedi:link icon-start="info" :underline="false" aria-label="Info" />
                <tedi:link icon-start="more_horiz" :underline="false" aria-label="Show more actions" />
            </div>
        @endif
    </div>

    @if ($type === 'label')
        <div class="tedi-map-layer__item">
            <div class="tedi-map-layer__label">{{ $label }}</div>
            @foreach ($children as $child)
                <tedi:map-layer-item :item="$child" />
            @endforeach
        </div>
    @else
        @foreach ($children as $child)
            <tedi:map-layer-item :item="$child" />
        @endforeach
    @endif
</div>
