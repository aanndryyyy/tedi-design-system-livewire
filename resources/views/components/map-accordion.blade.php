{{--
    TEDI Map Accordion.
    Port of `MapAccordion` in
    react/src/community/components/map-components/map-accordion/map-accordion.tsx
    (CONVENTIONS.md §13; React's community tree). Named `map-accordion`, as
    upstream; `tedi:accordion` is the TEDI-Ready one.

    The map family's accordion: dark-blue (or white) item headers with a
    toggle button, used by the left and right panels. Compose it from
    `tedi:map-accordion-item` > `tedi:map-accordion-item-header` +
    `tedi:map-accordion-item-content`.

    MARKUP is upstream's: a root `<div>` holding the items. Upstream's root
    class `tedi-map-accordion` (and the class it is given) is a class its CSS
    module has no rule for, which CSS Modules drop, so the rendered root has
    an empty class list; this port emits only the consumer's `class`.

    EXPANDER MODE (`expander-mode`, the right panel's): a full-width button
    after the items collapses the whole accordion into one dark bar reading
    "<expander-title> (<number of items>)". It is React's `<Button noStyle
    fullWidth>`: `tedi-btn--no-style tedi-map-accordion__expander-button
    no-print` (the no-style reset is restated in
    map-button/no-style.composition.scss; React's `tedi-btn--full-width` has
    no rule here and is not emitted, the expander rule sets `width: 100%`
    itself), holding a brand `keyboard_double_arrow_up` / `_down` icon. As
    upstream, the button has no accessible name. While collapsed the items
    are hidden (`x-show`; upstream unmounts them) and the bar is rendered by
    `x-if`.

    STATE (`tediMapAccordion`, resources/js/src/map-accordion.js):
    `default-open-item` is the initial list of open item ids. The root has
    `x-modelable="openItems"`, so `x-model` on the tag binds the list to a
    parent scope (upstream's controlled `openItem`). Every toggle dispatches
    `tedi:toggle-item` (detail `{ id }`) from the root, upstream's
    `onToggleItem`. The scope exposes `isOpen(id)` and `toggle(id)` to the
    items, and to anything in a header's `actions` or `close` slot.

    Upstream's `renderCloseButton(id)` is a function, which Blade cannot
    pass: write the close control into each header's `close` slot instead
    (see tedi:map-accordion-item-header).
--}}
@props([
    /** Ids of the items open at first. */
    'defaultOpenItem' => [],
    /** Add the expander button that collapses the whole accordion. */
    'expanderMode' => false,
    /** The collapsed bar's title, followed by the item count. */
    'expanderTitle' => null,
])

@php
    $config = ['open' => array_values((array) $defaultOpenItem)];
@endphp

<div {{ $attributes }} x-data="tediMapAccordion(@js($config))" x-modelable="openItems">
    {{ $slot }}
    @if ($expanderMode)
        <template x-if="collapsed">
            <div class="tedi-map-accordion__collapsed">
                <div class="tedi-map-accordion__collapsed-header" x-text="@js((string) $expanderTitle) + ' (' + itemCount() + ')'"></div>
            </div>
        </template>
        <button type="button" class="tedi-btn--no-style tedi-map-accordion__expander-button no-print" x-on:click="toggleCollapsed()">
            <tedi:icon name="keyboard_double_arrow_up" color="brand" :size="24" x-text="collapsed ? 'keyboard_double_arrow_down' : 'keyboard_double_arrow_up'" />
        </button>
    @endif
</div>
