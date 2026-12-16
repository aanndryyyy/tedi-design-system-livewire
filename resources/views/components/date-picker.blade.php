{{--
    TEDI Date picker — DOCUMENTED SUBSET. DEPRECATED.
    Port of angular/src/tedi/components/form/date-picker/{date-picker.component.ts,date-picker.component.html}

    DEPRECATED upstream (Angular 9.0): `tedi-date-picker` is marked
    `@deprecated Use tedi-date-field instead` and logs a `warnDeprecated` notice
    on construction. This port keeps rendering it unchanged; use
    `tedi:date-field` for new work. Nothing is logged here — a server-side
    warning per render would be noise, and the deprecation is the docblock's
    job.

    Root element. The Angular selector is the element `tedi-date-picker`, and the
    vendored SCSS styles it as an ELEMENT selector
    (resources/scss/components/form/date-picker/date-picker.component.scss:1) — it
    carries the field border, background and every `:has()` state rule. There is no
    matching CLASS rule (a boundary-anchored grep of dist/tedi.css returns 0), so the
    root is the literal custom element and carries NO block class at all
    (CONVENTIONS.md §4, "element selectors in the vendored SCSS"). The element rule
    sets `display: flex` itself, so the swap needs no fallback.

    {{ $attributes }} placement. This is a composite wrapping a single native
    control, so the attribute bag goes on the <input> and the wrapper stays static —
    CONVENTIONS.md §6's native-control carve-out, the same resolution
    select.blade.php takes. That is what makes `wire:model` land on the real input.

    Divergences from Angular:

    * The <tedi-popover> / <tedi-popover-content> wrapper around the calendar is
      DROPPED; the calendar panel renders under `@if($open)` beside the toggle and
      is placed by `tediFieldOverlay` (see below). The vendored
      `tedi-date-picker__calendar` rule is `display:block; width:fit-content` plus a
      background and radius — it carries no positioning of its own.
    * `open` and `currentView` are Angular runtime signals surfaced as explicit props
      (CONVENTIONS.md §5), since Blade renders once on the server.
    * `yearPageIndex` is likewise the Angular signal surfaced as a prop; it selects
      which 12-year page the year grid shows.
    * `disabled` (deprecated in Angular in favour of `disabledMatchers`) and
      `disabledMatchers` are dropped: both accept `Date`, ranges, or a
      `(date) => boolean` predicate, none of which has a server-side analogue. They
      are replaced by the flat `disabledDays` array of `Y-m-d` strings.
    * From `disabledDays` and the year range the header's dropdowns get
      Angular's `disabledMonths()` / `disabledYears()` (a month with every day
      disabled, a year with every month disabled) and the prev/next buttons
      its `canGoPrev()` / `canGoNext()` (an enabled month exists before /
      after the shown one, within the year range) — View\CalendarAvailability.
      Picking a month or year in the header dispatches
      `tedi-date-picker-month-select` / `tedi-date-picker-year-select`; see
      date-picker-header.blade.php.
    * `closeOnSelect` is dropped — pure runtime behaviour with no markup effect.
    * `value` on the <input> is emitted only when `selected` is non-empty. Angular
      always writes the (possibly empty) formatted value; emitting `value=""` here
      would blank a `wire:model`-bound field on the initial server render.
    * The formatted input value is Angular's `formatDate()`, i.e.
      `Intl.DateTimeFormat("et-EE", {2-digit day/month, numeric year})` → `d.m.Y`.
      Reproduced with plain `date()` so the package does not depend on ext-intl,
      which composer.json does not declare.
    * `output()` events (`selected`/`month` two-way binding, day selection, calendar
      open/close) are not re-emitted as such (CONVENTIONS.md §7 item 2). Every
      control dispatches a bubbling DOM event instead
      (resources/js/src/picker-events.js), and the owner re-renders. Most of
      them do not pass through the <input> that carries `$attributes` (only
      the ones it dispatches itself: `-input`, and `-open` / `-close` with
      `allow-manual-input` off), so listen on an element around the picker:
        tedi-date-picker-open / -close  the toggle (and the input when
                                        `allow-manual-input` is false);
                                        Escape and an outside press close
                                        through tediFieldOverlay, with
                                        `detail.reason`
        tedi-date-picker-select         { date } — a day (`closeOnSelect`,
                                        upstream's default, is the owner's)
        tedi-date-picker-clear          the clear button
        tedi-date-picker-input          { value } — the typed text, on `change`
        tedi-date-picker-navigate       { month, view, yearPageIndex } — the
                                        state the chevrons, the grid-mode
                                        labels, the year-page buttons and the
                                        month / year grid cells lead to,
                                        computed here (`navigation`,
                                        `monthTargets`, `yearTargets`)
      The header dropdowns' `-month-select` / `-year-select` carry that state
      as `detail.navigate` too. Escape in the month / year grid goes back to
      the day grid instead of closing.
    * The calendar panel is placed by `tediFieldOverlay` against the toggle
      (tedi-popover's `bottom-end` list with preventOverflow, 8px); without
      JS it sits `absolute` below the toggle.
    * Two Angular 8.x fixes are runtime-only and have nothing to port:
      - #610: a manually TYPED date that is disabled is rejected on blur
        (`parsed && !isDisabled(parsed)`). Upstream validates typed input only,
        never a bound value, so a disabled `selected` passed here still renders
        selected — exactly as Angular's `writeValue` does. Validating it is the
        consumer's (Livewire's) job.
      - #635: month/year switching built its anchor with `setMonth()` on the
        current day, overflowing into the next month on the 29th–31st. This port
        never does month arithmetic on a day: every month it renders is built
        from day 1 (`mktime(0, 0, 0, $m, 1, $y)`), which is what the fix
        (`monthAnchor()`) makes Angular do.
--}}
@props([
    /** Selected date (any strtotime-parsable string or timestamp). */
    'selected' => null,
    /** Currently shown month. Defaults to today. */
    'month' => null,
    /** Shows or hides the calendar navigation controls (previous/next month buttons). */
    'showNavigation' => true,
    /** Month selector mode: none|label|grid|dropdown. */
    'monthMode' => 'dropdown',
    /** Year selector mode: none|label|grid|dropdown. */
    'yearMode' => 'dropdown',
    /** Explicit starting year for the year list. Null uses `current year - 100`. */
    'startYear' => null,
    /** Explicit ending year for the year list. Null uses `current year + 20`. */
    'endYear' => null,
    /** Id for the <input>. Auto-generated (Tedi::id()) when omitted. */
    'inputId' => null,
    /** Input placeholder. */
    'inputPlaceholder' => null,
    /** default|error|valid */
    'inputState' => 'default',
    /** default|small */
    'inputSize' => 'default',
    /** Is the input disabled? */
    'inputDisabled' => false,
    /** Is manual typing into the input allowed? */
    'allowManualInput' => true,
    /** Show ISO week numbers before the calendar grid. */
    'showWeekNumbers' => false,
    /** month-grid|year-grid|calendar-grid — which view the open calendar shows. */
    'currentView' => 'calendar-grid',
    /** Whether the calendar panel is open. Angular's `popover().isOpen()` as an explicit prop. */
    'open' => false,
    /** Dates that cannot be selected, as `Y-m-d` strings. Replaces Angular's matcher objects. */
    'disabledDays' => [],
    /** Which 12-year page the year grid shows. Angular's `yearPageIndex` signal as an explicit prop. */
    'yearPageIndex' => 0,
])

