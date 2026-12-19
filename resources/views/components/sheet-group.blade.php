{{--
    TEDI Sheet Group.
    Port of angular/tedi/components/overlay/sheet/sheet-group.directive.ts
    (Angular `tedi-sheet-group` / `[tediSheetGroup]`, React `Sheet.Group`).

    Gives the `tedi:sheet`s inside it shared navigation in the order they were
    opened. With two or more open, only the active one shows, and its header
    gains previous / next arrows (wrapping) and a `position / total`
    indicator. Closing the active sheet selects the next one, or the previous
    one if it was last. Switching keeps each open sheet's content and
    collapsed state. A docked (collapsed) sheet in a group leaves the page
    usable: no focus trap, no scroll lock, no closing on an outside press, and
    Escape only from inside it. A sheet nested inside another sheet's content
    does not join the outer group, as upstream.

    Upstream's directive renders nothing of its own; Blade cannot attach one
    to a consumer's element, so this is a `<div>` carrying the marker
    `data-tedi-sheet-group` and the behaviour (`tediSheetGroup`,
    resources/js/src/sheet.js). Attributes land on it — give it the layout
    classes upstream's story puts on its host (`class="flex gap-3"`).
--}}
<div {{ $attributes }} data-tedi-sheet-group x-data="tediSheetGroup">{{ $slot }}</div>
