<a href="https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY?node-id=6459-181755&m=dev" target="_blank">Figma ↗</a><br>
<a href="https://www.tedi.ee/1ee8444b7/p/512563-footer" target="_blank">Zeroheight ↗</a>

- `tedi-footer-body`: the row of sections.
- `tedi-footer-section`: a heading with links and an optional icon; becomes an accordion on mobile with `collapsible`.
- `tedi-footer-list`: wraps links so assistive technology announces them as a list. Project one `<li tedi-footer-list-item>` per link. `separator` adds dots between items and `navigationLabel` wraps the list in a labelled `<nav>`; both are opt-in.
- `tedi-footer-side`: logo slot before or after the body.
- `tedi-footer-bottom`: strip below the footer for extra links or a logo.

<!-- Blade port: the parts are tedi:footer.body, tedi:footer.section, tedi:footer.list with tedi:footer.list-item, tedi:footer.side and tedi:footer.bottom (in tedi:footer's bottom slot). The mobile layout below mobileBreakpoint is resolved in the browser; the breakpoint inputs (xs … xxl) are not ported. -->
