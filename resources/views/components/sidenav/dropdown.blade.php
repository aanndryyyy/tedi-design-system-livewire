{{--
    TEDI SideNav Dropdown.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-dropdown/sidenav-dropdown.component.{ts,html}
    (Angular 11.0.0).

    Angular 11's selector is `ul[tedi-sidenav-dropdown]`, so the root is a
    literal `<ul tedi-sidenav-dropdown>` holding `tedi:sidenav.dropdown-item`s.
    Put it in the `dropdown` slot of a `tedi:sidenav.item`; the item renders the
    `tedi-sidenav-dropdown-wrapper` around it (and, on the collapsed rail, the
    secondary sidenav's header).

    This is NOT the overlay `tedi:dropdown`: there is no CDK Overlay upstream.

    STATE. The `--open` class is the item's open state: Alpine reads
    `sidenavItemOpen` from the item's scope. The server-side value follows
    upstream's seeding and is resolved here, because this list renders before
    the item does (Blade renders slots first); the item reads it back, with
    `show-title` and whether a dropdown item in here is selected, from a
    View\SidenavMarkers report:

      - `open` on the item (port-only) wins;
      - on the expanded desktop nav: the item's `default-open`, else whether the
        item or a dropdown item in here is `selected` (`seedOpen()`);
      - in a mobile drawer that starts open: whether a dropdown item in here is
        selected (`openSelectedLevel()`);
      - otherwise closed.

    On the collapsed rail the list starts with a link to the item's own page,
    when it has one, so that page stays reachable once the item's trigger has
    become a button. Its text is the item's `label` (or its text, filled in by
    the item). In a collapsible nav that link is always rendered and x-shown
    while collapsed.
--}}
@props([
    /** default|small — text size of the items when they show in a secondary sidenav. */
    'textSize' => 'default',
    /** Draw a line between the items when they show in a secondary sidenav. */
    'divided' => false,
    /** Show the parent's name as the title of the secondary sidenav. */
    'showTitle' => true,
])
@aware([
    'collapsible' => false,
    'defaultCollapsed' => false,
    'mobile' => false,
    'mobileOpen' => false,
    // The item's props (sidenavItem?.route() etc. upstream).
    'selected' => false,
    'href' => null,
    'route' => null,
    'target' => null,
    'rel' => null,
    'label' => null,
    'defaultOpen' => null,
    'open' => null,
])

@php
    use Tedi\Livewire\View\SidenavMarkers;

    $isCollapsed = $collapsible && $defaultCollapsed && ! $mobile;
    $html = (string) $slot;
    $hasSelected = SidenavMarkers::hasClass($html, 'tedi-sidenav-dropdown-item--selected');

    if ($open !== null) {
        $isOpen = (bool) $open;
    } elseif ($mobile) {
        $isOpen = $mobileOpen && $hasSelected;
    } elseif ($isCollapsed) {
        $isOpen = false;
    } else {
        $isOpen = (bool) ($defaultOpen ?? ($selected || $hasSelected));
    }

    $parentLink = $route ?: $href;
    $renderParent = ! $mobile && $collapsible && $parentLink;
@endphp

<ul
    tedi-sidenav-dropdown
    {{ $attributes->class([
        'tedi-sidenav-dropdown',
        'tedi-sidenav-dropdown--open' => $isOpen,
        'tedi-sidenav-dropdown--small' => $textSize === 'small',
        'tedi-sidenav-dropdown--divided' => $divided,
    ]) }}
    x-bind:class="{ 'tedi-sidenav-dropdown--open': !! $data.sidenavItemOpen }"
>
    @if ($renderParent)
        <tedi:sidenav.dropdown-item
            class="tedi-sidenav-dropdown-item--parent"
            :href="$parentLink"
            :target="$target"
            :rel="$rel"
            :selected="(bool) $selected"
            x-show="$data.tediSidenavCollapsed"
            :style="$isCollapsed ? null : 'display: none'"
        >{{ $label ?? SidenavMarkers::placeholder('label') }}</tedi:sidenav.dropdown-item>
    @endif
    {{ new \Illuminate\Support\HtmlString($html) }}
</ul>
{{ SidenavMarkers::report('dropdown', ['open' => $isOpen, 'showTitle' => (bool) $showTitle, 'hasSelected' => $hasSelected]) }}
