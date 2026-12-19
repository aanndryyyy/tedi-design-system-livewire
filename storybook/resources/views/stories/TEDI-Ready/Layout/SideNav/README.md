<a href="https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev" target="_BLANK">Figma ↗</a><br/>
<a href="https://www.tedi.ee/1ee8444b7/p/136091-side-navigation" target="_BLANK">Zeroheight ↗</a>

<!--
  PORT NOTE (storybook/CONTRACT.md §6). Angular resolves the mobile layout at
  runtime with `BreakpointService` and the nav's `desktopBreakpoint` input.
  Breakpoint props are not ported (CONVENTIONS.md §7 #1): `tedi:sidenav` takes
  an explicit `mobile` prop instead (and the toggle and overlay take it too),
  so resizing the viewport changes nothing here. The stories expose it as a
  port-only `mobile` control; the Responsive stories show the two navs behind
  `tedi:show-at` / `tedi:hide-at`, which is how a page switches between them.

  The rest of the Angular state (`SideNavService`) is the nav's Alpine scope;
  see the header comment in resources/views/components/sidenav.blade.php.
-->
