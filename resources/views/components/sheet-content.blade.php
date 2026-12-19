{{--
    TEDI Sheet Content.
    Port of angular/tedi/components/overlay/sheet/sheet-content.directive.ts
    and the panel template in sheet.component.html.

    Angular's `<ng-template tediSheetContent>` carries the panel's settings and
    content; `tedi-sheet` stamps it into a CDK overlay pane as the backdrop
    (`tedi-sheet__overlay`) and the panel (`tedi-sheet__panel`), with the
    drag handle and the visually hidden dismiss buttons. Behaviour is
    `tediSheet`'s (resources/js/src/sheet.js); this template hands it its
    options through `register()`.

    THE OVERLAY'S INLINE STYLE stands in for the CDK overlay: upstream's
    overlay is `position: absolute; inset: 0` inside a fixed, viewport-sized
    `cdk-overlay-pane` in the `cdk-overlay-container` (z-index 1000). This
    package has no CDK and does not re-parent (CONVENTIONS.md §11), so the
    overlay itself is made fixed, at the modal z-index, as `tedi:modal` is.

    ALWAYS MOUNTED. Angular detaches the panel after it closes unless
    `keepMounted` is set. CONVENTIONS.md §8 requires the panel in the DOM with
    its real class list, so this always behaves as `keepMounted` does: while
    closed the overlay is `hidden`, as upstream's is between closing and
    detaching, and content state survives a close. `keep-mounted` is accepted
    for parity and changes nothing. `data-status` follows upstream's statuses:
    `closed`, `initial` → `open` on the way in, `close` on the way out.

    THE DIALOG'S NAME. Upstream's header registers its title with the sheet,
    which then points `aria-labelledby` at it. Blade renders this component's
    slot before its own template, so the slot is already HTML here: the title
    `tedi:sheet-header` rendered is found in it by its
    `tedi-sheet-header__title` class and its id used. `aria-labelledby`
    overrides that, and `aria-label` applies only when there is neither — as
    upstream.

    `snap-points` are fractions of the viewport height; the panel's height,
    `min-height` and `max-height` are written inline and then owned by
    `tediSheet`, which recomputes them while dragging and on collapse. Angular's
    `snapPointChange` output is a bubbling `tedi-sheet:snap-point-change`
    event on the panel, `detail.snapPoint` the fraction snapped to.

    Initial focus is upstream's: an element with a `cdkFocusInitial`
    attribute, else the first tabbable element, else the panel. Attributes
    other than the props land on the panel, as `panel-class` does.

    IN A GROUP (`tedi:sheet-group`) only the active sheet's overlay shows;
    the others are open but `closed`. Docked there (collapsed), `aria-modal`
    turns false and the visually hidden dismiss buttons are hidden, as
    upstream drops the focus trap and them.

    NOT PORTED. The breakpoint-object form of `radius` (CONVENTIONS.md §7
    item 1) — pass a plain value.
--}}
@props([
    /** Panel id. Auto-generated when omitted. */
    'id' => null,
    /** Show the drag handle; the handle and the header then drag the sheet. */
    'showHandle' => true,
    /** Trap focus inside the sheet while it is open. */
    'trapFocus' => true,
    /** Return focus to the element that had it before the sheet opened. */
    'returnFocus' => true,
    /** Show the dimmed backdrop. Hidden while the sheet is collapsed. */
    'showOverlay' => true,
    /** Block page scrolling while the sheet is open. */
    'lockScroll' => true,
    /** Accepted for parity: the content is always kept mounted (see above). */
    'keepMounted' => false,
    /** Rest heights as fractions of the viewport, e.g. [0.4, 0.9]. */
    'snapPoints' => null,
    /** Index into the sorted snap points to open at. Defaults to the tallest. */
    'defaultSnapPoint' => null,
    /** Render visually hidden close buttons at the start and end of the panel (only with trap-focus). */
    'visuallyHiddenDismiss' => true,
    /**
     * Id of the element that labels the sheet. Defaults to the header title.
     * Angular's `ariaLabelledBy`; spelled `ariaLabelledby` because Blade camel-cases the `aria-labelledby` attribute that way.
     */
    'ariaLabelledby' => null,
    /** Accessible name for a sheet without a visible title. */
    'ariaLabel' => null,
    /** Minimum panel height, any CSS length. Not applied while collapsed. */
    'minHeight' => null,
    /** Maximum panel height, any CSS length. Ignored with snap points. Defaults to 90dvh. */
    'maxHeight' => null,
    /** default|small — padding of the header, body and footer. */
    'padding' => 'default',
    /** default|card|none — the top-corner radius. */
    'radius' => 'default',
    /** Extra class on the sheet panel. */
    'panelClass' => null,
])

@aware([
    /** Matches tedi:sheet's default. */
    'open' => false,
    /** Matches tedi:sheet's default. */
    'collapsed' => false,
    /** Matches tedi:sheet's default. */
    'role' => 'dialog',
])

