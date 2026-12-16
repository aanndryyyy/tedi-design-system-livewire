<a href="https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.23.39?node-id=9938-87564&m=dev" target="_blank">Figma ↗</a><br>
<a href="https://www.tedi.ee/1ee8444b7/p/15bd6e-date-field" target="_blank">Zeroheight ↗</a>

> **Port notes.** The date picker is controlled: its controls dispatch DOM events (`tedi-date-picker-open` / `-close` / `-select` / `-clear` / `-navigate` / `-input`), and these stories hand them to a small Livewire component (`storybook/resources/views/livewire/date-picker-state.blade.php`) that holds the open state, the value and the calendar state, so it opens, picks, navigates and closes as upstream's does.
