{{--
    TEDI Top Nav — DOCUMENTED SUBSET (the desktop bar).
    Port of angular/src/tedi/components/layout/top-nav/
    {top-nav.component.ts,html,scss} and its item, group, subitem and
    separator components (Angular 11.0.0). Until the Angular 11 sync this was a
    port of React's TopNav (CONVENTIONS.md §13); Angular now ships the
    component, so it is the source (§1), and React's later additions
    (`iconRight`, the 16px default text and `textSize` / `submenuTextSize`,
    React #1266) are the same API.

    Angular's selector is the element `tedi-top-nav`, so the root is that
    literal element (CONVENTIONS.md §4) with the host classes `tedi-top-nav`,
    `--text-small` and `--submenu-text-small`, and the consumer's attributes.
    The `<nav class="tedi-top-nav__nav">` landmark inside it takes
    `aria-label`.

    THE PIECES. Items are `tedi:top-nav-item` and `tedi:top-nav-separator`. A
    submenu's contents are `tedi:top-nav-group`s of `tedi:top-nav-subitem`s.
    Angular declares the groups inside their item and renders them where the
    fit wants them; Blade cannot move a descendant's slot (CONVENTIONS.md
    §5/§13.5), so where they are WRITTEN depends on the fit:

    * `full` (default) — one full-width panel after the bar per submenu item,
      each written as `tedi:top-nav-submenu for="…"` in this component's
      `submenu` slot. Angular renders the open item's panel only; here every
      panel is in the DOM with its real class list and `x-show`n (§8).
    * `content` — the panel belongs inside its item's own `<li>`, so it goes in
      `tedi:top-nav-item`'s `submenu` slot, as Angular renders it.

    `key` is how an item and its panel find each other (Angular reads its
    content children, which the server cannot count, §5). Give every submenu
    item one. The panel id is `panel-id` + `-` + `key` (default prefix
    `top-nav-submenu`), and the open button's `aria-controls` names it, so pass
    a distinct `panel-id` when a page has two navs.

    INTERACTIVITY (`tediTopNav`, resources/js/src/top-nav.js): the open
    submenu, closing on a press outside, Escape (focus back to the button), a
    bar link or a subitem, the Tab order through a full-width submenu, closing
    a content-width submenu when focus leaves its item, and keeping it inside
    the viewport. The selected item with a submenu starts open, as upstream:
    the server renders it open when `open-key` names it; without `open-key`
    the behaviour opens the first selected one on init, so its panel appears
    only once Alpine runs.

    NOT PORTED — the mobile branch. Below `mobileBreakpoint` (default `md`)
    Angular swaps the bar for a `nav[tedi-sidenav]` built from the items, with
    a `tedi-sidenav-overlay`, opened by the page's `button[tedi-sidenav-toggle]`.
    It depends on the restructured Angular 11 sidenav (`ul[tedi-sidenav-list]`,
    `li[tedi-sidenav-item]`, `tedi-sidenav-dropdown-*`) and on reading the
    items as data; render a `tedi:sidenav` for small viewports and swap the two
    with `tedi:hide-at` / `tedi:show-at`. `mobileBreakpoint` and
    `showMobileOverlay` are therefore NOT declared (CONVENTIONS.md §7 item 1),
    nor are Angular's `route` (Angular Router) and the `clicked` outputs (§7
    item 2: bind `x-on:click` / `wire:click` on the item).
--}}
@props([
    /** Accessible name of the nav landmark. */
    'ariaLabel' => null,
    /** full|content — the submenu spans the navigation, or is as wide as its groups and opens under its item. */
    'submenuFit' => 'full',
    /** Max width of the items and the full-width submenu: px number, CSS length, sm|md|lg|xl|xxl or 'none'. */
    'maxWidth' => 'xxl',
    /** default|small — text size of the items in the bar (16px or 14px). */
    'textSize' => 'default',
    /** default|small — text size of the links in the submenu (16px or 14px). */
    'submenuTextSize' => 'default',
    /** Prefix for the submenu panel ids. Reaches the items and panels by `aware`. */
    'panelId' => 'top-nav-submenu',
    /** Key of the item whose submenu is open on first render. Null opens the first selected submenu item once Alpine runs. */
    'openKey' => null,
])

@php
    $resolvedMaxWidth = \Tedi\Livewire\Tedi::maxWidth($maxWidth);
    $submenuFit = $submenuFit === 'content' ? 'content' : 'full';
@endphp

<tedi-top-nav
    {{ $attributes->class([
        'tedi-top-nav',
        'tedi-top-nav--text-small' => $textSize === 'small',
        'tedi-top-nav--submenu-text-small' => $submenuTextSize === 'small',
    ]) }}
    x-data="tediTopNav({{ \Illuminate\Support\Js::from(['openKey' => $openKey === null ? null : (string) $openKey, 'submenuFit' => $submenuFit]) }})"
>
    <nav
        class="tedi-top-nav__nav"
        @if (filled($ariaLabel)) aria-label="{{ $ariaLabel }}" @endif
        x-on:keydown="handleTab($event)"
        x-on:focusin="handleFocusIn($event)"
        x-on:focusout="handleFocusOut($event)"
        x-on:pointerdown="pointerDown()"
        x-on:pointerup="pointerUp()"
    >
        <div class="tedi-top-nav__bar">
            <ul class="tedi-top-nav__list" @style(['max-width: '.$resolvedMaxWidth => $resolvedMaxWidth !== null])>
                {{ $slot }}
            </ul>
        </div>

        {{ $submenu ?? '' }}
    </nav>
</tedi-top-nav>
