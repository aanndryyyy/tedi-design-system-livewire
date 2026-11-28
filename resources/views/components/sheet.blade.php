{{--
    TEDI Sheet.
    Port of angular/tedi/components/overlay/sheet/sheet.component.{ts,html}.
    Until Angular 10.0.0 shipped its own sheet this was a port of React's
    `overlays/sheet` (CONVENTIONS.md §13); Angular is now the source, and the
    React-only extras that survive are noted on each part.

    A bottom sheet: a panel that slides up from the bottom edge over a dimmed
    backdrop, optionally collapsible to just its header ("docked peek") and
    draggable between snap points.

    THE PIECES. `tedi:sheet` owns the state; inside it go
    `tedi:sheet-trigger` (Angular's `tediSheetTrigger`) and
    `tedi:sheet-content` (Angular's `<ng-template tediSheetContent>`: the
    backdrop and the panel), which holds `tedi:sheet-header`,
    `tedi:sheet-body` and `tedi:sheet-footer`. `tedi:sheet-close` (Angular's
    `tediSheetClose`) wraps anything that should close it.

    THE ROOT is Angular's `tedi-sheet` host: `class="tedi-sheet"`, which the
    stylesheet makes `display: contents`. Alpine's shared state hangs on it.
    `{{ $attributes }}` lands on it.

    BEHAVIOUR lives in `tediSheet` (resources/js/src/sheet.js — CONVENTIONS.md
    §8): open / close with upstream's transition statuses, Escape and
    outside-press dismissal, focus management, scroll lock, collapse, drag and
    snap points. Anything inside this element can drive it through the Alpine
    scope — `close()`, `toggle()`, `open`, `collapsed` (`show()` / `hide()` are
    kept as aliases) — which is what stands in for Angular's `[(open)]` and
    `[(collapsed)]` models: an `x-on:click="open = true; collapsed = true"` on
    a button inside the sheet is the Controlled Collapse story. `openChange` and
    `collapsedChange` are not re-emitted (CONVENTIONS.md §7 item 2); bind
    `x-effect` to `open` / `collapsed` instead.

    `open` and `collapsed` are the initial state. As in Angular, `collapsed`
    is kept across closing and reopening.
--}}
@props([
    /** Initial open state (Angular's `open` model). */
    'open' => false,
    /** Initial collapsed state (Angular's `collapsed` model). Kept across close and reopen. */
    'collapsed' => false,
    /** Close on a click on the backdrop — or, without a backdrop, outside the sheet. */
    'closeOnBackdropClick' => true,
    /** Close on Escape. */
    'closeOnEscape' => true,
    /** dialog|alertdialog — the panel's ARIA role. Reaches tedi:sheet-content by `aware`. */
    'role' => 'dialog',
])

@php
    $config = [
        'open' => (bool) $open,
        'collapsed' => (bool) $collapsed,
        'closeOnBackdropClick' => (bool) $closeOnBackdropClick,
        'closeOnEscape' => (bool) $closeOnEscape,
    ];
@endphp

<div {{ $attributes->class(['tedi-sheet']) }} x-data="tediSheet(@js($config))">{{ $slot }}</div>
