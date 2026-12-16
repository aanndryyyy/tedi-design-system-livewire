{{--
    TEDI Map Button Group.
    Port of `ButtonGroup` in
    react/src/community/components/map-components/button-group/button-group.tsx
    (CONVENTIONS.md §13; React's community tree). Named `map-button-group`
    because `tedi:button-group` is the TEDI-Ready Angular component
    (CONVENTIONS.md §13.8).

    A row or column of `tedi:map-button`s drawn as one connected strip, with
    an optional prefix and suffix cell.

    A CLASS COMPONENT (src/View/Components/MapButtonGroup.php). Upstream
    `cloneElement`s each MapButton child to add `tedi-button-group__item` and
    `tedi-button-group__item--active` (its `isActive`; the source's
    `--disabled` has no rule, so CSS Modules drop it). Here every
    `tedi:map-button` rendered inside the group's slot finds the group's
    `mapButtonGroup` marker and adds those classes itself. Upstream clones
    only DIRECT children; here a map button anywhere inside the slot counts.
    Other children render as written, as upstream.

    MARKUP is upstream's, plus one element: the root `role="group"` div
    (`tedi-button-group tedi-button-group--<direction>`, `--stretch`, named by
    `aria-label`) sits in a `display: contents` wrapper carrying
    `data-tedi-map-button-group`. React's button-group module also styles
    `.tedi-button-group`, the Angular button group's class, so it is loaded
    scoped under that attribute (map-button-group.composition.scss explains
    why it cannot sit on the root itself). `display: contents` keeps the
    wrapper out of the layout. Prefix and suffix are
    `tedi-button-group__prefix|suffix` divs holding a `<span>`.

    `class` and the other attributes go on the group root, as upstream's
    `className`.

    EVENTS. `onSelectionChange(id)` is the bubbling DOM event
    `tedi:selection-change`, detail `{ id }`: the clicked map button's `id`
    (null without one), dispatched after its own click, never for a disabled
    item. Bind `x-on:tedi:selection-change` or Livewire's
    `wire:tedi:selection-change` on the group.
--}}
@props([
    // Declared for the view only: the class component resolves them
    // (see MapButtonGroup::__construct for the documentation).
    'direction' => 'horizontal',
    'stretch' => false,
    'ariaLabel' => null,
    'prefix' => null,
    'suffix' => null,
    'prefixClass' => null,
    'suffixClass' => null,
])

<div data-tedi-map-button-group style="display: contents">
    <div
        {{ $attributes->class([
            'tedi-button-group',
            'tedi-button-group--'.$direction,
            'tedi-button-group--stretch' => (bool) $stretch,
        ])->merge(array_filter([
            'role' => 'group',
            'aria-label' => $ariaLabel,
        ], fn ($value) => $value !== null && $value !== '')) }}
        x-data
        x-on:click="const item = $event.target.closest('.tedi-button-group__item'); if (item && $el.contains(item) && ! item.disabled) $dispatch('tedi:selection-change', { id: item.id || null })"
    >
        @if ($prefix !== null && $prefix !== '')
            <div @class(['tedi-button-group__prefix', $prefixClass => (bool) $prefixClass])>
                <span>{{ $prefix }}</span>
            </div>
        @endif

        {{ $slot }}

        @if ($suffix !== null && $suffix !== '')
            <div @class(['tedi-button-group__suffix', $suffixClass => (bool) $suffixClass])>
                <span>{{ $suffix }}</span>
            </div>
        @endif
    </div>
</div>
