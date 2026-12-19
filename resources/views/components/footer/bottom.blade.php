{{--
    TEDI Footer Bottom.
    Port of angular/src/tedi/components/layout/footer/footer-bottom/footer-bottom.component.{ts,html}

    Goes in tedi:footer's `bottom` named slot. The inner strip takes the
    footer's `maxWidth` (upstream reads the footer's `maxWidthValue`), through
    `@aware`, so it is resolved exactly as the footer resolves it.

    `separator` puts a dot between the directly slotted items. Upstream draws
    them in `syncDots()` / `positionDots()` (a span per gap, measured, shown
    only between items on the same row); `tediFooterBottom` in
    resources/js/src/footer.js does the same, so the dots exist only with JS.
    For a list of links, prefer a tedi:footer.list with its own `separator`.

    ROOT ELEMENT. The Angular selector is the element `tedi-footer-bottom`
    (CONVENTIONS.md §4); the class rule sets `display`. `tedi-footer-bottom--mobile`
    is bound off the enclosing `tediFooter` scope (see footer.blade.php).
--}}
@props([
    /** Shows a dot between items. */
    'separator' => false,
])

@aware(['maxWidth' => null])

@php
    $maxWidthValue = \Tedi\Livewire\Tedi::footerMaxWidth($maxWidth);
@endphp

<tedi-footer-bottom
    {{ $attributes->class(['tedi-footer-bottom']) }}
    x-bind:class="{ 'tedi-footer-bottom--mobile': $data.tediFooterMobile === true }"
>
    <div
        @class([
            'tedi-footer-bottom__inner',
            'tedi-footer-bottom__inner--with-separators' => $separator,
        ])
        @if ($maxWidthValue !== null) style="max-width: {{ $maxWidthValue }}" @endif
        @if ($separator) x-data="tediFooterBottom" @endif
    >
        {{ $slot }}
    </div>
</tedi-footer-bottom>
