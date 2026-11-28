<a href="https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.109.105?node-id=65487-242481&m=dev" target="_blank">Figma ↗</a>

Links that let keyboard users bypass repeated content such as the header and navigation (WCAG 2.4.1 Bypass Blocks).
The links are hidden until one of them receives focus, then appear as a strip over the top of the page.

Render `tedi:skip-links` as the first element on the page, before the header. Every `href` must point to an
element `id` on the page. The click handler is in the bundle (`@tediScripts`); without it the links fall back to
plain fragment navigation.
