{{--
    TEDI SideNav Footer.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-footer/sidenav-footer.component.ts
    (new in Angular 11.0.0).

    Footer of `tedi:sidenav`, pinned below the menu (account or language
    actions). While the nav is collapsed it shows only its
    `tedi:sidenav.footer-collapsed` item, and is hidden when it has none, all
    by the vendored CSS. Use it only when the page has no `tedi:header`.

    `sticky` is a plain boolean: upstream also accepts a `BreakpointInput`
    (`{ xs: false, lg: true }`), resolved at runtime by `BreakpointService`,
    which is not ported (CONVENTIONS.md §7 #1).
--}}
@props([
    /** Keeps the footer in view at the bottom while a long menu scrolls. */
    'sticky' => true,
])

<div
    tedi-sidenav-footer
    {{ $attributes->class([
        'tedi-sidenav-footer',
        'tedi-sidenav-footer--sticky' => $sticky,
    ]) }}
>
    {{ $slot }}
</div>
