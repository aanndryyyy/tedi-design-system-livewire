{{--
    TEDI Sheet Footer.
    Port of angular/tedi/components/overlay/sheet/sheet-footer/sheet-footer.component.ts.

    The action row; its children are placed by `align`. Put the
    `tedi-sheet-footer-end` attribute on the elements that should sit at the
    end edge, e.g. an overflow menu button — the rest then align to the start
    and `align` no longer applies. The stylesheet's rules are direct-child
    selectors, so put the attribute on the footer's own children
    (`<tedi:button tedi-sheet-footer-end>`, `<tedi:sheet-close tedi-sheet-footer-end>`).
    Hidden while the sheet is collapsed, like the body.

    DEPRECATED — the `end` slot. React's `endSlot`, kept so existing markup
    works: its content is rendered in one `tedi-sheet-footer-end` element that
    lays the items out in a row with the footer's own gap. Prefer the
    attribute.
--}}
@props([
    /** left|center|right — ignored when an element has `tedi-sheet-footer-end`. */
    'align' => 'left',
    /** Stretch the actions to share the footer width equally; `tedi-sheet-footer-end` elements keep their own width. */
    'fullWidth' => false,
])

@aware([
    /** Matches tedi:sheet's default. */
    'collapsed' => false,
])

<div
    @if ($collapsed) hidden @endif
    {{ $attributes->class([
        'tedi-sheet-footer',
        'tedi-sheet-footer--'.$align,
        'tedi-sheet-footer--full-width' => (bool) $fullWidth,
    ]) }}
    x-bind:hidden="collapsed"
>{{ $slot }}@if (isset($end) && trim((string) $end) !== '')<div tedi-sheet-footer-end style="display: flex; gap: var(--button-gutter-x); align-items: center">{{ $end }}</div>@endif</div>
