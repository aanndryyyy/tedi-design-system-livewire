{{--
    TEDI Sheet Trigger.
    Port of angular/tedi/components/overlay/sheet/sheet-trigger.directive.ts.

    Angular's `tediSheetTrigger` is a directive on the trigger element itself:
    it toggles the sheet on click and sets `aria-haspopup="dialog"`,
    `aria-expanded`, and `aria-controls` (the panel id, only while open).
    Blade cannot attach a directive to a slotted element, so this is a wrapper
    `<span>` carrying the click, and `tediSheet` writes the three ARIA
    attributes onto the wrapper's first element child — the element the
    directive would sit on — once Alpine boots. Put one interactive element in
    it. The wrapper carries `data-tedi-contents` (`display: contents`,
    resources/scss/_alpine.scss) so it generates no box and the child lays out
    as if it were unwrapped — as a flex item, say.
--}}
<span {{ $attributes }} data-tedi-contents data-tedi-sheet-trigger x-ref="trigger" x-on:click="toggle()">{{ $slot }}</span>
