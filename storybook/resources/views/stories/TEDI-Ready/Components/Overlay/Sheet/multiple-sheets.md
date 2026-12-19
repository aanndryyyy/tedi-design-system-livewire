Select an option, switch sheets using the arrows, and return to the same selection.

Wrap the sheets in `tedi:sheet-group`. Upstream's "open both" button sets both sheets' `[(open)]`
bindings; here it dispatches a window event that each sheet's root handles (`open = true`).
