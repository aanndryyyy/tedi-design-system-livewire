{{--
    TEDI Spinner.
    Port of angular/src/tedi/components/loader/spinner/spinner.component.{ts,html}
--}}
@props([
    /** 8|10|12|16|18|24|36|48 (Figma's sizes, Angular 11) */
    'size' => 16,
    /** primary|secondary */
    'color' => 'primary',
    /** Accessible label; when omitted the spinner is aria-hidden. */
    'label' => null,
])

@php
    // strokeWidthPx from spinner.component.ts: the Figma stroke width per size,
    // in px; scaled into the 44-unit viewBox, and the radius follows from it.
    $strokeWidthPx = [8 => 1, 10 => 1, 12 => 1.5, 16 => 2, 18 => 2, 24 => 2.5, 36 => 3, 48 => 4];
    $size = (int) $size;
    if (! isset($strokeWidthPx[$size])) {
        $size = 16;
    }
    $viewboxSize = 44;
    $strokeWidth = round($strokeWidthPx[$size] * $viewboxSize / $size, 4);
    $r = round(($viewboxSize - $strokeWidth) / 2, 4);
@endphp

{{--
    Root is the Angular selector's element (<tedi-spinner>), not a <span>, so
    rules keyed on the element match. The
    `.tedi-spinner { display: flex }` rule supplies the display, so the
    unknown-element `inline` default never applies.
--}}
<tedi-spinner
    role="status"
    aria-live="polite"
    @if ($label) aria-label="{{ $label }}" @else aria-hidden="true" @endif
    {{ $attributes->class([
        'tedi-spinner',
        'tedi-spinner--size-'.$size,
        'tedi-spinner--color-'.$color,
    ]) }}
>
    <svg viewBox="0 0 44 44" aria-hidden="true">
        <circle class="tedi-spinner--inner" cx="22" cy="22" r="{{ $r }}" stroke-width="{{ $strokeWidth }}" fill="none"></circle>
    </svg>
</tedi-spinner>
