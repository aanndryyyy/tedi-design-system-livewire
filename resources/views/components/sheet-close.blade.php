{{--
    TEDI Sheet Close.
    Port of angular/tedi/components/overlay/sheet/sheet-close.directive.ts.

    Angular's `tediSheetClose` is a directive that closes the surrounding sheet
    on click, e.g. from a footer button. Blade cannot attach a directive to a
    slotted element, but the slot is already HTML here, so this adds the
    directive's marker — `data-tedi-sheet-close`, plus any attributes passed
    to this tag — to the slot's first element, and renders no element of its
    own. `tediSheet` closes the sheet on a click inside a marked element,
    after the element's own handlers (`wire:click`, `x-on:click`) have run.

    Rendering no wrapper matters: the footer's rules are direct-child
    selectors (`--full-width > :not([tedi-sheet-footer-end])`,
    `> [tedi-sheet-footer-end]`), so the button has to be the footer's child.
    `<tedi:sheet-close tedi-sheet-footer-end>` therefore works as upstream's
    `<button tediSheetClose tedi-sheet-footer-end>` does. Attributes are added,
    not merged, so put `class` and `style` on the child itself.

    When the slot does not start with an element (text first), or `class` /
    `style` is passed (which would shadow the child's own), a
    `display: contents` wrapper `<span>` carries the marker and the
    attributes instead, as `tedi:sheet-closer` always did.
    That wrapper is the footer's child, so the footer's direct-child rules
    (`--full-width`, `tedi-sheet-footer-end`) do not reach the button on that
    path.
--}}
@php
    $html = (string) $slot;
    $marker = trim('data-tedi-sheet-close '.$attributes->toHtml());
    $count = 0;
    $marked = $attributes->hasAny(['class', 'style']) ? null : preg_replace('/^(\s*<[a-zA-Z][a-zA-Z0-9-]*)(?=[\s>\/])/', '$1 '.str_replace(['\\', '$'], ['\\\\', '\\$'], $marker), $html, 1, $count);
@endphp
@if ($count === 1)
{!! $marked !!}
@else
<span {{ $attributes }} data-tedi-contents data-tedi-sheet-close>{{ $slot }}</span>
@endif
