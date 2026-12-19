<a href="https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.65.80?node-id=9938-87564&m=dev" target="_BLANK">Figma ↗</a><br />
<a href="https://www.tedi.ee/1ee8444b7/p/78211a-date-and-time-picker" target="_BLANK">Zeroheight ↗</a>

It owns no label: compose it with `tedi:form-field` and `tedi:form.label`.

> **Port notes.** The date and time field is controlled: its controls dispatch DOM events (`tedi-date-time-field-*`, plus the calendar's `tedi-calendar-*` and the time pickers' `tedi-time-picker-select`), and these stories hand them to a small Livewire component (`storybook/resources/views/livewire/date-time-field-state.blade.php`) that holds the value, the draft, the open state, the step and the calendar state, and applies upstream's handlers to them, so it opens, picks, steps, switches and closes as upstream's does. The native pickers (Angular's `Native` story, and the native time input upstream uses below `md`) are not ported.
