{{--
    TEDI Footer List.
    Port of angular/src/tedi/components/layout/footer/footer-list/footer-list.component.{ts,html}
    (Angular #959; React's Footer.List, #1215, is the same component).

    Exposes a group of footer links as a list: put one tedi:footer.list-item
    per link (or per link group, such as a contact row with an icon).

    ROOT ELEMENT. The Angular selector is the element `tedi-footer-list`, whose
    host class `tedi-footer-list-host` is `display: contents`
    (CONVENTIONS.md §4). `$attributes` go on it, as on upstream's host;
    `ariaLabel` is an input there and lands on the `<ul>`.

    `separator` draws a CSS dot after each item that is followed by another on
    the same row. Upstream decides "same row" by measuring
    (`updateSeparators()`, toggling `tedi-footer-list__item--followed`);
    `tediFooterList` in resources/js/src/footer.js does the same, so without
    JS the dots stay hidden.
--}}
@props([
    /** Shows a small dot between items on the same row. */
    'separator' => false,
    /** Wraps the list in a <nav> landmark with this label. The label must be unique within the page. */
    'navigationLabel' => null,
    /** Accessible name of the list itself. */
    'ariaLabel' => null,
])

<tedi-footer-list {{ $attributes->class(['tedi-footer-list-host']) }}>@if (filled($navigationLabel))<nav aria-label="{{ $navigationLabel }}">@endif<ul
        @class([
            'tedi-footer-list',
            'tedi-footer-list--separator' => $separator,
        ])
        role="list"
        @if (filled($ariaLabel)) aria-label="{{ $ariaLabel }}" @endif
        @if ($separator) x-data="tediFooterList" @endif
    >
        {{ $slot }}
    </ul>@if (filled($navigationLabel))</nav>@endif</tedi-footer-list>
