{{--
    TEDI SideNav (root).
    Port of angular/src/tedi/components/layout/sidenav/sidenav.component.{ts,html}
    and angular/src/tedi/services/sidenav/sidenav.service.ts (Angular 11.0.0).

    Angular's selector is the attribute form `nav[tedi-sidenav]`, so the root is
    a literal `<nav tedi-sidenav>` (CONVENTIONS.md §4). Since Angular 11 the nav
    hosts arbitrary content: the items go in `tedi:sidenav.list`
    (`ul[tedi-sidenav-list]`), beside an optional `tedi:sidenav.header` and
    `tedi:sidenav.footer`.

    STATE. Upstream's root `SideNavService` becomes the `tediSidenav` Alpine
    scope on this element (resources/js/src/sidenav.js): collapse, the open
    items and 3rd levels, the mobile drawer, the secondary sidenav. Items and
    dropdown items are descendants and use it through Alpine's data stack; the
    toggle and the overlay are siblings and use window events (see the JS).
    The server renders the state the props describe, with every class in the
    real `class` attribute (§8); Alpine takes over from there.

    - `isMobile()` is the `mobile` prop: Angular computes it from
      `BreakpointService` and `desktopBreakpoint`, which a server render cannot
      (§7 #1). `desktopBreakpoint` is therefore not declared.
    - `isCollapsed()` starts as `collapsible && default-collapsed` (never while
      mobile) and is then Alpine's.
    - `isMobileOpen()` starts as `mobile-open`.
    - Which items start open follows upstream's seeding: on the expanded
      desktop nav an item opens when `default-open` says so, or else when it or
      a dropdown item under it is `selected`; in a mobile drawer that starts
      open, the levels down to the selected dropdown item are drilled open
      (`openSelectedLevel()`). `isMobileItemOpen()`,
      `isMobileDropdownItemOpen()` and the back button's parent text are read
      back from what the items rendered (View\SidenavMarkers), because the
      items render before this template does.

    COLLAPSING IN THE BROWSER. Upstream re-renders the items when the nav
    collapses (tooltips, a linked parent turning into a button, the secondary
    sidenav's header). A collapsible nav's items therefore render both the
    expanded and the collapsed branch, and Alpine shows the one that applies;
    a nav without `collapsible` can never collapse, so its items render only
    the expanded markup. The same holds for the mobile drill-down: a mobile
    item renders both its trigger and the heading it becomes when opened.

    `aria-label` is a plain attribute (upstream's `ariaLabel` input and the
    static attribute both end up as the attribute).
--}}
@props([
    /** Draws a divider line between items. */
    'divided' => true,
    /** default|medium|compact — density of the items on desktop (72/56/40px). The mobile menu has its own. */
    'density' => 'default',
    /** default|small — text size of the items on desktop; `small` applies to `medium` and `compact` only. */
    'textSize' => 'default',
    /** Is navigation collapsible in desktop? */
    'collapsible' => false,
    /** Whether the nav starts collapsed on desktop; needs `collapsible`. */
    'defaultCollapsed' => false,
    /** Shows icons only while collapsed, without the item labels. */
    'collapsedIconsOnly' => false,
    /** Shows an item's icon in the heading of its mobile subitem view. */
    'showMobileHeadingIcon' => false,
    /** 0|100|200|300 — ms the pointer stays on a collapsed rail item before its tooltip opens. */
    'tooltipDelay' => 300,
    /** Dims the page behind an open secondary sidenav. */
    'showSecondaryOverlay' => true,
    /** Text of the mobile "back to main menu" button; defaults to the translation. */
    'backToMainMenuLabel' => null,
    /** Text of the mobile "back to parent menu" button; defaults to the parent item's text. */
    'backToParentMenuLabel' => null,
    /** SideNavService.isMobile() as an explicit prop (§5/§7 — no viewport at render time). */
    'mobile' => false,
    /** SideNavService.isMobileOpen() — does the mobile drawer start open? */
    'mobileOpen' => false,
])

@php
    use Tedi\Livewire\View\SidenavMarkers;

    $isCollapsed = $collapsible && $defaultCollapsed && ! $mobile;
    $isDrawerOpen = $mobile && $mobileOpen;

    $html = (string) $slot;

    // openItemText(): the items that render open report their text.
    $openItemText = '';
    while (($report = SidenavMarkers::take('open-item', $html)) !== null) {
        $openItemText = $openItemText !== '' ? $openItemText : (string) ($report['text'] ?? '');
    }

    $mobileItemOpen = $mobile && SidenavMarkers::hasClass($html, 'tedi-sidenav-dropdown--open');
    $mobileDropdownItemOpen = $mobile && SidenavMarkers::hasClass($html, 'tedi-sidenav-dropdown-parent--open');
    $hasHeader = SidenavMarkers::hasClass($html, 'tedi-sidenav-header');

    // Items rendered before the open one could not know to hide.
    $html = SidenavMarkers::fill('hidden', $html, $mobileItemOpen ? 'tedi-sidenav-item--hidden' : '');

    $showFloatingCollapse = ! $hasHeader || $isCollapsed;

    $backToMainText = $backToMainMenuLabel ?: __('tedi::tedi.sidenav.backToMainMenu');

    $collapseLabel = fn (bool $collapsed) => __('tedi::tedi.sidenav.collapse.'.($collapsed ? 'true' : 'false'));
@endphp

<nav
    tedi-sidenav
    {{ $attributes->class([
        'tedi-sidenav',
        'no-print',
        'tedi-sidenav--'.($mobile ? 'default' : $density),
        'tedi-sidenav--text-small' => ! $mobile && $textSize === 'small',
        'tedi-sidenav--divided' => $divided,
        'tedi-sidenav--collapsed' => $isCollapsed,
        'tedi-sidenav--icons-only' => $isCollapsed && $collapsedIconsOnly,
        'tedi-sidenav--mobile' => $mobile,
        'tedi-sidenav--mobile-item-open' => $mobileItemOpen,
        'tedi-sidenav--mobile-dropdown-item-open' => $mobileDropdownItemOpen,
        'tedi-sidenav--hidden' => $mobile && ! $isDrawerOpen,
    ]) }}
    x-data="tediSidenav({
        collapsible: @js((bool) $collapsible),
        collapsed: @js($isCollapsed),
        mobile: @js((bool) $mobile),
        mobileOpen: @js((bool) $mobileOpen),
        showSecondaryOverlay: @js((bool) $showSecondaryOverlay),
    })"
    x-effect="tediSidenavBroadcast()"
    x-bind:style="{ top: tediSidenavDrawerOpen && tediSidenavDrawerTop !== null ? tediSidenavDrawerTop + 'px' : '' }"
    x-bind:class="{
        'tedi-sidenav--collapsed': tediSidenavCollapsed,
        'tedi-sidenav--icons-only': tediSidenavCollapsed && @js((bool) $collapsedIconsOnly),
        'tedi-sidenav--mobile-item-open': tediSidenavMobileItemOpen,
        'tedi-sidenav--mobile-dropdown-item-open': tediSidenavMobileDropdownItemOpen,
        'tedi-sidenav--hidden': tediSidenavMobile && ! tediSidenavDrawerOpen,
    }"
