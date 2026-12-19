{{--
    TEDI Footer.
    Port of angular/src/tedi/components/layout/footer/footer.component.{ts,html}
    (Angular 11: responsive layout options, #841).

    Upstream projects everything but `tedi-footer-bottom` into the container
    and orders the parts with CSS (`tedi:footer.side`'s `placement` sets
    `order`), so the default slot holds the body and the sides in any order.
    The `tedi-footer-bottom` element selector becomes the named slot `bottom`.
    The named slots `start` / `end` are kept for markup written before
    Angular 11 (`[tedi-footer-start]` / `[tedi-footer-end]`, deprecated
    upstream): they render before / after the default slot. A side in `end`
    still needs `placement="end"`, as before, or its `order` moves it to the
    start.

    MOBILE LAYOUT (CONVENTIONS.md §7, resolved client-side). Upstream's
    `isMobile` is `isBelowBreakpoint(mobileBreakpoint)`, shared with every
    part through `injectFooter()`. It changes more than a class: collapsible
    sections become accordions. So, as the date field's `modal` does, it is
    resolved in the browser: the root's `tediFooter` scope keeps
    `tediFooterMobile` (and the current breakpoint, for a section's
    `iconBreakpoint`) and the parts bind to them. Without JS the footer
    renders its desktop layout, upstream's own state before the breakpoint
    observer emits. A part rendered outside a footer keeps that layout too
    (upstream falls back to `isBelowBreakpoint('sm')` there).

    Angular 8+ puts core's `no-print` utility on the `tedi-footer` host, which
    wraps upstream's inner `<footer>`. The port has the `<footer>` as its
    single root (CONVENTIONS.md §6), so it carries both, as before; no
    vendored rule keys on the `tedi-footer` element.
--}}
@props([
    /** xs|sm|md|lg|xl|xxl — below this breakpoint the footer stacks and collapsible sections become accordions. */
    'mobileBreakpoint' => 'sm',
    /** Caps the width of the content row and the bottom strip's content. Numbers (and number-only strings) are px. */
    'maxWidth' => null,
])

@php
    $maxWidthValue = \Tedi\Livewire\Tedi::footerMaxWidth($maxWidth);
@endphp

<footer
    {{ $attributes->class(['tedi-footer', 'no-print']) }}
    x-data="tediFooter({ mobileBreakpoint: @js($mobileBreakpoint) })"
>
    <div
        class="tedi-footer__container"
        @if ($maxWidthValue !== null) style="max-width: {{ $maxWidthValue }}" @endif
        x-bind:class="{ 'tedi-footer__container--mobile': tediFooterMobile }"
    >
        {{ $start ?? '' }}
        {{ $slot }}
        {{ $end ?? '' }}
    </div>

    {{ $bottom ?? '' }}
</footer>
