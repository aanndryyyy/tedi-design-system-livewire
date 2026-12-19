{{--
    TEDI SideNav Dropdown List.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-dropdown-list/sidenav-dropdown-list.component.ts
    (new in Angular 11.0.0).

    The nested `<ul tedi-sidenav-dropdown-list>` that makes a
    `tedi:sidenav.dropdown-item` the parent of a 3rd level. Put it in the
    dropdown item's `children` slot, holding the child
    `tedi:sidenav.dropdown-item`s.

    `show-title` is read by the parent dropdown item, which renders the
    secondary sidenav's title; this list renders before it (Blade renders slots
    first), so the value travels up as a View\SidenavMarkers report.
--}}
@props([
    /** default|small — text size of the items when they show in a secondary sidenav. */
    'textSize' => 'default',
    /** Draw a line between the items when they show in a secondary sidenav. */
    'divided' => false,
    /** Show the parent's name as the title of the secondary sidenav. */
    'showTitle' => true,
])

<ul
    tedi-sidenav-dropdown-list
    {{ $attributes->class([
        'tedi-sidenav-dropdown-list',
        'tedi-sidenav-dropdown-list--small' => $textSize === 'small',
        'tedi-sidenav-dropdown-list--divided' => $divided,
    ]) }}
>
    {{ $slot }}
</ul>
{{ \Tedi\Livewire\View\SidenavMarkers::report('dropdown-list', ['showTitle' => (bool) $showTitle]) }}
