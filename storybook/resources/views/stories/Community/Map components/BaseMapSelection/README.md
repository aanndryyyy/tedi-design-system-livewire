> **In this port** the options are `tedi:base-map-selection-option` (upstream's `BaseMapSelection.Option`), the trigger thumbnail is the `content` slot and each option's thumbnail its default slot. `onSelect` is the consumer's click handler on the option (these stories keep the active map in an Alpine `active`), and the controlled `transparency` / `onTransparencyChange` pair is `x-model` on the tag plus the `tedi:transparency-change` event.

<a href="https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=179-24836&m=dev" target="_BLANK">Figma ↗</a><br/>
<a href="https://www.tedi.ee/1ee8444b7/p/50746f-basemap-selection" target="_BLANK">ZeroHeight ↗</a>
