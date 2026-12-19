{{--
    TEDI Footer Body.
    Port of angular/src/tedi/components/layout/footer/footer-body/footer-body.component.ts

    `columns` lays the sections out as a grid (`tedi-footer-body--grid` plus
    the `--_columns` custom property the vendored SCSS reads). Upstream drops
    the grid below the footer's `mobileBreakpoint`; here the class is bound
    off the enclosing `tediFooter` scope (see footer.blade.php), as are
    `tedi-footer-body--mobile` and `tedi-footer-body--compact`. Upstream sets
    `--compact` when any section below it is an open accordion candidate
    (`contentChildren(FooterSectionComponent, { descendants: true })` with
    `applyCollapse()`); Blade cannot see its slot's components, so the binding
    asks the DOM for a collapsible section (`data-tedi-footer-collapsible`,
    which tedi:footer.section emits) once the footer is mobile.

    Not ported (CONVENTIONS.md §7): the `xs`…`xxl` breakpoint inputs
    (`FooterBodyInputs`). Only the base `columns` is accepted.

    ROOT ELEMENT. The Angular selector is the element `tedi-footer-body`, so per
    CONVENTIONS.md §4 that is the root (the class rule sets `display`).
--}}
@props([
    /** Lays sections out as a grid of up to this many equal columns. Ignored below the footer's mobileBreakpoint. */
    'columns' => null,
])

@php
    $gridColumns = is_numeric($columns) && (int) $columns >= 1 ? (int) $columns : null;
@endphp

<tedi-footer-body
    {{ $attributes->class([
        'tedi-footer-body',
        'tedi-footer-body--grid' => $gridColumns !== null,
    ])->style(['--_columns: '.$gridColumns => $gridColumns !== null]) }}
    x-bind:class="{
        'tedi-footer-body--mobile': $data.tediFooterMobile === true,
        'tedi-footer-body--compact': $data.tediFooterMobile === true && $el.querySelector('[data-tedi-footer-collapsible]') !== null,
        @if ($gridColumns !== null)'tedi-footer-body--grid': $data.tediFooterMobile !== true, @endif
    }"
>
    {{ $slot }}
</tedi-footer-body>
