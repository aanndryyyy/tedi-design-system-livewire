{{--
    Upstream's `panel(nav)` + `storyTopNavPanel`: only the submenu of a
    navigation, as a panel. A press elsewhere closes the submenu, and the
    hidden bar leaves no way to open it again, so this presses the item's own
    button whenever it finds the submenu closed.
--}}
<div
    class="story-top-nav-panel"
    x-data
    x-init="new MutationObserver(() => $el.querySelector('.tedi-top-nav__link[aria-expanded=false]')?.click()).observe($el, { subtree: true, attributes: true, attributeFilter: ['aria-expanded'] })"
>{{ $slot ?? '' }}{!! $nav ?? '' !!}</div>
