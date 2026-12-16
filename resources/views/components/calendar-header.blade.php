{{--
    TEDI Calendar header — DOCUMENTED SUBSET.
    Port of angular/src/tedi/components/content/calendar/calendar-header/{calendar-header.component.ts,calendar-header.component.html}

    Root element: the Angular template's own <div class="tedi-calendar-header">.
    `tedi-calendar-header` has no ELEMENT selector in the vendored SCSS, so no
    custom element is rendered (CONVENTIONS.md §4 ruling, evidenced by a grep of
    the whole vendored tree). `{{ $attributes }}` sits on that single root.

    `monthYearSelectType="dropdown"` composes <tedi:dropdown> /
    -trigger / -content / -item exactly as Angular composes <tedi-dropdown>:
    a `listbox` of the twelve months (days view) and one of the years
    `minYear`…`maxYear` (days and months views), the current one
    `aria-selected`, the fully disabled ones `aria-disabled`. Opening, keyboard
    (Arrow/Home/End, Enter/Space, Escape, Tab), focus return and placement
    are `tediDropdown`'s, as for every dropdown. Two Blade-side differences:
    the trigger <button> sits inside a <tedi-dropdown-trigger> wrapper (see
    dropdown-trigger.blade.php), and each dropdown gets a generated
    `container-id` so the trigger / list ARIA pairing upstream generates is
    emitted.

    Picking an option does not re-render the calendar: Blade renders once, and
    Angular's `monthChange` / `yearChange` outputs are not re-emitted
    (CONVENTIONS.md §7 item 2). It dispatches a bubbling DOM event instead,
    which a Livewire or Alpine owner turns into a new `current-month`:

      tedi-calendar-month-change  detail { date, currentMonth, month }
      tedi-calendar-year-change   detail { date, currentMonth, year }

    `date` is the 'Y-m-d' Angular's output carries (the 1st of the picked
    month; 1 January of the picked year). `currentMonth` is what the owning
    calendar's `current-month` becomes — Angular's
    handleHeaderMonthChange() / handleHeaderYearChange(), which keep the year
    (or month) the header shows and subtract the header's position in a
    multi-month calendar (`monthOffset`). `month` is 1–12, `year` the year.
    E.g. `wire:tedi-calendar-month-change="$set('month', $event.detail.currentMonth)"`
    on the <tedi:calendar>.

    Classes dropped because dist/tedi.css ships no rule for them (CONVENTIONS.md
    §4 "classes Angular emits but TEDI never styles"; restore on a re-sync if
    TEDI ever adds the rules):
      * `tedi-calendar-header__dropdown--month`
      * `tedi-calendar-header__dropdown--year`

    Further divergences:
    * `localeCode` is DROPPED — the month labels and the `role="status"`
      announcement come from the existing `date-picker.{january…december}` keys
      instead of `Intl` (`formatMonthYear`); `ext-intl` is not a declared
      dependency of this package.
    * `disabledMatchers`, `isMonthDisabled` and `isYearDisabled` are callables
      and matcher objects. They are replaced by explicit results
      (CONVENTIONS.md §5): `disabledMonths` / `disabledYears` for the options,
      `prevDisabled` / `nextDisabled` for the chevrons. <tedi:calendar>
      computes all four from its day lists (View\CalendarAvailability). In
      the years view the chevrons ALSO follow `minYear` / `maxYear`, as
      upstream's do, because that needs nothing but the props.
    * The chevrons carry `data-calendar-nav="prev|next"` and the grid-mode
      labels `data-calendar-view="months|years"`. Inside a `tedi:calendar`
      they dispatch `tedi-calendar-prev` / `-next` / `-view-change` with the
      state upstream's `prevClick` / `nextClick` / `viewChange` lead to
      (resources/js/src/picker-events.js); the owner re-renders with it.
--}}
@props([
    /** Month the header describes. Any strtotime()-able value; null → the current month. */
    'currentMonth' => null,
    /** days|months|years */
    'view' => 'days',
    /** Render the previous/next chevron buttons. */
    'showNavigation' => true,
    /** dropdown|grid|static — how the month/year labels are exposed. */
    'monthYearSelectType' => 'dropdown',
    /** First year the year dropdown offers. null → the current year - 100. */
    'minYear' => null,
    /** Last year the year dropdown offers. null → the current year + 100. */
    'maxYear' => null,
    /** Months of the shown year to disable in the month dropdown, as 0-based indices (0 = January). */
    'disabledMonths' => [],
    /** Years to disable in the year dropdown. */
    'disabledYears' => [],
    /** First year of the year page. null → year(currentMonth) - 5. */
    'yearPageStart' => null,
    /** How many years a year page holds. */
    'yearPageSize' => 12,
    /** How many months the calendar renders side by side. */
    'numberOfMonths' => 1,
    /** Port-only: this header's position in a multi-month calendar, for the change events' `currentMonth`. */
    'monthOffset' => 0,
    /** Disables the header controls. */
    'inputDisabled' => false,
    /** Disables the previous button (Angular computes this from the matchers). */
    'prevDisabled' => false,
    /** Disables the next button (Angular computes this from the matchers). */
    'nextDisabled' => false,
])