@php
    $id = $id ?? \Tedi\Livewire\Tedi::id('tedi-sheet');
    $isOpen = (bool) $open;
    $isCollapsed = (bool) $collapsed;
    $status = $isOpen ? 'open' : 'closed';

    // The header's title id, read back out of the rendered slot.
    $titleId = null;
    if (preg_match_all('/<h[1-6]\b[^>]*>/', (string) $slot, $headings)) {
        foreach ($headings[0] as $heading) {
            if (preg_match('/class="[^"]*\btedi-sheet-header__title\b/', $heading) && preg_match('/\bid="([^"]+)"/', $heading, $match)) {
                $titleId = $match[1];
                break;
            }
        }
    }
    $labelledBy = $ariaLabelledby ?? $titleId;

    // The initial value of tediSheet's panelStyle getter.
    $snaps = $snapPoints ? array_values($snapPoints) : [];
    sort($snaps);
    $hasSnaps = count($snaps) > 0 && ! $isCollapsed;
    $dynamic = [];
    if ($minHeight !== null && ! $isCollapsed) {
        $dynamic[] = 'min-height: '.$minHeight;
    }
    if ($maxHeight !== null && ! $hasSnaps) {
        $dynamic[] = 'max-height: '.$maxHeight;
    }
    if ($hasSnaps) {
        $index = $defaultSnapPoint ?? count($snaps) - 1;
        $currentSnap = $snaps[max(0, min($index, count($snaps) - 1))];
        $dynamic[] = 'max-height: '.(end($snaps) * 100).'dvh';
        $dynamic[] = 'height: '.($currentSnap * 100).'dvh';
    }

    $config = [
        'showHandle' => (bool) $showHandle,
        'trapFocus' => (bool) $trapFocus,
        'returnFocus' => (bool) $returnFocus,
        'lockScroll' => (bool) $lockScroll,
        'snapPoints' => $snaps ?: null,
        'defaultSnapPoint' => $defaultSnapPoint,
        'minHeight' => $minHeight,
        'maxHeight' => $maxHeight,
    ];

    $dismiss = $trapFocus && $visuallyHiddenDismiss;

    $panelAttributes = $attributes->class([
        'tedi-sheet__panel',
        (string) $panelClass => filled($panelClass),
        'tedi-sheet__panel--padding-small' => $padding === 'small',
        'tedi-sheet__panel--draggable' => (bool) $showHandle,
        'tedi-sheet__panel--radius-card' => $radius === 'card',
        'tedi-sheet__panel--radius-none' => $radius === 'none',
    ]);
    // ->style([]) would print an empty style="".
    $panelAttributes = $dynamic ? $panelAttributes->style($dynamic) : $panelAttributes;
@endphp

<div
    @class([
        'tedi-sheet__overlay',
        // The page stays undimmed while the sheet is collapsed, so it can still be used.
        'tedi-sheet__overlay--no-overlay' => ! $showOverlay || $isCollapsed,
    ])
    @if (! $isOpen) hidden @endif
    style="position: fixed; inset: 0; z-index: var(--z-index-modal)"
    data-status="{{ $status }}"
    x-bind:class="{ 'tedi-sheet__overlay--no-overlay': {{ $showOverlay ? 'collapsed' : 'true' }} }"
    x-bind:hidden="status === 'closed'"
    x-bind:data-status="status"
    {{-- Out of the Tab order, the accessibility tree and pointer input while it animates out. --}}
    x-bind:inert="status === 'close'"
    x-on:click="onOverlayClick($event)"
>
    <div
        id="{{ $id }}"
        tabindex="-1"
        role="{{ $role }}"
        aria-modal="{{ $trapFocus ? 'true' : 'false' }}"
        @if ($labelledBy) aria-labelledby="{{ $labelledBy }}" @elseif ($ariaLabel) aria-label="{{ $ariaLabel }}" @endif
        data-status="{{ $status }}"
        {{ $panelAttributes }}
        x-ref="panel"
        x-init="register(@js($config), $el)"
        x-bind:data-status="status"
        {{-- Docked in a tedi:sheet-group the sheet stops trapping focus. --}}
        x-bind:aria-modal="trapFocusActive ? 'true' : 'false'"
        x-bind:style="panelStyle"
        x-bind:class="{ 'tedi-sheet__panel--grabbing': grabbing }"
        x-on:keydown="onPanelKeydown($event)"
        x-on:pointerdown="dragStart($event)"
        x-on:pointermove="dragMove($event)"
        x-on:pointerup="dragEnd($event)"
        x-on:pointercancel="dragCancel($event)"
        x-on:lostpointercapture="dragCancel($event)"
        x-on:contextmenu="resetDrag()"
        x-on:dragstart="nativeDragStart($event)"
    >
        @if ($dismiss)
            {{-- For touch screen reader users, who have no Escape key; kept out of the Tab order. --}}
            <button type="button" tabindex="-1" class="tedi-sheet__dismiss sr-only" x-bind:hidden="! trapFocusActive" x-on:click="close()">{{ __('tedi::tedi.close') }}</button>
        @endif
        @if ($showHandle)
            <div class="tedi-sheet__handle-zone" aria-hidden="true"><span class="tedi-sheet__handle"></span></div>
        @endif
        {{ $slot }}
        @if ($dismiss)
            <button type="button" tabindex="-1" class="tedi-sheet__dismiss sr-only" x-bind:hidden="! trapFocusActive" x-on:click="close()">{{ __('tedi::tedi.close') }}</button>
        @endif
    </div>
</div>
