The page owns visibility: anything inside `tedi:sheet` can set `open` (upstream binds `[(open)]`).
When the sheet closes itself (Escape, backdrop, close button), `open` goes back to `false`, so the
button can open it again. A button like this one gets no `aria-expanded` or `aria-haspopup`;
`tedi:sheet-trigger` adds those.