@php
    $monthTs = time();
    if ($currentMonth instanceof \DateTimeInterface) {
        $monthTs = $currentMonth->getTimestamp();
    } elseif (is_int($currentMonth)) {
        $monthTs = $currentMonth;
    } elseif (is_string($currentMonth) && $currentMonth !== '') {
        $monthTs = strtotime($currentMonth) ?: time();
    }

    $currentYear = (int) date('Y', $monthTs);
    $monthNumber = (int) date('n', $monthTs);
    $monthOffset = (int) $monthOffset;

    $monthKeys = [
        1 => 'january', 2 => 'february', 3 => 'march', 4 => 'april',
        5 => 'may', 6 => 'june', 7 => 'july', 8 => 'august',
        9 => 'september', 10 => 'october', 11 => 'november', 12 => 'december',
    ];

    $monthNames = array_map(fn ($key) => __('tedi::tedi.date-picker.'.$key), $monthKeys);
    $currentMonthLabel = $monthNames[$monthNumber];

    $resolvedYearPageStart = $yearPageStart !== null && $yearPageStart !== ''
        ? (int) $yearPageStart
        : $currentYear - 5;
    $yearPageSize = max(1, (int) $yearPageSize);
    $yearRangeEnd = $resolvedYearPageStart + $yearPageSize - 1;
    $yearRangeLabel = $resolvedYearPageStart.'-'.$yearRangeEnd;

    $thisYear = (int) date('Y');
    $minYear = $minYear !== null && $minYear !== '' ? (int) $minYear : $thisYear - 100;
    $maxYear = $maxYear !== null && $maxYear !== '' ? (int) $maxYear : $thisYear + 100;

    $disabledMonths = array_map('intval', is_array($disabledMonths) ? $disabledMonths : []);
    $disabledYears = array_map('intval', is_array($disabledYears) ? $disabledYears : []);

    $isDropdown = $monthYearSelectType === 'dropdown';

    // monthOptions() / yearOptions(), each with the payload of the event the
    // option dispatches (handleMonthSelect() → handleHeaderMonthChange(),
    // handleYearSelect() → handleHeaderYearChange()).
    $monthOptions = [];
    $yearOptions = [];
    if ($isDropdown) {
        foreach ($monthNames as $number => $label) {
            $monthOptions[] = [
                'value' => (string) ($number - 1),
                'label' => $label,
                'disabled' => in_array($number - 1, $disabledMonths, true),
                'detail' => [
                    'date' => sprintf('%04d-%02d-01', $currentYear, $number),
                    'currentMonth' => date('Y-m-d', mktime(0, 0, 0, $number - $monthOffset, 1, $currentYear)),
                    'month' => $number,
                ],
            ];
        }

        for ($year = $minYear; $year <= $maxYear; $year++) {
            $yearOptions[] = [
                'value' => (string) $year,
                'disabled' => in_array($year, $disabledYears, true),
                'detail' => [
                    'date' => sprintf('%04d-01-01', $year),
                    'currentMonth' => date('Y-m-d', mktime(0, 0, 0, $monthNumber - $monthOffset, 1, $year)),
                    'year' => $year,
                ],
            ];
        }
    }

    // prevDisabled() / nextDisabled(): inputDisabled always disables them; the
    // years view pages against minYear / maxYear; everything else is the
    // explicit props.
    $prevIsDisabled = (bool) $inputDisabled || (bool) $prevDisabled
        || ($view === 'years' && $resolvedYearPageStart - $yearPageSize < $minYear);
    $nextIsDisabled = (bool) $inputDisabled || (bool) $nextDisabled
        || ($view === 'years' && $yearRangeEnd + 1 > $maxYear);

    // captionAnnouncement()
    $captionAnnouncement = match ($view) {
        'years' => $yearRangeLabel,
        'months' => (string) $currentYear,
        default => $currentMonthLabel.' '.$currentYear,
    };

    $prevAriaLabel = $view === 'years'
        ? __('tedi::tedi.date-picker.previous-years')
        : __('tedi::tedi.date-picker.go-prev-month');
    $nextAriaLabel = $view === 'years'
        ? __('tedi::tedi.date-picker.next-years')
        : __('tedi::tedi.date-picker.go-next-month');
@endphp

