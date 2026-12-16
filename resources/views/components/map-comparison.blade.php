{{--
    TEDI Map Comparison.
    Port of `Comparison` in
    react/src/community/components/map-components/comparison/comparison.tsx
    (CONVENTIONS.md §13, §13.8: `comparison` → `map-comparison`).

    Two map layers stacked in one box, the left one clipped at a draggable
    divider so the right one shows beside it. From the `md` breakpoint up the
    divider is vertical; below it, horizontal (the left layer on top).

    MARKUP is upstream's: a `tedi-comparison__wrapper` div with
    `tedi-comparison__wrapper--<position>` and an inline `width`, `height`,
    `position`, `overflow: hidden` and `touch-action: none`, holding the
    right layer, then the left layer (both `tedi-comparison__layer`, the
    `primary` one also `tedi-comparison__primary`, the left one with an
    inline `clip-path`), then the `tedi-comparison__drag-indicator` (inline
    `left`, or `top` below `md`) with the `__drag-line`, the `__drag-handle`
    and its `code` icon (`tedi:icon` size 18, class
    `tedi-comparison__drag-handle__icon`), and with `closable` the close
    button. `class` and other attributes go on the wrapper.

    The layers are the `left` and `right` named slots. `data-tedi-map-comparison`
    on the left layer is the behaviour's handle; upstream has none.

    INTERACTION (`tediMapComparison`, resources/js/src/map-comparison.js): a
    press anywhere in the box moves the divider there and a drag follows the
    pointer (mouse with the primary button held, or touch), as upstream.
    Upstream has no keyboard handling and no ARIA role on the divider, and
    neither has the port. The server render puts the divider at 50% on the
    desktop axis; the behaviour switches the axis on load below `md`.

    `closable` is upstream's `onClose`: it renders the close button
    (`tedi:button` variant secondary, icon-only `close`, class
    `tedi-comparison__close-button`, accessible name `tedi::tedi.close`),
    which dispatches `tedi:close` from the wrapper. A press on it also moves
    the divider, as upstream's mousedown handler on the wrapper does.

    Upstream's close button is React's `Button` with `icon`; the Angular
    `tedi:button` draws the same icon-only secondary button. Its icon is
    passed as the slot, at React's 18px (the Angular default button's
    `icon-start` is 24px).
--}}
@props([
    /** left|right — the layer drawn with the accent outline. */
    'primary' => null,
    /** Width: a CSS length, or a number of px. Default 100%. */
    'width' => null,
    /** Height: a CSS length, or a number of px. Default 100%. */
    'height' => null,
    /** relative|absolute|fixed|static — the wrapper's CSS position. */
    'position' => 'relative',
    /** Render the close button, which dispatches `tedi:close` (upstream: passing onClose). */
    'closable' => false,
])

@php
    $position = in_array($position, ['relative', 'absolute', 'fixed', 'static'], true) ? $position : 'relative';
    $length = fn ($value) => $value === null || $value === ''
        ? '100%'
        : (is_int($value) || is_float($value) ? $value.'px' : (string) $value);
    $left = $left ?? '';
    $right = $right ?? '';
@endphp

<div
    {{ $attributes->class([
        'tedi-comparison__wrapper',
        'tedi-comparison__wrapper--'.$position,
    ])->style([
        'width: '.$length($width),
        'height: '.$length($height),
        'position: '.$position,
        'overflow: hidden',
        'touch-action: none',
    ]) }}
    x-data="tediMapComparison"
    x-on:mousedown="mousedown($event)"
    x-on:mousemove="mousemove($event)"
    x-on:touchstart="touch($event)"
    x-on:touchmove="touch($event)"
>
    <div @class(['tedi-comparison__layer', 'tedi-comparison__primary' => $primary === 'right'])>{{ $right }}</div>
    <div @class(['tedi-comparison__layer', 'tedi-comparison__primary' => $primary === 'left']) style="clip-path: inset(0 50% 0 0)" data-tedi-map-comparison="left">{{ $left }}</div>
    <div class="tedi-comparison__drag-indicator" style="left: 50%">
        <div class="tedi-comparison__drag-line"></div>
        <div class="tedi-comparison__drag-handle">
            <tedi:icon name="code" :size="18" class="tedi-comparison__drag-handle__icon" />
        </div>
        @if ($closable)
            <tedi:button
                variant="secondary"
                :icon-only="true"
                :aria-label="__('tedi::tedi.close')"
                class="tedi-comparison__close-button"
                x-on:click="close()"
            ><tedi:icon name="close" :size="18" color="inherit" /></tedi:button>
        @endif
    </div>
</div>
