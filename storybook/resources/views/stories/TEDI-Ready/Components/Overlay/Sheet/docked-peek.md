The sheet can collapse to just its header while the page remains interactive.

- Enable `collapsible` on `tedi:sheet-header`.
- Set `trap-focus` and `lock-scroll` to `false` on `tedi:sheet-content`. The backdrop is hidden while the sheet is collapsed.
- Set `close-on-backdrop-click` to `false` on `tedi:sheet` so clicks outside don't close it.