<div {{ $attributes->class([
    'tedi-calendar-header',
    'tedi-calendar-header--disabled' => (bool) $inputDisabled,
])->merge([
    'role' => 'group',
    'aria-label' => __('tedi::tedi.date-picker.calendar-nav'),
]) }}>
    @if ($showNavigation)
        <tedi:button
            class="tedi-calendar-header__nav-button"
            variant="neutral"
            size="small"
            :icon-only="true"
            :aria-label="$prevAriaLabel"
            :disabled="$prevIsDisabled"
            data-calendar-nav="prev"
        >
            <tedi:icon name="arrow_back" :size="18" />
        </tedi:button>
    @endif

    <div class="tedi-calendar-header__title">
        @if ($view === 'days')
            @if ($isDropdown)
                <tedi:dropdown
                    :value="(string) ($monthNumber - 1)"
                    :container-id="\Tedi\Livewire\Tedi::id('tedi-calendar-header-month')"
                >
                    <tedi:dropdown-trigger aria-haspopup="listbox">
                        <button
                            type="button"
                            class="tedi-calendar-header__select"
                            aria-haspopup="listbox"
                            aria-label="{{ __('tedi::tedi.date-picker.select-month') }}"
                            @disabled($inputDisabled)
                        >
                            {{ $currentMonthLabel }}
                            <tedi:icon
                                name="arrow_drop_down"
                                class="tedi-calendar-header__select-arrow"
                                color="inherit"
                                size="inherit"
                            />
                        </button>
                    </tedi:dropdown-trigger>
                    <tedi:dropdown-content dropdown-role="listbox" class="tedi-calendar-header__dropdown">
                        @foreach ($monthOptions as $option)
                            <tedi:dropdown-item
                                :value="$option['value']"
                                :disabled="$option['disabled']"
                                :selected="$option['value'] === (string) ($monthNumber - 1)"
                                @click="$dispatch(`tedi-calendar-month-change`, {{ \Illuminate\Support\Js::from($option['detail']) }})"
                            >{{ $option['label'] }}</tedi:dropdown-item>
                        @endforeach
                    </tedi:dropdown-content>
                </tedi:dropdown>
            @elseif ($monthYearSelectType === 'grid')
                <button
                    type="button"
                    class="tedi-calendar-header__label-button"
                    aria-label="{{ __('tedi::tedi.date-picker.select-month') }}"
                    data-calendar-view="months"
                    @disabled($inputDisabled)
                >{{ $currentMonthLabel }}</button>
            @else
                <span class="tedi-calendar-header__static-label">{{ $currentMonthLabel }}</span>
            @endif
        @endif

        @if ($view === 'days' || $view === 'months')
            @if ($isDropdown)
                <tedi:dropdown
                    :position="$view === 'days' ? 'bottom-end' : 'bottom-start'"
                    :value="(string) $currentYear"
                    :container-id="\Tedi\Livewire\Tedi::id('tedi-calendar-header-year')"
                >
                    <tedi:dropdown-trigger aria-haspopup="listbox">
                        <button
                            type="button"
                            class="tedi-calendar-header__select"
                            aria-haspopup="listbox"
                            aria-label="{{ __('tedi::tedi.date-picker.select-year') }}"
                            @disabled($inputDisabled)
                        >
                            {{ $currentYear }}
                            <tedi:icon
                                name="arrow_drop_down"
                                class="tedi-calendar-header__select-arrow"
                                color="inherit"
                                size="inherit"
                            />
                        </button>
                    </tedi:dropdown-trigger>
                    <tedi:dropdown-content dropdown-role="listbox" class="tedi-calendar-header__dropdown">
                        @foreach ($yearOptions as $option)
                            <tedi:dropdown-item
                                :value="$option['value']"
                                :disabled="$option['disabled']"
                                :selected="$option['value'] === (string) $currentYear"
                                @click="$dispatch(`tedi-calendar-year-change`, {{ \Illuminate\Support\Js::from($option['detail']) }})"
                            >{{ $option['value'] }}</tedi:dropdown-item>
                        @endforeach
                    </tedi:dropdown-content>
                </tedi:dropdown>
            @elseif ($monthYearSelectType === 'grid')
                <button
                    type="button"
                    class="tedi-calendar-header__label-button"
                    aria-label="{{ __('tedi::tedi.date-picker.select-year') }}"
                    data-calendar-view="years"
                    @disabled($inputDisabled)
                >{{ $currentYear }}</button>
            @else
                <span class="tedi-calendar-header__static-label">{{ $currentYear }}</span>
            @endif
        @elseif ($view === 'years')
            <span class="tedi-calendar-header__static-label">{{ $yearRangeLabel }}</span>
        @endif
    </div>

    @if ($showNavigation)
        <tedi:button
            class="tedi-calendar-header__nav-button"
            variant="neutral"
            size="small"
            :icon-only="true"
            :aria-label="$nextAriaLabel"
            :disabled="$nextIsDisabled"
            data-calendar-nav="next"
        >
            <tedi:icon name="arrow_forward" :size="18" />
        </tedi:button>
    @endif

    <span class="sr-only" role="status" aria-live="polite" aria-atomic="true">{{ $captionAnnouncement }}</span>
</div>
