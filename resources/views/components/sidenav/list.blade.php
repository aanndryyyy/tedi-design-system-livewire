{{--
    TEDI SideNav List.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-list/sidenav-list.component.ts
    (new in Angular 11.0.0).

    The semantic container for the menu: a real `<ul tedi-sidenav-list>`, so
    its `tedi:sidenav.item` / `tedi:sidenav.group-title` children are valid list
    children, and the nav can hold a header and a footer beside it. Before
    Angular 11 the nav rendered this list itself.
--}}
@props([])

<ul tedi-sidenav-list {{ $attributes->class(['tedi-sidenav-list']) }}>
    {{ $slot }}
</ul>
