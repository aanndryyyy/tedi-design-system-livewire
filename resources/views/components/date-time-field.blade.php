{{--
    TEDI Date Time Field.
    Port of angular/src/tedi/components/form/date-time-field/date-time-field.component.{ts,html},
    date-time-field-modal/ and date-time-field-range-switch/ (Angular 11.0.0, #522).

    Until Angular 11 this was a React-only component, ported from React per
    CONVENTIONS.md §13. Angular now ships it, so Angular is the source: the
    markup, the class list, the stylesheet (date-time-field.component.scss,
    _date-time-field-mixins.scss and the modal's and range switch's sheets) and
    the inputs are Angular's. See README "Upgrading" for what changed.

    THE ROOT is the host element `<tedi-date-time-field class="tedi-date-time-field">`
    (§4), the field surface itself (`tedi-field-surface*` while it paints its
    own surface, `--small` / `--large`), with the `tedi:date-input` as its
    first child. `$attributes` go on it; `aria-describedby` is forwarded to the
    <input>, as `tedi:date-field` does.

    THE LAYOUTS, all of upstream's:

    | condition | panel (`tedi-date-time-field__overlay`) |
    |---|---|
    | single, `side-by-side` | `__split`: calendar, separator, `__split-time` (heading + time picker) |
    | range, `side-by-side` | `__range` (`--single-month` with one month): calendar, separator, `__range-times` |
    | `multi-step`, `step="date"` | the calendar with a "Select time" footer button, disabled until the dates are picked |
    | single `multi-step`, `step="time"` | `__time-step`: Back + the short date, then the time picker |
    | range `multi-step`, `step="time"` | `__time-step` (`--wide` with two months): Back, then `__range-times` |

    `__range-times` holds the two ends stacked (`range-time-layout="stacked"`:
    a heading with the end's short date and time above each picker), or, with
    `range-time-layout="button-group"` and `available-times`, the
    `tedi:date-time-field-range-switch` tabs above one `role="tabpanel"` that
    shows the active end's slots, or an empty state until both dates are picked.

    The time picker is the scroll wheel without `available-times` (bordered in
    range mode, the end's `min-time` the start time while both ends share a
    day), and the slot grid with them: `role="group"` named by the heading,
    radio indicators in `multi-step` (`time-grid-variant`), up to
    `slot-columns` columns (4, or 9 for a two-month button-group).

    `modal` opens the same content in `tedi-date-time-field-modal` (a
    `tedi:modal`, small, `fit-content` up to 95vw): the calendar and the times
    side by side (stacked for a range), or the two steps with Next / Back, and
    a Confirm button in the footer.

    CONTROLLED. Upstream's component holds the value, a draft, pending times,
    the open state and the step in signals. Here they are props an owner sets
    from DOM events (CONVENTIONS.md §5, §11 "Server-opened panels"):

      `value`       the committed value, shown in the input
      `draft`       what the picker shows (Angular's `draft`); null → `value`.
                    A date without a time ('Y-m-d') is an end whose time is
                    still to be picked (Angular's `pendingTimes`).
      `borrowed-dates` ends whose date was not picked in the calendar
                    (Angular's `borrowedDates`): ['single' => true] etc.
      `open`, `step`, `active-range-end`, `current-month`, `view`,
      `year-page-start`, `step-width`
                    the open state, the multi-step step, the range switch's
                    tab, the calendar's month / grid / year page, and the
                    calendar step's width kept by the time step.

    THE EVENTS (resources/js/src/picker-events.js), bubbling to this root:

      tedi-date-time-field-open       { trigger } the calendar icon, closed
      tedi-date-time-field-close      { reason } the icon while open ('button'),
                                      Escape ('escape'), an outside press
                                      ('outside'); a modal's close comes as
                                      `tedi-modal-close`
      tedi-date-time-field-clear      the clear button (`reset()`)
      tedi-date-time-field-step       { step, width } "Select time" / Next
                                      ('time') and Back ('date')
      tedi-date-time-field-range-end  { end } a range switch tab
      tedi-date-time-field-confirm    the modal's Confirm
      tedi-date-time-field-input      { value } the typed text, on `change`

    plus the calendar's `tedi-calendar-*` and the time pickers'
    `tedi-time-picker-select` (`event.target.closest('[data-time-kind]')`
    names a range end; `detail.byPointer` / `detail.confirmed` say whether a
    slot pick was a pointer press or Enter / Space, which upstream's
    `SlotPickSource` uses to decide whether a slot pick closes the picker or
    switches to the end time). The handlers that turn these into the next
    value — upstream's combineCalendarSelection(), applyRangeTime(),
    emittableValue() and the rest of date-time-field.util.ts — are the
    owner's. Storybook's `date-time-field-state` Livewire component is a
    complete PHP port of them.

    NOT PORTED, as in `tedi:date-field` / `tedi:time-field`:
    * The native pickers: `use-native-picker` (`datetime-local`),
      `use-native-time-picker` (Angular's default puts a native time input in
      place of the wheel below `md` in `side-by-side`), and with them
      `nativeMin` / `nativeMax` / `nativeStep` on the date input. Both are
      breakpoint- and runtime-resolved branches; this port always renders the
      custom picker (§7 item 1).
    * Breakpoint values of `layout` and `number-of-months`: plain scalars
      carrying Angular's `xs` value as the default (§7 item 1's exception).
      Angular's range default shows two months from `md` up; pass
      `:number-of-months="2"` for that.
    * `localeCode`, `formatDate`: the text is `display`, else the value as
      `dd.mm.yyyy HH:mm` (a range joined with " – "), which is what upstream's
      et-EE default produces; the short dates are `dd.mm.yy`. The placeholder
      is exactly what you pass.
    * `disabledMatchers`, `shouldDisableMonth` / `shouldDisableYear` and
      function-valued `available-days` / `unavailable-days` (JS callables).
      `disabled-days`, `min-date`, `max-date`, `disable-past`,
      `disable-future`, `available-days` and `unavailable-days` take 'Y-m-d'
      strings. `available-times` also takes a PHP callable of the day
      ('Y-m-d'), Angular's per-day `(date) => string[]`.
    * `fullscreen` is inert, as `tedi:date-field`'s.
    * Focus trapping inside the popover (`cdkTrapFocus`).
--}}
@props([
    /** Id for the <input>, also the label's `for`. Auto-generated when omitted. */
    'inputId' => null,
    /** `name` attribute of the <input>, for native form submission. Omitted when empty. */
    'name' => null,
    /** The committed value: 'Y-m-d H:i' in single mode, ['from' => …, 'to' => …|null] in range mode. */
    'value' => null,
    /** What the picker shows (Angular's draft); same shape, a date without a time is still to get one. Null → `value`. */
    'draft' => null,
    /** Ends whose date was not picked in the calendar (Angular's borrowedDates): ['single' => bool, 'from' => bool, 'to' => bool]. */
    'borrowedDates' => [],
    /** Text shown in the input. Null → `value` formatted as dd.mm.yyyy HH:mm (a range joined with " – "). */
    'display' => null,
    /** single|range. */
    'mode' => 'single',
    /** side-by-side|multi-step. */
    'layout' => 'side-by-side',
    /** Placeholder shown when the input is empty. */
    'placeholder' => '',
    /** `HH:mm` slots, or a callable of the day ('Y-m-d') returning them; null → the wheel, [] → no times. */
    'availableTimes' => null,
    /** button|radio — the slot grid's style. Null → button in side-by-side, radio in multi-step. */
    'timeGridVariant' => null,
    /** Minute interval of the wheel. Ignored with `available-times`. */
    'minuteStep' => 1,
    /** Maximum slot grid columns. Null → 9 for a two-month button-group range, else 4. */
    'slotColumns' => null,
    /** stacked|button-group — range times stacked, or one at a time behind start / end tabs (needs `available-times`). */
    'rangeTimeLayout' => 'stacked',
    /** Owner behaviour: with `button-group`, a start slot pick switches to the end time. Read by the owner, renders nothing. */
    'rangeTimeAutoSwitch' => true,
    /** Owner behaviour: with `multi-step`, move on to the time step once the dates are picked. Read by the owner, renders nothing. */
    'autoAdvanceToTime' => false,
    /** Heading of the single-mode time picker. Null → the translated "Time". */
    'timeHeading' => null,
    /** Label of the multi-step calendar's select-time button. Null → the translated default. */
    'selectTimeLabel' => null,
    /** Label of the multi-step time step's Back button. Null → the translated default. */
    'backLabel' => null,
    /** Disables the input, the picker button and the picker. */
    'inputDisabled' => false,
    /** Deprecated alias of `input-disabled` (the React port's name). */
    'disabled' => false,
    /** Blocks typing but leaves the picker usable; always on in range mode. */
    'readOnly' => false,
    /** Marks the input as required. */
    'required' => false,
    /** default|small. Null → the wrapping form-field's size, else default. */
    'size' => null,
    /** Shows the clear button once there is a value. Null → the wrapping form-field's `clearable`, else true. */
    'clearable' => null,
    /** Forces the error state on. Combines with the form-field's `invalid`. */
    'invalid' => false,
    /** Days that cannot be picked, as 'Y-m-d' strings. */
    'disabledDays' => [],
    /** Days before this 'Y-m-d' cannot be picked (the date itself can). */
    'minDate' => null,
    /** Days after this 'Y-m-d' cannot be picked (the date itself can). */
    'maxDate' => null,
    /** Disables the days before today. */
    'disablePast' => false,
    /** Disables the days after today. */
    'disableFuture' => false,
    /** The only days that can be picked, as 'Y-m-d' strings. Empty = no whitelist. */
    'availableDays' => [],
    /** Days that cannot be picked, as 'Y-m-d' strings; wins over `available-days`. */
    'unavailableDays' => [],
    /** days|months|years — the lowest level the user can commit to. */
    'selectionLevel' => 'days',
    /** Earliest year in the calendar's year picker. Null → 100 years back. */
    'minYear' => null,
    /** Latest year in the calendar's year picker. Null → 20 years ahead. */
    'maxYear' => null,
    /** dropdown|grid — how the calendar header exposes month / year picking. */
    'monthYearSelectType' => 'dropdown',
    /** Render the leading / trailing days of the adjacent months. */
    'showOutsideDays' => true,
    /** Render the ISO week-number column. */
    'showWeekNumbers' => false,
    /** First column of the day grid: 0 = Sunday … 6 = Saturday. */
    'firstDayOfWeek' => 1,
    /** Months shown in range mode (Angular's `xs` value; upstream shows 2 from `md`). */
    'numberOfMonths' => 1,
    /** Open the picker in a modal: true always, false never, sm|md|lg|xl → below that breakpoint (resolved in the browser). */
    'modal' => false,
    /** Upstream: make the modal fullscreen. INERT, as `tedi:date-field`'s. */
    'fullscreen' => false,
    /** Whether the picker is open. Stands in for Angular's overlay open state. */
    'open' => false,
    /** date|time — the multi-step layout's step. */
    'step' => 'date',
    /** from|to — the range switch's active end. */
    'activeRangeEnd' => 'from',
    /** Width the time step keeps from the calendar step (Angular's dateStepWidth), e.g. '640px'. */
    'stepWidth' => null,
    /** Month the calendar shows. Any strtotime()-able value; null → the draft's month, else the current month. */
    'currentMonth' => null,
    /** days|months|years — the calendar's grid. Null → `selection-level`. Port-only, the calendar's runtime view. */
    'view' => null,
    /** First year of the calendar's year page. Null → year(currentMonth) - 5. Port-only. */
    'yearPageStart' => null,
    /** Deprecated alias of `minute-step` (the React port's name). */
    'stepMinutes' => null,
])

@php
    $inputId = $inputId ?? \Tedi\Livewire\Tedi::id('tedi-date-time-field');

    $isRange = $mode === 'range';
    $multiStep = $layout === 'multi-step';
    $step = $step === 'time' ? 'time' : 'date';
    $activeRangeEnd = $activeRangeEnd === 'to' ? 'to' : 'from';
    $minuteStep = max(1, (int) ($stepMinutes ?? $minuteStep));
    $today = date('Y-m-d');

    // A value end: ['date' => 'Y-m-d', 'time' => 'H:i'|null]. A date with no
    // time is an end whose time is still to be picked (pendingTimes).
    $parse = function ($v): ?array {
        if (! is_string($v) || ! preg_match('/^\s*(\d{4}-\d{2}-\d{2})(?:[ T](\d{1,2}):(\d{2}))?/', $v, $m)) {
            return null;
        }

        return [
            'date' => $m[1],
            'time' => isset($m[2]) && $m[2] !== '' ? str_pad($m[2], 2, '0', STR_PAD_LEFT).':'.$m[3] : null,
        ];
    };
    $endsOf = fn ($v): array => is_array($v)
        ? ['from' => $parse($v['from'] ?? null), 'to' => $parse($v['to'] ?? null)]
        : ['from' => null, 'to' => null];

    // value() / draft()
    $committedSingle = $isRange ? null : $parse($value);
    $committedRange = $isRange ? $endsOf($value) : ['from' => null, 'to' => null];
    $draftSource = $draft ?? $value;
    $single = $isRange ? null : $parse($draftSource);
    $range = $isRange ? $endsOf($draftSource) : ['from' => null, 'to' => null];
    $borrowed = is_array($borrowedDates) ? $borrowedDates : [];

    // isDaySelectable(): the day constraints the calendar applies.
    $minDays = array_filter([$minDate, $disablePast ? $today : null]);
    $maxDays = array_filter([$maxDate, $disableFuture ? $today : null]);
    $resolvedMinDate = $minDays === [] ? null : max(array_map(fn ($d) => date('Y-m-d', strtotime($d)), $minDays));
    $resolvedMaxDate = $maxDays === [] ? null : min(array_map(fn ($d) => date('Y-m-d', strtotime($d)), $maxDays));
    $isSelectable = fn (string $day): bool => ! in_array($day, (array) $disabledDays, true)
        && ($resolvedMinDate === null || $day >= $resolvedMinDate)
        && ($resolvedMaxDate === null || $day <= $resolvedMaxDate)
        && ((array) $availableDays === [] || in_array($day, (array) $availableDays, true))
        && ! in_array($day, (array) $unavailableDays, true);
    // isHeld(): a borrowed date the constraints rule out isn't shown as picked.
    $isHeld = fn (?array $end, string $key): bool => $end !== null && ! empty($borrowed[$key]) && ! $isSelectable($end['date']);

    // toCalendarValue()
    if ($isRange) {
        $calendarValue = $range['from'] === null || $isHeld($range['from'], 'from')
            ? null
            : ['from' => $range['from']['date'], 'to' => ! empty($borrowed['to']) ? null : ($range['to']['date'] ?? null)];
    } else {
        $calendarValue = $single === null || $isHeld($single, 'single') ? null : $single['date'];
    }
    // datesPicked(): a date, or both ends of a range.
    $datesPicked = $isRange ? ! empty($calendarValue['to']) : $calendarValue !== null;

    // singleTime() / fromTime() / toTime(): null while still to be picked.
    $singleTime = $single['time'] ?? null;
    $fromTime = $range['from']['time'] ?? null;
    $toTime = $range['to']['time'] ?? null;

    // resolveAvailableTimes(): null → the wheel; a callable gets the day (today without one).
    $slotsFor = function (?string $day) use ($availableTimes, $today): ?array {
        if ($availableTimes === null) {
            return null;
        }
        if (is_callable($availableTimes) && ! is_array($availableTimes)) {
            return array_values((array) $availableTimes($day ?? $today));
        }

        return array_values((array) $availableTimes);
    };
    $singleSlots = $slotsFor($single['date'] ?? null);
    $fromSlots = $slotsFor($range['from']['date'] ?? null);
    // Until an end date is picked, the end time lands on the start day.
    $toSlots = $slotsFor($range['to']['date'] ?? $range['from']['date'] ?? null);

    $numberOfMonthsResolved = $isRange ? max(1, (int) $numberOfMonths) : 1;
    $rangeSwitch = $isRange && $rangeTimeLayout === 'button-group' && $availableTimes !== null;
    $slotColumnsResolved = $slotColumns ?? ($rangeSwitch && $numberOfMonthsResolved > 1 ? 9 : 4);
    $gridVariant = $timeGridVariant ?? ($multiStep ? 'radio' : 'button');
    // endMinTime(): the start time, while both ends fall on the same day.
    $toMinTime = $fromTime !== null && $range['from'] !== null && ($range['to'] === null || $range['to']['date'] === $range['from']['date'])
        ? $fromTime
        : null;
    $rangeDatesPicked = $isRange && $datesPicked;
    $rangePanelId = $inputId.'-range-time';
    $singleMonthRange = $isRange && $numberOfMonthsResolved === 1;

    // shortDateFormatter(): et-EE `2-digit` day, month and year.
    $short = fn (?string $day): string => $day ? date('d.m.y', strtotime($day)) : '';
    // formatRangeEnd(): the short date and time, `--:--` while the time is to be picked.
    $rangeEndLabel = fn (?array $end): string => $end ? $short($end['date']).' '.($end['time'] ?? '--:--') : '';
    $fromDateLabel = $rangeEndLabel($range['from']);
    $toDateLabel = $rangeEndLabel($range['to']);
    $shortSelectedDate = $short($single['date'] ?? $today);

    // displayValue(): defaultFormat() — a range missing its end keeps the dash.
    $formatEnd = fn (?array $end): string => $end ? date('d.m.Y', strtotime($end['date'])).' '.($end['time'] ?? '00:00') : '';
    if ($display === null) {
        $display = $isRange
            ? ($committedRange['from'] ? $formatEnd($committedRange['from']).' – '.$formatEnd($committedRange['to']) : '')
            : $formatEnd($committedSingle);
    }
    $hasValue = $isRange ? $committedRange['from'] !== null : $committedSingle !== null;

    // TEDI_FIELD_CONTEXT, as in date-field.blade.php.
    $fieldContext = \Tedi\Livewire\Tedi::fieldContext($__env, [
        'value' => filled($display) ? (string) $display : null,
        'disabled' => (bool) $inputDisabled || (bool) $disabled,
        'readOnly' => (bool) $readOnly,
        'invalid' => (bool) $invalid,
    ]);
    // fieldDisabled() / invalid() / valid() / resolvedSize() / paintsSurface()
    $fieldDisabled = (bool) $inputDisabled || (bool) $disabled || (bool) ($fieldContext['disabled'] ?? false);
    $isInvalid = (bool) $invalid || (bool) ($fieldContext['invalid'] ?? false);
    $isValid = (bool) ($fieldContext['valid'] ?? false);
    $resolvedSize = $size ?? ($fieldContext['size'] ?? 'default');
    $paintsSurface = ! ($fieldContext['ownsSurface'] ?? false);
    $clearableResolved = $clearable !== null ? (bool) $clearable : ($fieldContext['clearable'] ?? true);
    // canClear()
    $canClear = $clearableResolved && ($hasValue || filled($display)) && ! $fieldDisabled && ! $readOnly;
    $childContext = \Tedi\Livewire\View\FieldContext::child(
        size: $resolvedSize,
        invalid: $isInvalid,
        valid: $isValid,
        disabled: $fieldDisabled,
        clearable: $clearableResolved,
    );

    // modalEnabled(): true | false | a breakpoint name resolved in the browser.
    $modalMode = match (true) {
        $modal === true, $modal === 'true' => true,
        is_string($modal) && in_array($modal, ['sm', 'md', 'lg', 'xl'], true) => $modal,
        default => false,
    };
    $modalBreakpoint = is_string($modalMode) ? $modalMode : null;
    $isOpen = (bool) $open && ! $fieldDisabled;

    $timeHeadingText = $timeHeading ?? __('tedi::tedi.date-time-field.time-heading');
    $headingFrom = __('tedi::tedi.date-time-field.time-heading-from');
    $headingTo = __('tedi::tedi.date-time-field.time-heading-to');

    // overlayPositions(): end-aligned below, then above, then start-aligned (offset 4).
    $overlayConfig = [
        'anchor' => '.tedi-date-input',
        'positions' => ['bottom-end', 'top-end', 'bottom-start', 'top-start'],
        'gap' => 4,
        'push' => true,
        'maxHeight' => true,
        // Double quotes: an event name, not a class (IntegrityTest).
        'closeEvent' => "tedi-date-time-field-close",
        'host' => ".tedi-date-time-field",
        // closeOverlay() → focusIconButton(); on attach the calendar's active
        // cell, or in the time step the picker (focusTimeStep()).
        'returnFocus' => ".tedi-date-input__icon",
        'initialFocus' => '[role="grid"] [tabindex="0"]|[role="grid"] button:not([disabled]):not([aria-disabled="true"])|[role="tab"][aria-selected="true"]|.tedi-time-picker input:checked|.tedi-time-picker input:not([disabled])|.tedi-time-picker [data-unit="hour"]|button:not([disabled])',
    ];
    $overlayShow = implode(' && ', array_filter([
        $modalBreakpoint !== null ? '! modalActive' : null,
        '! fieldOverlayHidden',
    ]));

    $describedBy = trim(implode(' ', array_merge(
        $fieldContext['describedBy'] ?? [],
        [(string) $attributes->get('aria-describedby', '')],
    )));

    // The calendar, as calendarTpl binds it.
    $calendarProps = [
        'value' => $calendarValue,
        'currentMonth' => $currentMonth ?? ($range['from']['date'] ?? $single['date'] ?? null),
        'view' => $view,
        'yearPageStart' => $yearPageStart,
        'mode' => $isRange ? 'range' : 'single',
        'selectionLevel' => $selectionLevel,
        'showOutsideDays' => (bool) $showOutsideDays,
        'showWeekNumbers' => (bool) $showWeekNumbers,
        'numberOfMonths' => $numberOfMonthsResolved,
        'monthYearSelectType' => $monthYearSelectType,
        'minYear' => $minYear,
        'maxYear' => $maxYear,
        'required' => (bool) $required,
        'disabledDays' => (array) $disabledDays,
        'minDate' => $resolvedMinDate,
        'maxDate' => $resolvedMaxDate,
        'availableDays' => (array) $availableDays,
        'unavailableDays' => (array) $unavailableDays,
        'inputDisabled' => $fieldDisabled,
        'firstDayOfWeek' => $firstDayOfWeek,
    ];

    // The range ends, as rangeEndsTpl / rangeTimeTpl bind them.
    $rangeEnds = [
        'from' => ['time' => $fromTime, 'slots' => $fromSlots, 'heading' => $headingFrom, 'dateLabel' => $fromDateLabel, 'minTime' => null],
        'to' => ['time' => $toTime, 'slots' => $toSlots, 'heading' => $headingTo, 'dateLabel' => $toDateLabel, 'minTime' => $toMinTime],
    ];

    $modalTitleId = $modalMode !== false ? $inputId.'-modal-title' : null;
    $modalTitle = ! $multiStep
        ? __('tedi::tedi.date-time-field.modal-title')
        : ($step === 'date' ? __('tedi::tedi.date-field.modal-title') : (($isRange ? null : $timeHeading) ?? __('tedi::tedi.date-time-field.time-heading')));
    // canConfirm(): nothing picked, or something emittable (no end waiting for its time).
    $nothingPicked = $isRange ? $range['from'] === null : $single === null;
    $canConfirm = $nothingPicked || ($isRange
        ? ($fromTime !== null && ! $isHeld($range['from'], 'from'))
        : ($singleTime !== null && ! $isHeld($single, 'single')));
@endphp

@php
    $rootAttributes = $attributes->except(['aria-describedby'])->merge($modalBreakpoint !== null ? [
        'x-data' => "tediDateField({ modal: '".$modalBreakpoint."' })",
    ] : []);
    // The open panel's no-JS fallback anchors to the field.
    if ($isOpen && $modalMode !== true) {
        $rootAttributes = $rootAttributes->style(['position: relative']);
    }
@endphp
<tedi-date-time-field {{ $rootAttributes->class([
    'tedi-date-time-field',
    'tedi-field-surface' => $paintsSurface,
    'tedi-field-surface--invalid' => $paintsSurface && $isInvalid,
    'tedi-field-surface--valid' => $paintsSurface && $isValid,
    'tedi-field-surface--disabled' => $paintsSurface && $fieldDisabled,
    'tedi-date-time-field--small' => $resolvedSize === 'small',
    'tedi-date-time-field--large' => $resolvedSize === 'large',
]) }}>
    <tedi:date-input
        :input-id="$inputId"
        :name="$name"
        :aria-describedby="$describedBy"
        :value="(string) $display"
        :placeholder="$placeholder"
        :disabled="$fieldDisabled"
        :invalid="$isInvalid"
        :size="$resolvedSize"
        :read-only="(bool) $readOnly || $isRange"
        :required="(bool) $required"
        :icon-active="$isOpen"
        :clearable="$canClear"
        :field-context="$childContext"
    />

    @if ($isOpen && $modalMode !== true)
        {{-- Angular portals the panel with CDK; tediFieldOverlay places it. The
             inline styles are the no-JS fallback: below the field, end-aligned. --}}
        <div class="tedi-date-time-field__overlay"
            @if ($overlayShow !== '') x-show="{{ $overlayShow }}" @endif
            style="position: absolute; top: calc(100% + 4px); right: 0; z-index: var(--z-index-dropdown)"
            role="dialog"
            aria-label="{{ __('tedi::tedi.date-time-field.picker-dialog') }}"
            x-data="tediFieldOverlay(@js($overlayConfig))"
        >
            @if ($multiStep && $step === 'date')
                <tedi:calendar :attributes="new \Illuminate\View\ComponentAttributeBag(['bordered' => false] + $calendarProps)">{{-- one line: .tedi-calendar__footer relies on :empty --}}<x-slot:footer><div class="tedi-date-time-field__select-time-wrapper"><tedi:button variant="neutral" size="small" icon-start="schedule" :disabled="! $datesPicked" data-date-time-field-step="time">{{ $selectTimeLabel ?? __('tedi::tedi.date-time-field.select-time') }}</tedi:button></div></x-slot:footer>
                </tedi:calendar>
            @elseif ($multiStep && $isRange)
                <div @class([
                    'tedi-date-time-field__time-step',
                    'tedi-date-time-field__time-step--wide' => $numberOfMonthsResolved > 1,
                ]) @if (filled($stepWidth)) style="--_tedi-date-time-field-step-width: {{ $stepWidth }}" @endif>
                    <header class="tedi-date-time-field__time-header tedi-date-time-field__time-header--range">
                        <tedi:button class="tedi-date-time-field__time-back" variant="neutral" size="small" icon-start="arrow_back" data-date-time-field-step="date">{{ $backLabel ?? __('tedi::tedi.date-time-field.back') }}</tedi:button>
                    </header>
                    <div class="tedi-date-time-field__range-times">
                        @include('tedi::partials.date-time-field._range-ends')
                    </div>
                </div>
            @elseif ($multiStep)
                <div class="tedi-date-time-field__time-step">
                    <header class="tedi-date-time-field__time-header">
                        <tedi:button class="tedi-date-time-field__time-back" variant="neutral" size="small" icon-start="arrow_back" data-date-time-field-step="date">{{ $backLabel ?? __('tedi::tedi.date-time-field.back') }}</tedi:button>
                        <span class="tedi-date-time-field__time-date">{{ $shortSelectedDate }}</span>
                    </header>
                    @include('tedi::partials.date-time-field._single-time')
                </div>
            @elseif ($isRange)
                <div @class([
                    'tedi-date-time-field__range',
                    'tedi-date-time-field__range--single-month' => $singleMonthRange,
                ])>
                    <tedi:calendar :attributes="new \Illuminate\View\ComponentAttributeBag(['bordered' => false] + $calendarProps)" />
                    <div class="tedi-date-time-field__range-separator" aria-hidden="true"></div>
                    <div class="tedi-date-time-field__range-times">
                        @include('tedi::partials.date-time-field._range-ends')
                    </div>
                </div>
            @else
                <div class="tedi-date-time-field__split">
                    <tedi:calendar :attributes="new \Illuminate\View\ComponentAttributeBag(['bordered' => false] + $calendarProps)" />
                    <div class="tedi-date-time-field__split-separator" aria-hidden="true"></div>
                    <div class="tedi-date-time-field__split-time">
                        <span class="tedi-date-time-field__split-heading">{{ $timeHeadingText }}</span>
                        @include('tedi::partials.date-time-field._single-time')
                    </div>
                </div>
            @endif
        </div>
    @endif

    @if ($isOpen && $modalMode !== false)
        {{-- date-time-field-modal.component.html. `modal=true`: open now. A
             breakpoint name: rendered closed, and opened by tediDateField's
             `modalActive` once Alpine runs (popover fallback without JS). --}}
        <tedi:modal
            class="tedi-date-time-field-modal"
            size="small"
            width="fit-content"
            position="center"
            :open="$modalMode === true"
            :aria-labelledby="$modalTitleId"
            :x-effect="$modalBreakpoint !== null ? 'modalActive ? show() : close()' : null"
            style="max-width: 95vw"
        >
            <tedi:modal-header>
                <h2 id="{{ $modalTitleId }}">{{ $modalTitle }}</h2>
            </tedi:modal-header>
            <tedi:modal-content
                :class="\Illuminate\Support\Arr::toCssClasses([
                    'tedi-date-time-field-modal__content',
                    'tedi-date-time-field-modal__content--range' => $isRange && ! $multiStep,
                    'tedi-date-time-field-modal__content--single-month' => $singleMonthRange && ! $multiStep,
                    'tedi-date-time-field-modal__content--step' => $multiStep,
                    'tedi-date-time-field-modal__content--wide-step' => $isRange && $numberOfMonthsResolved > 1 && $multiStep,
                ])"
                :style="filled($stepWidth) ? '--_tedi-date-time-field-modal-step-width: '.$stepWidth : null"
            >
                @if (! $multiStep || $step === 'date')
                    <tedi:calendar :attributes="new \Illuminate\View\ComponentAttributeBag(['class' => 'tedi-date-time-field-modal__calendar', 'bordered' => false] + $calendarProps)" />
                @endif
                @if (! $multiStep)
                    <div class="tedi-date-time-field-modal__separator" aria-hidden="true">
                        <span class="tedi-date-time-field-modal__separator-line"></span>
                    </div>
                @endif
                @if (! $multiStep || $step === 'time')
                    @if ($isRange)
                        <div class="tedi-date-time-field-modal__times">
                            @if ($rangeSwitch)
                                <div class="tedi-date-time-field-modal__time">
                                    @include('tedi::partials.date-time-field._range-switch-panel', ['panelId' => $inputId.'-modal-range-time', 'inModal' => true])
                                </div>
                            @else
                                @foreach ($rangeEnds as $kind => $end)
                                    <div class="tedi-date-time-field-modal__time">
                                        <div @class([
                                            'tedi-date-time-field-modal__time-header',
                                            'tedi-date-time-field-modal__time-header--centered' => $end['dateLabel'] === '',
                                        ])>
                                            <span class="tedi-date-time-field-modal__heading">{{ $end['heading'] }}</span>
                                            @if ($end['dateLabel'] !== '')
                                                <span class="tedi-date-time-field-modal__date">{{ $end['dateLabel'] }}</span>
                                            @endif
                                        </div>
                                        @include('tedi::partials.date-time-field._range-picker', ['kind' => $kind, 'end' => $end, 'label' => $end['heading'], 'inModal' => true])
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    @else
                        <div class="tedi-date-time-field-modal__time">
                            @if (! $multiStep)
                                <span class="tedi-date-time-field-modal__heading">{{ $timeHeadingText }}</span>
                            @endif
                            @if ($singleSlots !== null)
                                <tedi:time-picker
                                    role="group"
                                    :aria-label="$timeHeadingText"
                                    :value="$singleTime"
                                    variant="slots"
                                    :time-slots="$singleSlots"
                                    :show-slot-indicator="$gridVariant === 'radio'"
                                    :columns="$slotColumnsResolved"
                                />
                            @else
                                <tedi:time-picker :value="$singleTime" variant="scroll" :minute-step="$minuteStep" />
                            @endif
                        </div>
                    @endif
                @endif
            </tedi:modal-content>
            <tedi:modal-footer>
                @if ($multiStep && $step === 'time')
                    <tedi:button class="tedi-date-time-field-modal__back" variant="neutral" :icon-only="true" :aria-label="$backLabel ?? __('tedi::tedi.date-time-field.back')" data-date-time-field-step="date"><tedi:icon name="arrow_back" color="inherit" /></tedi:button>
                @endif
                @if ($multiStep && $step === 'date')
                    <tedi:button icon-end="arrow_forward" :disabled="! $datesPicked" data-date-time-field-step="time">{{ __('tedi::tedi.date-time-field.next') }}</tedi:button>
                @else
                    {{-- Backticks, not quotes: the event name is not a class, and
                         IntegrityTest harvests quoted 'tedi-…' literals as classes. --}}
                    <tedi:button :disabled="! $canConfirm" x-on:click="$dispatch(`tedi-date-time-field-confirm`)">{{ __('tedi::tedi.date-field.confirm') }}</tedi:button>
                @endif
            </tedi:modal-footer>
        </tedi:modal>
    @endif
</tedi-date-time-field>
