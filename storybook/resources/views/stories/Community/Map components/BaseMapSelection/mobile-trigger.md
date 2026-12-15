Below the `md` breakpoint the thumbnail is too small to read as a map preview, so the trigger
becomes a `MapButton` instead.

> **In this port** upstream sets the story's viewport to `mobile1`; Blast has no viewport passthrough, so pick a mobile viewport in the toolbar (or narrow the window below 48rem) to see the map-button trigger.
