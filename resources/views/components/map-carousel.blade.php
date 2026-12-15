{{--
    TEDI Map Carousel — DEPRECATED upstream.
    Port of `Carousel` in
    react/src/community/components/map-components/carousel/carousel.tsx
    (CONVENTIONS.md §13, §13.8: `carousel` → `map-carousel`).

    Upstream marks it deprecated (story status `deprecated`,
    `ExistsInTediReady`): use `tedi:carousel` with a bounded, non-looping
    content and overlay navigation instead, which also has keyboard and
    screen-reader support. This one has neither, as upstream.

    A row of items, `item-count-shown` of them visible at a time, scrolled one
    item per click by two floating arrow buttons at the edges. The arrows are
    disabled at either end; there is no keyboard handling, swipe or looping.

    MARKUP is upstream's: a `tedi-carousel__wrapper` div (plus `class`)
    holding the previous button, a `tedi-carousel__viewport` >
    `tedi-carousel__carousel-track` (inline `transform: translateX(-N%)`) with
    the items, and the next button. Each item is a `tedi:map-carousel-item`:
    upstream wraps every child in a `tedi-carousel__item` div with an inline
    `flex: 0 0 <100 / item-count-shown>%`, which Blade cannot do to a slot,
    so the consumer writes the wrapper (CONVENTIONS.md §13.5).

    The buttons are `tedi:floating-button` variant secondary, icon-only, with
    the `west` / `east` icon, the `tedi-carousel__navigation-button` and
    `tedi-carousel__prev` / `__next` classes, and upstream's English
    accessible names "Prev" / "Next" (upstream renders them as hidden button
    text; here they are `aria-label`s). Upstream's are React's
    FloatingButton; the Angular one this package ships draws the same
    secondary circle. Its inline `position: fixed` is overridden by the
    module's `position: absolute !important`, as upstream.

    The item count is read from the rendered slot server-side (so the next
    button's first-paint `disabled` is right) and from the DOM in the
    browser. A carousel nested inside an item would be counted with it.
--}}
@props([
    /** Number of items visible at once; each item is 100 / this % wide. */
    'itemCountShown' => 1,
])

@php
    $shown = max(1, (int) $itemCountShown);
    $slotHtml = (string) $slot;
    $total = substr_count($slotHtml, 'data-tedi-map-carousel-item');
@endphp

<div
    {{ $attributes->class(['tedi-carousel__wrapper']) }}
    x-data="{
        scrollIndex: 0,
        shown: {{ $shown }},
        total: {{ $total }},
        init() {
            this.total = this.$root.querySelectorAll(':scope > .tedi-carousel__viewport > .tedi-carousel__carousel-track > [data-tedi-map-carousel-item]').length;
        },
        next() { if (this.scrollIndex + this.shown < this.total) this.scrollIndex++ },
        prev() { if (this.scrollIndex > 0) this.scrollIndex-- },
    }"
>
    <tedi:floating-button
        variant="secondary"
        :icon-only="true"
        icon-start="west"
        aria-label="Prev"
        class="tedi-carousel__navigation-button tedi-carousel__prev"
        :disabled="true"
        x-on:click="prev()"
        x-bind:disabled="scrollIndex === 0"
    />

    <div class="tedi-carousel__viewport">
        <div class="tedi-carousel__carousel-track" style="transform: translateX(-0%)" x-bind:style="{ transform: `translateX(-${(100 / shown) * scrollIndex}%)` }">{{ $slot }}</div>
    </div>

    <tedi:floating-button
        variant="secondary"
        :icon-only="true"
        icon-start="east"
        aria-label="Next"
        class="tedi-carousel__navigation-button tedi-carousel__next"
        :disabled="$shown >= $total"
        x-on:click="next()"
        x-bind:disabled="scrollIndex + shown >= total"
    />
</div>
