@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.65.83?node-id=4620-82915&m=dev',
    'args' => [
        'inputId' => 'date-default',
        'name' => '',
        'label' => 'Kuupäev',
        'feedback' => 'Vali kuupäev',
        'display' => '',
        'mode' => 'single',
        'formFieldSize' => 'default',
        'size' => '',
        'selectionLevel' => 'days',
        'monthYearSelectType' => 'dropdown',
        'minYear' => '',
        'maxYear' => '',
        'placeholder' => '',
        'formFieldClearable' => true,
        'clearable' => '',
        'inputDisabled' => false,
        'readOnly' => false,
        'required' => false,
        'showOutsideDays' => true,
        'showWeekNumbers' => false,
        'enableCalendar' => true,
        'calendarTrigger' => 'button',
        'numberOfMonths' => 1,
        'multiRow' => true,
        'tagEllipsis' => false,
        'isTagRemovable' => true,
        'visibleTagCount' => '',
        'firstDayOfWeek' => 1,
        'open' => false,
        'hideOnScroll' => false,
        'modal' => false,
        'fullscreen' => false,
        'calendarFullWidth' => false,
    ],
    'argTypes' => [
        'inputId' => [
            'description' => 'Unique ID for label association and accessibility. Bind the sibling `tedi:form.label` `:for` to the same value.',
            'control' => ['type' => 'text'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'string'],
            ],
        ],
        'name' => [
            'description' => '`name` attribute of the underlying text input, used by native form submission. Omitted from the DOM when not set.',
            'control' => ['type' => 'text'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'string'],
            ],
        ],
        'label' => [
            'table' => ['disable' => true],
        ],
        'feedback' => [
            'table' => ['disable' => true],
        ],
        'display' => [
            'description' => "Formatted text shown in the input. Stands in for Angular's `displayValue()`, which was derived from `formatDate`/`localeCode` — neither is ported, so the consumer formats the value and passes the result.",
            'control' => ['type' => 'text'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'string'],
                'defaultValue' => ['summary' => '""'],
            ],
        ],
        'mode' => [
            'description' => 'Selection mode. `single` selects one date, `multiple` toggles dates in an array, `range` builds a `{ from, to }` range across two clicks.',
            'control' => ['type' => 'radio'],
            'options' => ['single', 'multiple', 'range'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'DateFieldMode'],
                'defaultValue' => ['summary' => 'single'],
            ],
        ],
        'multiRow' => [
            'description' => '`multiple` mode tag layout. `true` wraps tags across rows and grows the field height; `false` keeps a single row and collapses overflow into a `+N` counter.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'true'],
            ],
        ],
        'tagEllipsis' => [
            'description' => "Which end a `multiple`-mode tag label truncates from when it doesn't fit. `false` never truncates; `end` → `05.06…`; `start` → `…06.2026` (keeps the year visible).",
            'control' => ['type' => 'radio'],
            'options' => [false, 'start', 'end'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'TagEllipsis'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'isTagRemovable' => [
            'description' => 'In `multiple` mode, whether tags show a remove button. `false` renders them as read-only chips.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'true'],
            ],
        ],
        'visibleTagCount' => [
            'description' => "How many `multiple`-mode tags fit on one row when `multiRow` is `false`. Stands in for Angular's `visibleTagsCount`, which was a live width measurement of the rendered tags. Leave empty for \"not measured\" — every tag renders and the field carries `tedi-date-input--tags-measuring`, matching Angular's first paint.",
            'control' => ['type' => 'number'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'number | null'],
                'defaultValue' => ['summary' => 'null'],
            ],
        ],
        'size' => [
            'description' => "Overrides the wrapping `tedi-form-field`'s `size` for this field. Leave unset to inherit it — set `size` on the form field instead, so the label scales too. Use it for a standalone date field, where it defaults to `default`.",
            'control' => ['type' => 'radio'],
            'options' => ['', 'default', 'small'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'DateFieldSize | undefined'],
                'defaultValue' => ['summary' => 'undefined'],
            ],
        ],
        'formFieldSize' => [
            'name' => 'size',
            'description' => 'Set on the wrapping `tedi-form-field` — the label and the date field scale together. The date field reads it unless its own `size` is set.',
            'control' => ['type' => 'radio'],
            'options' => ['default', 'small'],
            'table' => [
                'category' => 'Form Field inputs',
                'type' => ['summary' => 'InputSize'],
                'defaultValue' => ['summary' => 'default'],
            ],
        ],
        'selectionLevel' => [
            'description' => 'Lowest level the user can commit to. `days` shows the day grid as the final step; `months` and `years` commit at that level instead. It also seeds which grid the calendar opens on. Drilling between the grids is a runtime interaction and is not ported.',
            'control' => ['type' => 'radio'],
            'options' => ['days', 'months', 'years'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'CalendarView'],
                'defaultValue' => ['summary' => 'days'],
            ],
        ],
        'monthYearSelectType' => [
            'description' => 'How the popover header exposes month/year picking. `dropdown` shows two dropdowns; `grid` drills into a month/year grid when the header label is clicked. In this Blade port picking a month or year dispatches `tedi-calendar-month-change` / `tedi-calendar-year-change` for the owner to re-render with.',
            'control' => ['type' => 'radio'],
            'options' => ['dropdown', 'grid'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => '"dropdown" | "grid"'],
                'defaultValue' => ['summary' => 'dropdown'],
            ],
        ],
        'minYear' => [
            'description' => "Earliest year offered in the calendar's year grid/dropdown. Leave empty to default to 100 years before the current year.",
            'control' => ['type' => 'number'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'number | null'],
                'defaultValue' => ['summary' => 'null'],
            ],
        ],
        'maxYear' => [
            'description' => "Latest year offered in the calendar's year grid/dropdown. Leave empty to default to 20 years after the current year.",
            'control' => ['type' => 'number'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'number | null'],
                'defaultValue' => ['summary' => 'null'],
            ],
        ],
        'placeholder' => [
            'description' => 'Placeholder rendered in the input when there is no value.',
            'control' => ['type' => 'text'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'string'],
                'defaultValue' => ['summary' => '""'],
            ],
        ],
        'clearable' => [
            'description' => "Overrides the wrapping `tedi-form-field`'s `clearable` for this field. Leave unset to inherit it — set `clearable` on the form field instead. Use it for a standalone date field, where it defaults to `true`.",
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'boolean | undefined'],
                'defaultValue' => ['summary' => 'undefined'],
            ],
        ],
        'formFieldClearable' => [
            'name' => 'clearable',
            'description' => 'Set on the wrapping `tedi-form-field`. Shows a clear button once the field has a value; set `false` to opt out. The date field reads it unless its own `clearable` is set.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Form Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'true'],
            ],
        ],
        'inputDisabled' => [
            'description' => 'Disables the field entirely — input, icon button, and calendar.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'readOnly' => [
            'description' => 'Blocks typing into the input but leaves the calendar interactive — useful for guided picking. The value stays clearable while the calendar is available.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'required' => [
            'description' => 'Marks the input as required (sets the native `required` attribute for validation). In `multiple` mode it also prevents clearing the last selected date. The asterisk indicator lives on the sibling `tedi:form.label` `:required` — bind it there too, since DateField owns no label.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'showOutsideDays' => [
            'description' => "Render the trailing/leading days from the adjacent month inside the current month's grid.",
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'true'],
            ],
        ],
        'showWeekNumbers' => [
            'description' => 'Render an ISO week-number column on the left of the day grid.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'enableCalendar' => [
            'description' => 'Enables the calendar picker UI. When `false`, hides the icon button and disables the popover — the user can only type a date.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'true'],
            ],
        ],
        'numberOfMonths' => [
            'description' => 'Number of month grids shown side by side. Angular accepts a per-breakpoint object; this port takes the plain base (`xs`) number, since breakpoint props are not ported.',
            'control' => ['type' => 'number', 'min' => 1, 'max' => 4],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'number'],
                'defaultValue' => ['summary' => '1'],
            ],
        ],
        'calendarTrigger' => [
            'description' => 'What opens the calendar. `button` opens it from the icon button; `input` also opens it when the text input is focused, which makes the input read-only.',
            'control' => ['type' => 'radio'],
            'options' => ['button', 'input'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => '"input" | "button"'],
                'defaultValue' => ['summary' => 'button'],
            ],
        ],
        'firstDayOfWeek' => [
            'description' => "First column of the calendar's day grid: 0 = Sunday … 6 = Saturday. Replaces Angular's locale-derived first day of week, which needed `Intl`.",
            'control' => ['type' => 'number', 'min' => 0, 'max' => 6],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'number'],
                'defaultValue' => ['summary' => '1'],
            ],
        ],
        'open' => [
            'description' => "Whether the calendar panel is shown. Stands in for Angular's runtime overlay open state, which a server render cannot hold.",
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'hideOnScroll' => [
            'description' => 'Closes the calendar popover when the page (or a scrollable ancestor) scrolls. Scrolling inside the calendar or its nested year/month dropdown keeps it open. Only affects the popover, not the modal. In this port the panel hides itself and dispatches `tedi-date-field-close` (`detail.reason: "scroll"`) for you to set `open` to false.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'modal' => [
            'description' => 'Opens the calendar in a modal (with explicit Cancel/Confirm) instead of the popover. `true` always uses the modal, `false` never; a breakpoint name (`sm | md | lg | xl`) uses the modal below that breakpoint and the popover from it upward.',
            'control' => ['type' => 'select'],
            'options' => [true, false, 'sm', 'md', 'lg', 'xl'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'DateFieldModalInput'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'fullscreen' => [
            'description' => 'Render the calendar modal fullscreen. `true` always, `false` never; a breakpoint name (`sm | md | lg | xl`) makes it fullscreen below that breakpoint. Only applies when the calendar actually opens as a modal (see `modal`). Accepted but inert in this port: the standalone `tedi:modal` has no fullscreen styles.',
            'control' => ['type' => 'select'],
            'options' => [true, false, 'sm', 'md', 'lg', 'xl'],
            'table' => [
                'category' => 'Date Field inputs',
                'type' => ['summary' => 'ModalFullscreen'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'calendarFullWidth' => [
            'description' => 'Stretch the calendar across the modal body; cells keep a square aspect ratio and scale with the modal width (see Calendar `fullWidth`). Only applies in modal mode.',
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
    ],
])

{{--
    Angular's argTypes also expose `localeCode` (§0.5), `useNativePicker`
    (a breakpoint prop, CONVENTIONS.md §7 item 1),
    `closeOnSelect` (runtime only), `formatDate` / `parseDate`
    (JS callables) and the matcher machinery (`disabledMatchers`,
    `disablePast`, `disableFuture`, `availableDays`, `unavailableDays`,
    `shouldDisableMonth`, `shouldDisableYear`, `initialMonth`). All are dropped
    rather than declared as inert controls (CONTRACT.md §5). `minDate` /
    `maxDate` are props of <tedi:date-field>, but Angular gives them no
    control either (`control: false`).

    `display`, `visibleTagCount` and `open` are added instead: they stand in for
    Angular signals a server render cannot hold (CONVENTIONS.md §5).
--}}
{{--
    Upstream's picker state (open, value, month, grid, modal draft) lives in
    a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php.
    `open` and `display` seed it; the input text is then derived from the value.
--}}
<livewire:date-field-state
    :form-field="['size' => $formFieldSize, 'clearable' => (bool) $formFieldClearable]"
    :label="$label"
    :label-props="['size' => $formFieldSize, 'required' => (bool) $required]"
    :feedback="$feedback ? ['text' => $feedback] : null"
    :field="[
        'inputId' => $inputId,
        'name' => $name ?: null,
        'display' => $display,
        'mode' => $mode,
        'size' => $size ?: null,
        'clearable' => filled($clearable) ? (bool) $clearable : null, // '' arrives as null (ConvertEmptyStringsToNull)
        'selectionLevel' => $selectionLevel,
        'monthYearSelectType' => $monthYearSelectType,
        'minYear' => filled($minYear) ? (int) $minYear : null,
        'maxYear' => filled($maxYear) ? (int) $maxYear : null,
        'placeholder' => $placeholder,
        'inputDisabled' => (bool) $inputDisabled,
        'readOnly' => (bool) $readOnly,
        'required' => (bool) $required,
        'showOutsideDays' => (bool) $showOutsideDays,
        'showWeekNumbers' => (bool) $showWeekNumbers,
        'enableCalendar' => (bool) $enableCalendar,
        'calendarTrigger' => $calendarTrigger,
        'numberOfMonths' => (int) $numberOfMonths,
        'multiRow' => (bool) $multiRow,
        'tagEllipsis' => $tagEllipsis,
        'isTagRemovable' => (bool) $isTagRemovable,
        'visibleTagCount' => filled($visibleTagCount) ? (int) $visibleTagCount : null,
        'firstDayOfWeek' => (int) $firstDayOfWeek,
        'open' => (bool) $open,
        'hideOnScroll' => (bool) $hideOnScroll,
        'modal' => $modal,
        'fullscreen' => $fullscreen,
        'calendarFullWidth' => (bool) $calendarFullWidth,
    ]"
/>
