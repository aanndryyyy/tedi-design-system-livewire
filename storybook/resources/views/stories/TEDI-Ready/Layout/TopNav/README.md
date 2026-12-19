<a href="https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev" target="_blank">Figma ↗</a><br>
<a href="https://www.tedi.ee/1ee8444b7/p/033a20-top-navigation" target="_blank">Zeroheight ↗</a>

A `tedi-top-nav` holds `tedi-top-nav-item`s and `tedi-top-nav-separator`s. An item with
`tedi-top-nav-group`s of `tedi-top-nav-subitem`s opens them as a submenu; an element marked
`tediTopNavItemStart` or `tediTopNavItemEnd` goes before or after its label. Below
`mobileBreakpoint` the items move to the mobile menu, which opens from a
`button[tedi-sidenav-toggle]`.

<!--
In this port: the groups of a full-width submenu are written in the nav's `submenu` slot as
`tedi:top-nav-submenu for="key"`, and a content-width submenu in the item's `submenu` slot;
the start and end elements go in the item's `start` / `end` slots. The mobile menu is not
ported (see the README's divergence table), so these stories show the desktop bar only, and
Responsiveness / Responsiveness frame are skipped.
-->
