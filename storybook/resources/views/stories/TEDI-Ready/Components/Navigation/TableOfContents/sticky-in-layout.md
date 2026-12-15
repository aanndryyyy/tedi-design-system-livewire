A documentation page with a sticky table-of-contents sidebar. The page scrolls
inside a fixed-height region, and the sticky TOC stays alongside it — its
heading pinned while the list scrolls on its own when it is taller than the
space available.

`activeId` comes from `tediScrollSpy`, an opt-in Alpine behaviour in the bundled
`dist/tedi.js` (upstream's `scrollSpy` helper): wrap the TOC in
`x-data="tediScrollSpy({ ids, scrollContainer, offset })"`, bind the TOC with
`x-model.parent="activeId"` and call `scrollToSection(id)` from each item's
link.

Tune the gap the sticky sidebar leaves above the viewport bottom with the
`--tedi-table-of-contents-sticky-bottom` CSS custom property (default `1.5rem`).