>
    @if (! $mobile && $collapsible)
        {{--
            Upstream @ifs the floating button on `(!hasHeader() || isCollapsed())
            && !isSecondaryOpen()`; it is x-shown here so the browser-side
            collapse can bring it back.
        --}}
        <tedi:tooltip
            position="right"
            open-with="hover"
            :track-position="true"
            x-show="(! {{ $hasHeader ? 'true' : 'false' }} || tediSidenavCollapsed) && ! tediSidenavSecondaryOpen"
            :style="$showFloatingCollapse ? null : 'display: none'"
        >
            <tedi:tooltip-trigger :interactive="false" class="tedi-sidenav__collapse-anchor">
                <button
                    type="button"
                    class="tedi-sidenav__collapse"
                    aria-label="{{ $collapseLabel($isCollapsed) }}"
                    x-bind:aria-label="tediSidenavCollapsed ? @js($collapseLabel(true)) : @js($collapseLabel(false))"
                    x-on:click="tediSidenavToggleCollapse()"
                    x-on:focusin="if (! $event.target.matches(':focus-visible')) $event.stopPropagation()"
                >
                    <tedi:icon
                        :name="$isCollapsed ? 'left_panel_open' : 'right_panel_open'"
                        color="brand"
                        :size="18"
                        x-text="tediSidenavCollapsed ? 'left_panel_open' : 'right_panel_open'"
                    />
                </button>
            </tedi:tooltip-trigger>
            <tedi:tooltip-content x-text="tediSidenavCollapsed ? {{ \Illuminate\Support\Js::from($collapseLabel(true)) }} : {{ \Illuminate\Support\Js::from($collapseLabel(false)) }}">{{ $collapseLabel($isCollapsed) }}</tedi:tooltip-content>
        </tedi:tooltip>
    @endif

    @if ($mobile)
        {{--
            Upstream @ifs both back buttons on isMobileItemOpen() /
            isMobileDropdownItemOpen(). They are x-shown here, in the mobile
            branch only, so the desktop DOM stays upstream's.
        --}}
        <button
            type="button"
            class="tedi-sidenav-back"
            x-show="tediSidenavMobileItemOpen"
            x-on:click="tediSidenavBackToMain()"
            @unless ($mobileItemOpen) style="display: none" @endunless
        >
            <tedi:icon name="arrow_back" color="white" />
            {{ $backToMainText }}
        </button>
        <button
            type="button"
            class="tedi-sidenav-back"
            x-show="tediSidenavMobileDropdownItemOpen"
            x-on:click="tediSidenavBackToParent()"
            @unless ($mobileDropdownItemOpen) style="display: none" @endunless
        >
            <tedi:icon name="arrow_back" color="white" />
            @if (! $backToParentMenuLabel)
                <span class="tedi-sidenav-back__prefix">{{ __('tedi::tedi.sidenav.back') }}, </span>
                <span x-text="tediSidenavOpenItemText">{{ $openItemText }}</span>
            @else
                {{ $backToParentMenuLabel }}
            @endif
        </button>
    @endif

    {{ new \Illuminate\Support\HtmlString($html) }}
</nav>
