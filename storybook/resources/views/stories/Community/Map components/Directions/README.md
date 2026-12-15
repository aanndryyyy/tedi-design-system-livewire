> **In this port** each stop is a `tedi:map-directions-item` (upstream's `Directions.Item`), and `onChange` is the `tedi:change` event, whose `detail.ids` are the item ids in their new order. These stories keep the list in a Livewire component that stores that order and adds stops, as upstream's stories keep it in React state. Stops reorder by dragging the handle or from the keyboard: Space picks the focused handle's stop up, the arrow keys move it, Space drops it and Escape cancels.

<a href="https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Map-Design-System?node-id=868-96921&m=dev" target="_BLANK">Figma ↗</a><br/>
<a href="https://www.tedi.ee/1ee8444b7/p/588d45-directions" target="_BLANK">ZeroHeight ↗</a>