@php
    // Unconditional: `aria-controls` on the input and the grid/header ids all
    // reference it on every render path, so it must not depend on a branch being
    // taken (precedent: select.blade.php).
    $inputId = $inputId ?? \Tedi\Livewire\Tedi::id('tedi-date-picker-');
    // Derived from the input's id: with an `input-id` it is the same on every
    // render, so a Livewire morph (which matches elements by id) keeps the
    // grid and the focus in it. Without one the input id is random anyway.
    $uniqueId = 'tedi-date-picker-id--'.substr(md5($inputId), 0, 8);

    $selectedTs = $selected ? (is_numeric($selected) ? (int) $selected : strtotime($selected)) : null;
    $selectedTs = $selectedTs ?: null;

    $monthTs = $month ? (is_numeric($month) ? (int) $month : strtotime($month)) : time();
    $monthTs = $monthTs ?: time();

    // years() / pagedYears() / hasPrevYearPage() / hasNextYearPage()
    $currentYear = (int) date('Y');
    $rangeStart = $startYear ?? $currentYear - 100;
    $rangeEnd = $endYear ?? $currentYear + 20;
    $yearsPerPage = 12;
    $pageStart = min($rangeStart, $rangeEnd) + ((int) $yearPageIndex * $yearsPerPage);
    $yearCount = abs($rangeEnd - $rangeStart) + 1;

    $selectedYear = (int) date('Y', $monthTs);

    // years() / disabledMonths() / disabledYears() / canGoPrev() / canGoNext()
    $years = range(min($rangeStart, $rangeEnd), max($rangeStart, $rangeEnd));
    $availability = new \Tedi\Livewire\View\CalendarAvailability(is_array($disabledDays) ? $disabledDays : []);
    $shownMonth = (int) date('n', $monthTs);
    $canGoPrev = false;
    $prevTarget = null;
    for ($y = $selectedYear, $m = $shownMonth - 1; $y >= $years[0]; $m--) {
        if ($m < 1) { $m = 12; $y--; }
        if ($y < $years[0]) break;
        if (! $availability->isMonthDisabled($y, $m)) { $canGoPrev = true; $prevTarget = [$y, $m]; break; }
    }
    $canGoNext = false;
    $nextTarget = null;
    for ($y = $selectedYear, $m = $shownMonth + 1; $y <= end($years); $m++) {
        if ($m > 12) { $m = 1; $y++; }
        if ($y > end($years)) break;
        if (! $availability->isMonthDisabled($y, $m)) { $canGoNext = true; $nextTarget = [$y, $m]; break; }
    }

    // What each header and grid control leads to — Angular's prevMonth(),
    // nextMonth(), onMonthClick(), onYearClick(), prev/nextYearPage(),
    // onMonthSelect() and onYearSelect() — as the `tedi-date-picker-navigate`
    // detail picker-events.js dispatches. Null: upstream ignores the click
    // (a month or year with no enabled day).
    $go = function (int $year, int $month, string $view, int $page) {
        return ['month' => sprintf('%04d-%02d-01', $year, $month), 'view' => $view, 'yearPageIndex' => $page];
    };
    $page = (int) $yearPageIndex;
    // Only an open picker renders these controls (the year list is long).
    $navigation = [];
    $monthTargets = [];
    $yearTargets = [];
    if ($open) {
    $navigation = [
        'prev' => $prevTarget ? $go($prevTarget[0], $prevTarget[1], 'calendar-grid', $page) : null,
        'next' => $nextTarget ? $go($nextTarget[0], $nextTarget[1], 'calendar-grid', $page) : null,
        'monthGrid' => $go($selectedYear, $shownMonth, 'month-grid', $page),
        'yearGrid' => $go($selectedYear, $shownMonth, 'year-grid', (int) floor(max(0, array_search($selectedYear, $years, true)) / $yearsPerPage)),
        'prevYearPage' => $go($selectedYear, $shownMonth, 'year-grid', max(0, $page - 1)),
        'nextYearPage' => $go($selectedYear, $shownMonth, 'year-grid', $page + 1),
    ];
    for ($i = 0; $i < 12; $i++) {
        $monthTargets[$i] = $availability->isMonthDisabled($selectedYear, $i + 1) ? null : $go($selectedYear, $i + 1, 'calendar-grid', $page);
    }
    foreach ($years as $year) {
        if ($availability->isYearDisabled($year)) {
            $yearTargets[$year] = null;
            continue;
        }
        // The shown month if it has an enabled day that year, else the first that does.
        $targetMonth = $shownMonth;
        if ($availability->isMonthDisabled($year, $targetMonth)) {
            for ($m = 1; $m <= 12; $m++) {
                if (! $availability->isMonthDisabled($year, $m)) { $targetMonth = $m; break; }
            }
        }
        $yearTargets[$year] = $go($year, $targetMonth, 'calendar-grid', $page);
    }
    }

    $inputValue = $selectedTs ? date('d.m.Y', $selectedTs) : null;

    // tedi-popover's `bottom-end` with preventOverflow (time-field.blade.php
    // takes the same list), against the toggle, 8px.
    $overlayConfig = [
        'anchor' => '.tedi-date-picker__toggle',
        'positions' => ['bottom-end', 'bottom-start', 'top-end', 'top-start'],
        'gap' => 8,
        'push' => true,
        // Double quotes: an event name, not a class (IntegrityTest).
        'closeEvent' => "tedi-date-picker-close",
        'host' => "tedi-date-picker",
        // closeCalendar() (a pick) focuses the input; the popover's Escape
        // returns to its trigger; on open, focusDate(active).
        'returnFocus' => ".tedi-date-picker__input",
        'escapeFocus' => ".tedi-date-picker__toggle",
        'initialFocus' => '.tedi-date-picker__grid [tabindex="0"]|.tedi-date-picker__month-year-button:not([disabled])',
    ];
