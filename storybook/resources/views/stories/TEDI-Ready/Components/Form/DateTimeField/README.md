<a href="https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.45.70?node-id=7895-221619&m=dev" target="_BLANK">Figma ↗</a>

> **Port notes.** The date and time field is controlled: its controls dispatch DOM events (`tedi-date-time-field-*`, plus the calendar's `tedi-calendar-*` and the time picker's `tedi-time-picker-select`), and these stories hand them to a small Livewire component (`storybook/resources/views/livewire/date-time-field-state.blade.php`) that holds the open state, the value and the calendar state, so it opens, picks, navigates and closes as upstream's does.
