{{--
    TEDI Map Accordion item.
    Port of `MapAccordionItem` in
    react/src/community/components/map-components/map-accordion/map-accordion-item.tsx
    (CONVENTIONS.md §13). Use inside `tedi:map-accordion`, holding a
    `tedi:map-accordion-item-header` and a `tedi:map-accordion-item-content`.

    MARKUP is upstream's: `<div data-name="map-accordion-item" id="<id>">`
    with `tedi-map-accordion__item`, `class`, `--disabled` and, while open,
    `--open` (live). Upstream's `selected` prop is declared but never used,
    so it is not ported.

    HASH. Upstream wraps the item in `HashTrigger`, which puts the id on it
    and toggles the item (unless disabled) when the URL hash names it. Here
    the item element is itself the `tediHashTrigger` scope, so there is no
    wrapper: a matching hash scrolls to it and toggles it.

    The header and content read `id` and `disabled` from here, and all three
    read the accordion's `default-open-item` (`@aware`), so the server
    renders the first open state without JS. `@aware` reaches through slots,
    so a form control in a `disabled` item's content that itself reads an
    ancestor's `disabled` (`tedi:checkbox`, `tedi:radio`, `tedi:select`)
    renders disabled too (upstream only stops the toggle), and a nested
    `tedi:map-accordion` without its own `default-open-item` takes the outer
    one's for its server render.
--}}
@props([
    /** The item id: the element id, the hash target, and the key in the accordion's open list. */
    'id',
    /** Disable the item: its toggle does nothing and the header is not focusable. */
    'disabled' => false,
])
@aware(['defaultOpenItem' => []])

@php
    $isOpen = in_array($id, (array) $defaultOpenItem, true);
@endphp

<div
    data-name="map-accordion-item"
    {{ $attributes->class([
        'tedi-map-accordion__item',
        'tedi-map-accordion__item--disabled' => (bool) $disabled,
        'tedi-map-accordion__item--open' => $isOpen,
    ]) }}
    id="{{ $id }}"
    x-data="tediHashTrigger(@js(['id' => $id, 'scrollOnMatch' => true]))"
    x-bind:class="{ 'tedi-map-accordion__item--open': isOpen(@js($id)) }"
    x-show="! collapsed"
    @unless ($disabled) x-on:tedi:hash-match.self="toggle(@js($id))" @endunless
>{{ $slot }}</div>
