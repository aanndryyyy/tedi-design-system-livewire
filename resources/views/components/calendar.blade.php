{{--
    TEDI Calendar — DOCUMENTED SUBSET.
    Port of angular/src/tedi/components/content/calendar/{calendar.component.ts,calendar.component.html}

    Root element: a <div> carrying the host classes. `tedi-calendar` is NOT one of
    the tags the vendored SCSS targets with an ELEMENT selector (verified by
    grepping the whole resources/scss tree — `tedi-date-picker` is the only hit in
    this family), so CONVENTIONS.md §4's custom-element ruling does not apply and
    the precedent is radio-card-group.blade.php. `{{ $attributes }}` sits on that
    single root.

    The default `monthYearSelectType="dropdown"` renders the header's month
    and year dropdowns (<tedi:dropdown> listboxes). Picking an option
    dispatches `tedi-calendar-month-change` / `tedi-calendar-year-change`
    with the calendar's next `currentMonth` in the detail — see
    calendar-header.blade.php — rather than moving the calendar itself.

    Class dropped because dist/tedi.css ships no rule for it (CONVENTIONS.md §4
    "classes Angular emits but TEDI never styles"; restore on a re-sync if TEDI
    ever adds the rule):
      * `tedi-calendar--multi-month` (Angular emits it when numberOfMonths > 1)

    Further divergences:
    * `localeCode` is DROPPED — month/weekday names come from the existing
      `date-picker.*` translation keys, not `Intl`, because `ext-intl` is not a
      declared dependency of this package. `firstDayOfWeek`, which Angular
      derived from the locale, is an explicit numeric prop instead.
    * `disabledMatchers`, `shouldDisableMonth` and `shouldDisableYear` are
      callable/object matchers with no server-side analogue — they are replaced
      by the flat `disabledDays` array (CONVENTIONS.md §5), plus the port-only
      `minDate` / `maxDate` for the `{ before }` / `{ after }` matchers a flat
      list cannot express (every past date, say). Both are strict, as the
      matchers are: the boundary day itself stays enabled.
    * From those day lists the calendar works out, as Angular's
      `effectiveIsMonthDisabled()` / `effectiveIsYearDisabled()` do, which
      months and years have no selectable day left
      (View\CalendarAvailability). That disables their options in the header
      dropdowns, their cells in the month/year grids, and the prev/next
      chevrons when the month (days view) or year (months view) they would
      move to is fully disabled. `minYear` / `maxYear` bound the year
      dropdown and the year-page chevrons, with Angular's defaults (100 years
      back, 20 forward).
    * Angular distinguishes `availableDays === undefined` from `[]` (an
      explicitly-empty whitelist disables every day). Blade cannot tell the two
      apart, so an empty array means "no whitelist" and disables nothing.
    * `--_tedi-calendar-month-count` IS emitted (the SCSS `width: calc(…)` needs
      it). `--_tedi-calendar-fit-columns` is JS-measured and dropped; the vendored
      SCSS authorises that itself — "The fallback to --_tedi-calendar-month-count
      keeps it correct before/without the measurement (e.g. SSR)".
    * `ControlValueAccessor` and the breakpoint form of `numberOfMonths` are
      not ported (CONVENTIONS.md §7 items 1, 2). The calendar does not move
      or select on its own: Blade renders once, and the owner re-renders.
      Every control reports what upstream would have done as a bubbling DOM
      event (resources/js/src/picker-events.js, reading the root's
      `data-calendar` and each cell's `data-date`):
        tedi-calendar-select       { date, day } — upstream's `select`: the
                                   next value for `mode`, and the 'Y-m-d' picked
        tedi-calendar-prev / -next { currentMonth, view, yearPageStart }
        tedi-calendar-view-change  { view, currentMonth, yearPageStart } — a
                                   grid-mode label, or a month / year cell
                                   below `selectionLevel`
      plus the header dropdowns' `tedi-calendar-month-change` /
      `-year-change`. A Livewire owner stores them, e.g.
      `wire:tedi-calendar-select="$set('value', $event.detail.date)"`.
    * `selectionLevel` SEEDS `view`. Angular's constructor runs
      `effect(() => this.view.set(this.selectionLevel()))`
      (calendar.component.ts:216-219), so at first paint the rendered grid is
      always the `selectionLevel` one — `view` is a `model()` that only diverges
      later, when header navigation writes back to it. Server-side there is no
      "later", so `view` defaults to `selectionLevel` and an explicitly-passed
      `view` still wins (Angular would overwrite it at init; letting it win here
      is what makes the MonthView / YearView stories expressible, and is the §5
      explicit-prop stand-in for the runtime signal).
    * `required` is declared for API parity but is behavioural only — it changes
      nothing in the rendered markup, and is declared (rather than omitted) so it
      does not leak into the DOM as a stray attribute.
--}}
@props([
    /** days|months|years — which view renders. Defaults to `selectionLevel`. */
    'view' => null,
    /** First (left-most) month shown. Any strtotime()-able value; null → the current month. */
    'currentMonth' => null,
    /**
     * Selected value; shape follows `mode`:
     *   single   → 'Y-m-d'
     *   multiple → ['Y-m-d', …]
     *   range    → ['from' => 'Y-m-d', 'to' => 'Y-m-d'|null]
     */
    'value' => null,
    /** single|multiple|range */
    'mode' => 'single',
    /** days|months|years — lowest level the user can commit to; also seeds `view`. */
    'selectionLevel' => 'days',
    /** Render the leading/trailing days of the adjacent months. */
    'showOutsideDays' => true,
    /** Render the ISO week-number column. */
    'showWeekNumbers' => false,
    /** Show the previous/next chevrons in the header. */
    'showNavigation' => true,
    /** Render the outer border and rounded corners. */
    'bordered' => true,
    /**
     * Grow to fill the container's width instead of a fixed width; cells keep a
     * square aspect ratio. Wrap in a sized container to control the scale (Angular 10, #505).
     */
    'fullWidth' => false,
    /** dropdown|grid|static — how the header exposes month/year picking. */
    'monthYearSelectType' => 'dropdown',
    /** When mode='multiple', prevents clearing the last date. Behavioural only. */
    'required' => false,
    /** How many consecutive months render side by side. */
    'numberOfMonths' => 1,
    /** Disables all interactions. */
    'inputDisabled' => false,
    /** First column of the day grid: 0 = Sunday … 6 = Saturday. */
    'firstDayOfWeek' => 1,
    /** First year of the year page. null → year(currentMonth) - 5. */
    'yearPageStart' => null,
    /** Days that cannot be selected, as 'Y-m-d' strings. */
    'disabledDays' => [],
    /** Whitelist of selectable days, as 'Y-m-d' strings. Empty = no whitelist. */
    'availableDays' => [],
    /** Blacklist of unavailable days, as 'Y-m-d' strings. */
    'unavailableDays' => [],
    /** ['Y-m-d' => ['type' => 'success|danger|warning|inactive', 'label' => '…']] */
    'dayStatus' => [],
    /** Hovered day driving the range preview modifiers, as 'Y-m-d'. */
    'hoveredDate' => null,
    /** Port-only: days before this 'Y-m-d' are disabled (Angular's `{ before }` matcher). */
    'minDate' => null,
    /** Port-only: days after this 'Y-m-d' are disabled (Angular's `{ after }` matcher). */
    'maxDate' => null,
    /** Earliest year in the year dropdown. null → the current year - 100. */
    'minYear' => null,
    /** Latest year in the year dropdown. null → the current year + 20. */
    'maxYear' => null,
])

