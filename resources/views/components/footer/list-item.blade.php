{{--
    TEDI Footer List Item.
    Port of angular/src/tedi/components/layout/footer/footer-list/footer-list-item.directive.ts
    (Angular #959; React's Footer.ListItem, #1215).

    Upstream is a directive on `li[tedi-footer-list-item]`, so the root is that
    `<li>` with the literal attribute (CONVENTIONS.md §4) and the host class.
    Use it inside tedi:footer.list.
--}}
@props([])

<li tedi-footer-list-item {{ $attributes->class(['tedi-footer-list__item']) }}>{{ $slot }}</li>
