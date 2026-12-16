<a href="https://www.tedi.ee/1ee8444b7/p/15bd6e-date-field" target="_blank">Zeroheight ↗</a>

The Calendar is the standalone date selection surface used inside DateField, and can also be
embedded directly. It supports `single`, `multiple` and `range` selection modes, three commit
levels (`days`, `months`, `years`), available/unavailable day predicates, ISO week numbers,
multi-month layouts, header dropdown vs. grid month-year selection, custom locales and a
footer projection slot (`tediCalendarFooter`).

<!--
Blade port notes (CONVENTIONS.md §7, CONTRACT.md §6): this port is a documented
subset. `monthYearSelectType="dropdown"` — the Angular default — renders the header's
month and year `tedi:dropdown` listboxes; picking an option dispatches
`tedi-calendar-month-change` / `tedi-calendar-year-change` (detail: `date`,
`currentMonth`, `month` / `year`) instead of moving the calendar, so a Livewire or
Alpine owner re-renders it with the new `current-month`. Custom locales are not
supported: month and weekday names come from the
`date-picker.*` translation keys rather than `Intl`, so `localeCode` is dropped and
`firstDayOfWeek` is an explicit numeric prop. Matcher/predicate inputs
(`disabledMatchers`, `availableDays`, `unavailableDays`, `dayStatus`) become flat
`Y-m-d` arrays and a `Y-m-d`-keyed map, plus port-only `minDate` / `maxDate` for the
`{ before }` / `{ after }` matchers. The footer slot is the Blade named slot
`<x-slot:footer>`.
-->

> **Port notes.** The calendar is controlled: a day, a chevron, a grid label or a month / year cell dispatches `tedi-calendar-select` / `-prev` / `-next` / `-view-change` with upstream's next state instead of changing on its own. These stories store it in a small Livewire component (`storybook/resources/views/livewire/calendar-state.blade.php`), so selecting and navigating work as upstream's do. Keyboard navigation inside the grid and the range hover preview are not ported.
