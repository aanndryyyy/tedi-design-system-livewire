{{--
    TEDI Map Dropdown panel. INTERNAL: the floating list `tedi:map-dropdown`
    and `tedi:map-button` render inside a `<template x-teleport="body">`. Use
    those components, not this one.

    Port of `renderDropdown()` / `renderDropdownItem()` in
    react/src/community/components/map-components/map-dropdown/map-dropdown.tsx.

    MARKUP is upstream's: a `role="listbox"` div, `tabindex="-1"`,
    `aria-orientation="vertical"` (floating-ui's list navigation sets it for
    both layouts), `data-placement`, and the classes `tedi-map-dropdown`
    `tedi-map-dropdown--column|row` plus `class`. Each item is a
    `<button type="button" role="option" tabindex="-1">` with
    `tedi-map-dropdown__item`, `--active` (`isActive`) and `--disabled`
    (`isDisabled`, which also sets `disabled`), holding the item's
    `children`. With no `items`, the slot is the panel's content (upstream's
    `MapDropdown.Content` children).

    `data-tedi-map-dropdown-item` and `data-active` are this port's hooks for
    `tediMapDropdown`: the first enabled `data-active` item is upstream's
    `selectedIndex`. The item clicks are handled on the panel, after the
    item's own handlers, so an item's `x-on:click` / `wire:click` (its
    `attributes`) stays free.

    It reads `open` from the enclosing `tediMapDropdown` scope.
--}}
@props([
    /** Upstream's MapDropdownItem[]: ['children' => string|Htmlable, 'isActive' => bool, 'isDisabled' => bool, 'attributes' => array]. */
    'items' => null,
    /** column|row */
    'layout' => 'column',
    /** The floating-ui placement, mirrored to data-placement. */
    'placement' => 'bottom-start',
    /** The listbox id, which the trigger's aria-controls names. */
    'id' => null,
])

@php
    $items = is_array($items) ? array_values($items) : [];
@endphp

<div
    {{ $attributes->class([
        'tedi-map-dropdown',
        'tedi-map-dropdown--row' => $layout === 'row',
        'tedi-map-dropdown--column' => $layout !== 'row',
    ]) }}
    tabindex="-1"
    aria-orientation="vertical"
    @if ($id) id="{{ $id }}" @endif
    role="listbox"
    data-placement="{{ $placement }}"
    x-ref="panel"
    x-show="open"
    x-cloak
    x-on:keydown="panelKeydown($event)"
    x-on:click="const item = $event.target.closest('[data-tedi-map-dropdown-item]'); if (item && $el.contains(item)) itemClick([...$el.querySelectorAll('[data-tedi-map-dropdown-item]')].indexOf(item), $event)"
>
    @if ($items)
        @foreach ($items as $item)
            @php
                $itemAttributes = new \Illuminate\View\ComponentAttributeBag($item['attributes'] ?? []);
                $isDisabled = (bool) ($item['isDisabled'] ?? false);
            @endphp
            <button
                type="button"
                tabindex="-1"
                role="option"
                {{ $itemAttributes->class([
                    'tedi-map-dropdown__item',
                    'tedi-map-dropdown__item--active' => (bool) ($item['isActive'] ?? false),
                    'tedi-map-dropdown__item--disabled' => $isDisabled,
                ]) }}
                @disabled($isDisabled)
                @if ($item['isActive'] ?? false) data-active @endif
                data-tedi-map-dropdown-item
                x-on:mousemove="itemHover($el)"
            >{{ $item['children'] ?? '' }}</button>
        @endforeach
    @else
        {{ $slot }}
    @endif
</div>