@endphp

<tedi-date-picker{{ $allowManualInput ? '' : ' data-input-trigger' }}>
    <input
        @readonly(! $allowManualInput)
        @disabled($inputDisabled)
        {{ $attributes->class([
            'tedi-date-picker__input',
            'tedi-date-picker__input--small' => $inputSize === 'small',
            'tedi-date-picker__input--valid' => $inputState === 'valid',
            'tedi-date-picker__input--error' => $inputState === 'error',
        ])->merge(array_filter([
            'type' => 'text',
            'role' => 'combobox',
            'aria-autocomplete' => 'none',
            'aria-haspopup' => 'dialog',
            'id' => $inputId,
            'placeholder' => $inputPlaceholder,
            // Strings, not booleans: array_filter() would drop a PHP false and the
            // attribute would vanish, where Angular always renders it.
            'aria-expanded' => ! $inputDisabled && $open ? 'true' : 'false',
            'aria-controls' => $uniqueId,
            'aria-readonly' => $allowManualInput ? 'false' : 'true',
            'value' => $inputValue,
        ])) }}
    />

    <div class="tedi-date-picker__input-buttons" @if ($open) style="position: relative" @endif>
        @if ($selectedTs)
            <tedi:closing-button
                size="small"
                class="tedi-date-picker__clear"
                :icon-size="18"
                :aria-label="__('tedi::tedi.date-picker.clear-date')"
                :disabled="$inputDisabled"
            />
            <tedi:separator axis="vertical" size="1rem" />
        @endif

        <tedi:button
            variant="neutral"
            size="small"
            class="tedi-date-picker__toggle"
            icon-start="calendar_today"
            :icon-only="true"
            :aria-label="__('tedi::tedi.date-picker.open-calendar')"
            :disabled="$inputDisabled"
        />

        @if ($open)
            {{-- `<tedi-popover position="bottom-end" preventOverflow>` around the
                 calendar: tediFieldOverlay places it against the toggle with
                 the popover's position list, and closes it on Escape or an
                 outside press. `data-view` lets Escape in the month / year
                 grid go back to the day grid first, as upstream's
                 onCalendarKeyDown() does. --}}
            <div class="tedi-date-picker__calendar"
                data-view="{{ $currentView }}"
                data-back="{{ json_encode($go($selectedYear, $shownMonth, 'calendar-grid', $page)) }}"
                style="position: absolute; top: calc(100% + 8px); right: 0; z-index: var(--z-index-dropdown)"
                x-data="tediFieldOverlay(@js($overlayConfig))"
                x-show="! fieldOverlayHidden"
            >
                <tedi:date-picker-header
                    :unique-id="$uniqueId"
                    :current-view="$currentView"
                    :month="$monthTs"
                    :month-mode="$monthMode"
                    :year-mode="$yearMode"
                    :show-navigation="$showNavigation"
                    :selected-year="$selectedYear"
                    :years="$years"
                    :disabled-months="$availability->disabledMonthIndexes($selectedYear)"
                    :disabled-years="$availability->disabledYears($years)"
                    :can-go-prev="$canGoPrev"
                    :can-go-next="$canGoNext"
                    :has-prev-year-page="$yearPageIndex > 0"
                    :has-next-year-page="((int) $yearPageIndex + 1) * $yearsPerPage < $yearCount"
                    :navigation="$navigation"
                    :month-targets="$monthTargets"
                    :year-targets="$yearTargets"
                />

                @if ($currentView === 'calendar-grid')
                    <tedi:date-picker-calendar-grid
                        :grid-id="$uniqueId"
                        :month="$monthTs"
                        :show-week-numbers="$showWeekNumbers"
                        :active-date="$selectedTs"
                        :selected="$selectedTs"
                        :disabled-days="$disabledDays"
                    />
                @elseif ($currentView === 'month-grid')
                    <tedi:date-picker-month-grid :current-month="$monthTs" :targets="$monthTargets" />
                @elseif ($currentView === 'year-grid')
                    <tedi:date-picker-year-grid
                        :page-start="$pageStart"
                        :page-size="$yearsPerPage"
                        :selected-year="$selectedYear"
                        :targets="$yearTargets"
                    />
                @endif
            </div>
        @endif
    </div>
</tedi-date-picker>