@php
    // Angular: effect(() => this.view.set(this.selectionLevel())) — the grid at
    // first paint is always the selectionLevel one. An explicit `view` still
    // wins here; see the header comment.
    $view = $view ?? $selectionLevel;

    $monthTs = time();
    if ($currentMonth instanceof \DateTimeInterface) {
        $monthTs = $currentMonth->getTimestamp();
    } elseif (is_int($currentMonth)) {
        $monthTs = $currentMonth;
    } elseif (is_string($currentMonth) && $currentMonth !== '') {
        $monthTs = strtotime($currentMonth) ?: time();
    }

    $baseMonth = (int) date('n', $monthTs);
    $baseYear = (int) date('Y', $monthTs);
    $numberOfMonths = max(1, (int) $numberOfMonths);

    // monthDates() — addMonths(currentMonth, i), normalised to the 1st.
    $monthDates = [];
    for ($i = 0; $i < $numberOfMonths; $i++) {
        $monthDates[] = date('Y-m-d', mktime(0, 0, 0, $baseMonth + $i, 1, $baseYear));
    }

    // selectedSingle() — only `single` mode feeds the month/year grids.
    $selectedSingle = $mode === 'single' && is_string($value) && $value !== ''
        ? (strtotime($value) ?: null)
        : null;

    $resolvedYearPageStart = $yearPageStart !== null && $yearPageStart !== ''
        ? (int) $yearPageStart
        : $baseYear - 5;
    $yearPageSize = 12;

    // resolvedMinYear() / resolvedMaxYear()
    $resolvedMinYear = $minYear !== null && $minYear !== '' ? (int) $minYear : (int) date('Y') - 100;
    $resolvedMaxYear = $maxYear !== null && $maxYear !== '' ? (int) $maxYear : (int) date('Y') + 20;

    // computedDisabledMatchers() → effectiveIsMonthDisabled() / effectiveIsYearDisabled()
    $availability = new \Tedi\Livewire\View\CalendarAvailability(
        is_array($disabledDays) ? $disabledDays : [],
        is_array($availableDays) ? $availableDays : [],
        is_array($unavailableDays) ? $unavailableDays : [],
        $minDate,
        $maxDate,
    );
    $headerYears = $view === 'years' ? [] : range($resolvedMinYear, max($resolvedMinYear, $resolvedMaxYear));

    // Per header: its month/year option states and its prev/next chevrons
    // (calendar-header.component.ts prevDisabled() / nextDisabled()).
    $headerState = function (int $year, int $month) use ($availability, $view, $numberOfMonths, $headerYears) {
        if ($view === 'months') {
            return [
                'disabledMonths' => [],
                'disabledYears' => $availability->disabledYears($headerYears),
                'prevDisabled' => $availability->isYearDisabled($year - 1),
                'nextDisabled' => $availability->isYearDisabled($year + 1),
            ];
        }

        if ($view === 'years') {
            return ['disabledMonths' => [], 'disabledYears' => [], 'prevDisabled' => false, 'nextDisabled' => false];
        }

        return [
            'disabledMonths' => $availability->disabledMonthIndexes($year),
            'disabledYears' => $availability->disabledYears($headerYears),
            'prevDisabled' => $availability->isMonthDisabled($year, $month - 1),
            'nextDisabled' => $availability->isMonthDisabled($year, $month + $numberOfMonths),
        ];
    };

    // What picker-events.js needs to turn a click into upstream's next state
    // (applyModeSelection(), handlePrev() / handleNext(), the drill-down):
    // read from the markup at click time, so a morph needs no re-wiring.
    $dayKey = function ($day) {
        if ($day instanceof \DateTimeInterface) {
            return $day->format('Y-m-d');
        }
        if (! is_string($day) || $day === '') {
            return null;
        }
        $ts = strtotime($day);

        return $ts === false ? null : date('Y-m-d', $ts);
    };
    $clientValue = match ($mode) {
        'multiple' => array_values(array_filter(array_map($dayKey, is_array($value) ? $value : []))),
        'range' => is_array($value)
            ? ['from' => $dayKey($value['from'] ?? null), 'to' => $dayKey($value['to'] ?? null)]
            : null,
        default => is_array($value) ? null : $dayKey($value),
    };
    $clientState = [
        'mode' => $mode,
        'value' => $clientValue,
        'required' => (bool) $required,
        'selectionLevel' => $selectionLevel,
        'view' => $view,
        'currentMonth' => $monthDates[0],
        'yearPageStart' => $resolvedYearPageStart,
        'disabled' => (bool) $inputDisabled,
    ];

    // The day grid takes a flat list, so minDate / maxDate become the days
    // they disable within each grid's six-week window.
    $gridDisabledDays = function (string $monthDate) use ($availability, $disabledDays) {
        $first = strtotime($monthDate);

        return array_merge(
            is_array($disabledDays) ? $disabledDays : [],
            $availability->boundDisabledDays(date('Y-m-d', strtotime('-7 days', $first)), date('Y-m-d', strtotime('+42 days', $first))),
        );
    };
