`monthYearSelectType` controls the header's month/year picker. `dropdown` (default) shows two inline dropdowns. `grid` replaces the dropdowns with a clickable label that drills the body into a month or year grid. `static` renders the label as plain text — month changes only via prev/next chevrons.

<!-- Blade port: picking a month or year dispatches `tedi-calendar-month-change` / `tedi-calendar-year-change` instead of moving the calendar; the owner re-renders it with the new `current-month`. `grid` labels and the chevrons are inert unless the owner re-renders. -->
