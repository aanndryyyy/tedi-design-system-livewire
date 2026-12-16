{{--
    TEDI Map Preview.
    Port of `MapPreview` in
    react/src/community/components/map-components/map-preview/map-preview.tsx
    (CONVENTIONS.md §13; `map-preview` keeps its name, §13.8).

    A mini map in a 200×150 card with a small corner `tedi:map-button` that
    collapses it to the button alone and opens it again.

    MARKUP is upstream's: a `tedi-map-preview__container` div with
    `tedi-map-preview__container--opened` / `--closed`, holding, while open, a
    `tedi-map-preview__content-wrapper` > `tedi-map-preview__content`
    (`data-state="opened"`) around the slot, then the button: `tedi:map-button`
    size small, `hide-label`, class `tedi-map-preview__button`, icon
    `south_east` / `north_west`, label `tedi::tedi.close` / `tedi::tedi.open`
    ("Sulge" / "Ava"). `class` and other attributes go on the container.

    `data-state` is `opened` because upstream writes `opened` while its
    stylesheet keys on `open`; the vendored `[data-state=…]` rules therefore
    never match upstream either, and the content is simply shown or removed.

    STATE. `open` is the initial state (upstream's uncontrolled default is
    open). The Alpine scope keeps it as `previewOpen` (not `open`: the map
    button's tooltip scope sits between, with an `open` of its own),
    `x-modelable="previewOpen"`, so `x-model` /
    `wire:model` on the tag is upstream's controlled `isOpen` + `onToggle`, and
    every toggle also dispatches `tedi:toggle` (`detail.open`) from the
    container. While closed the content wrapper is `x-show`n away rather than
    unmounted, so the slot keeps its state; the closed-state server render
    still carries it, hidden.

    The button's icon and label follow the state: the label is an `x-text`
    span in the slot (so the tooltip and the `sr-only` name change with it)
    and the icon's ligature is rewritten by an `x-effect` on the button.

    RENDER PROPS. Upstream's `renderClosedState(toggle)` and
    `renderOpenState(toggle)` are the `closed` and `controls` named slots.
    Inside them `togglePreview()` is in scope. A `closed` slot replaces the closed
    button and is wrapped in a content-wrapper, as upstream; a `controls` slot
    replaces the open button and follows the content. Each is shown only in
    its state; the `controls` slot through a wrapper whose `display` is bound
    (`contents` or `none`), which upstream does not have.
--}}
@props([
    /** Initial open state; `x-model` / `wire:model` on the tag makes it controlled. */
    'open' => true,
])

@php
    $closedSlot = isset($closed) && $closed->isNotEmpty() ? $closed : null;
    $controlsSlot = isset($controls) && $controls->isNotEmpty() ? $controls : null;
    $openLabel = __('tedi::tedi.open');
    $closeLabel = __('tedi::tedi.close');
    // The default button shows unless the current state has a render slot.
    $buttonShown = $closedSlot && $controlsSlot ? 'false'
        : ($closedSlot ? 'previewOpen' : ($controlsSlot ? '! previewOpen' : 'true'));
@endphp

<div
    {{ $attributes->class([
        'tedi-map-preview__container',
        'tedi-map-preview__container--opened' => (bool) $open,
        'tedi-map-preview__container--closed' => ! $open,
    ]) }}
    x-data="{
        previewOpen: @js((bool) $open),
        _container: null,
        init() { this._container = this.$el },
        togglePreview() {
            this.previewOpen = ! this.previewOpen;
            this._container.dispatchEvent(new CustomEvent('tedi:toggle', { detail: { open: this.previewOpen }, bubbles: true }));
        },
    }"
    x-modelable="previewOpen"
    x-bind:class="{
        'tedi-map-preview__container--opened': previewOpen,
        'tedi-map-preview__container--closed': ! previewOpen,
    }"
>
    @if ($closedSlot)
        <div class="tedi-map-preview__content-wrapper" @if ($open) style="display: none" @endif x-show="! previewOpen">{{ $closedSlot }}</div>
    @endif
    <div class="tedi-map-preview__content-wrapper" @unless ($open) style="display: none" @endunless x-show="previewOpen">
        <div class="tedi-map-preview__content" data-state="opened">{{ $slot }}</div>
    </div>
    @if ($controlsSlot)
        <div style="display: {{ $open ? 'contents' : 'none' }}" x-bind:style="{ display: previewOpen ? 'contents' : 'none' }">{{ $controlsSlot }}</div>
    @endif
    @if ($buttonShown !== 'false')
        <tedi:map-button
            size="small"
            :icon="$open ? 'south_east' : 'north_west'"
            :hide-label="true"
            class="tedi-map-preview__button"
            x-on:click="togglePreview()"
            x-effect="$el.querySelector('.tedi-map-button__icon').textContent = previewOpen ? 'south_east' : 'north_west'"
            :x-show="$buttonShown === 'true' ? null : $buttonShown"
        ><span x-text="previewOpen ? @js($closeLabel) : @js($openLabel)">{{ $open ? $closeLabel : $openLabel }}</span></tedi:map-button>
    @endif
</div>