@endphp

<div {{ $attributes->class([
    'tedi-calendar',
    'tedi-calendar--disabled' => (bool) $inputDisabled,
    'tedi-calendar--with-week-numbers' => (bool) $showWeekNumbers,
    'tedi-calendar--bordered' => (bool) $bordered,
    'tedi-calendar--full-width' => (bool) $fullWidth,
])->style([
    '--_tedi-calendar-month-count: '.$numberOfMonths,
])->merge([
    'data-calendar' => json_encode($clientState),
]) }}>
    @if ($view === 'days')
        <div class="tedi-calendar__months">
            @foreach ($monthDates as $index => $monthDate)
                @php($state = $headerState((int) substr($monthDate, 0, 4), (int) substr($monthDate, 5, 2)))
                <div class="tedi-calendar__month">
                    <tedi:calendar-header
                        :current-month="$monthDate"
                        view="days"
                        :show-navigation="$showNavigation"
                        :month-year-select-type="$monthYearSelectType"
                        :min-year="$resolvedMinYear"
                        :max-year="$resolvedMaxYear"
                        :disabled-months="$state['disabledMonths']"
                        :disabled-years="$state['disabledYears']"
                        :prev-disabled="$state['prevDisabled']"
                        :next-disabled="$state['nextDisabled']"
                        :year-page-start="$resolvedYearPageStart"
                        :number-of-months="$numberOfMonths"
                        :month-offset="$index"
                        :input-disabled="$inputDisabled"
                    />
                    <tedi:calendar-day-grid
                        :month="$monthDate"
                        :mode="$mode"
                        :value="$value"
                        :first-day-of-week="$firstDayOfWeek"
                        :show-outside-days="$showOutsideDays"
                        :show-week-numbers="$showWeekNumbers"
                        :input-disabled="$inputDisabled"
                        :disabled-days="$gridDisabledDays($monthDate)"
                        :available-days="$availableDays"
                        :unavailable-days="$unavailableDays"
                        :day-status="$dayStatus"
                        :hovered-date="$hoveredDate"
                    />
                </div>
            @endforeach
        </div>
    @elseif ($view === 'months')
        @php($state = $headerState($baseYear, $baseMonth))
        <div class="tedi-calendar__month">
            <tedi:calendar-header
                :current-month="$monthDates[0]"
                view="months"
                :show-navigation="$showNavigation"
                :month-year-select-type="$monthYearSelectType"
                :min-year="$resolvedMinYear"
                :max-year="$resolvedMaxYear"
                :disabled-years="$state['disabledYears']"
                :prev-disabled="$state['prevDisabled']"
                :next-disabled="$state['nextDisabled']"
                :year-page-start="$resolvedYearPageStart"
                :number-of-months="$numberOfMonths"
                :input-disabled="$inputDisabled"
            />
            <tedi:calendar-month-grid
                :year="$baseYear"
                :selected-month="$selectedSingle"
                :disabled-months="$availability->disabledMonthIndexes($baseYear)"
                :input-disabled="$inputDisabled"
            />
        </div>
    @else
        <div class="tedi-calendar__month">
            <tedi:calendar-header
                :current-month="$monthDates[0]"
                view="years"
                :show-navigation="$showNavigation"
                :month-year-select-type="$monthYearSelectType"
                :min-year="$resolvedMinYear"
                :max-year="$resolvedMaxYear"
                :year-page-start="$resolvedYearPageStart"
                :year-page-size="$yearPageSize"
                :number-of-months="$numberOfMonths"
                :input-disabled="$inputDisabled"
            />
            <tedi:calendar-year-grid
                :page-start="$resolvedYearPageStart"
                :page-size="$yearPageSize"
                :selected-year="$selectedSingle ? (int) date('Y', $selectedSingle) : null"
                :disabled-years="$availability->disabledYears(range($resolvedYearPageStart, $resolvedYearPageStart + $yearPageSize - 1))"
                :input-disabled="$inputDisabled"
            />
        </div>
    @endif

    {{-- calendar.component.scss:55 has `&:empty { display: none }`. Blade
         indentation would put whitespace inside the div, `:empty` would stop
         matching, and an empty footer would render a stray top border — so this
         div MUST stay on one line with nothing around the slot. --}}
    <div class="tedi-calendar__footer">{{ $footer ?? '' }}</div>
</div>
