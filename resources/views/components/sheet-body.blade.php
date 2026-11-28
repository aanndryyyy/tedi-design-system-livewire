{{--
    TEDI Sheet Body.
    Port of angular/tedi/components/overlay/sheet/sheet-body/sheet-body.component.ts.

    The scrolling middle of the sheet. Hidden — not removed — while the sheet
    is collapsed, so form values survive a collapse, exactly as upstream.
    (Upstream's `CdkScrollable` host directive only registers the element with
    the CDK scroll dispatcher; there is nothing to port.)
--}}
@props([
    /** default|none — `none` for content that brings its own padding, e.g. tabs or a full-width list. */
    'padding' => 'default',
])

@aware([
    /** Matches tedi:sheet's default. */
    'collapsed' => false,
])

<div
    @if ($collapsed) hidden @endif
    {{ $attributes->class([
        'tedi-sheet-body',
        'tedi-sheet-body--no-padding' => $padding === 'none',
    ]) }}
    x-bind:hidden="collapsed"
>{{ $slot }}</div>
