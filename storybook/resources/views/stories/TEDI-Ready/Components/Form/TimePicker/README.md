<a href="https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.41.64?node-id=42943-146292&m=dev" target="_blank">Figma ↗</a><br />
<a href="https://www.tedi.ee/1ee8444b7/p/73629d-time-field" target="_blank">Zeroheight ↗</a><br />
Standalone time picker component with scroll-wheel and predefined time slot variants.

> **Port notes.** The picker is controlled: a click on an hour, a minute or a slot dispatches `tedi-time-picker-select` with the value upstream builds, and these stories store it in a small Livewire component (`storybook/resources/views/livewire/time-picker-state.blade.php`). Selecting by scrolling the wheel or with the keyboard is not ported.
