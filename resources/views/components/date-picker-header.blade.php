{{--
    TEDI Date picker header — DOCUMENTED SUBSET.
    Port of angular/src/tedi/components/form/date-picker/date-picker-header/{date-picker-header.component.ts,date-picker-header.component.html}

    Root element is the Angular template's own root, a <div class="tedi-date-picker__header">.
    `tedi-date-picker-header` has no element selector anywhere in the vendored SCSS,
    so no custom element is rendered (CONVENTIONS.md §4). Single-root component, so
    {{ $attributes }} sits on that root.

    `monthMode` / `yearMode` = `dropdown` compose <tedi:dropdown> / -trigger /
    -content / -item exactly as Angular does: a `listbox` of the twelve months
    and one of `years`, the shown one `aria-selected`, the ones in
    `disabledMonths` / `disabledYears` `aria-disabled`. Opening, keyboard
    (Arrow/Home/End, Enter/Space, Escape, Tab), focus return and placement are
    `tediDropdown`'s. The trigger <button> sits inside a
    <tedi-dropdown-trigger> wrapper (see dropdown-trigger.blade.php), and each
    dropdown gets a generated `container-id` so the trigger / list ARIA
    pairing upstream generates is emitted.

    Divergences from Angular:

    * `output()` events are not re-emitted (CONVENTIONS.md §7 item 2). Picking
      a month or year dispatches a bubbling DOM event instead, carrying what
      Angular's output carries (the option value, a string):
        tedi-date-picker-month-select  detail { value: '0'…'11', navigate }
        tedi-date-picker-year-select   detail { value: '2030', navigate }
      `navigate` is the state upstream moves to ({ month, view,
      yearPageIndex }, from `month-targets` / `year-targets`), or null when it
      ignores the pick. The picker does not move by itself — the owner
      re-renders it. The prev/next, grid-mode and year-page buttons carry
      `data-navigate` (from `navigation`); inside `tedi:date-picker` a click
      dispatches it as `tedi-date-picker-navigate` (picker-events.js).
    * `years` defaults to Angular date-picker's own fallback range (current
      year - 100 … + 20) instead of being required. `pagedYears` is dropped:
      the header never renders it (the year grid does).
    * The class `tedi-date-picker__dropdown-arrow` on the trigger's arrow icon is
      DROPPED: TEDI ships no rule for it (a boundary-anchored grep of dist/tedi.css
      returns 0), and CONVENTIONS.md §4 rules that the stylesheet guardrail wins.
      Restore it if a future TEDI release adds the rule.
    * `type="button"` is added to the trigger buttons. Angular omits it, which
      makes a bare <button> submit when the picker sits inside a form — a deliberate
      one-word divergence.
    * Month names come from the existing `date-picker.*` translation keys rather than
      `Intl`, matching Angular here (this family already reads static keys).
--}}
@props([
    /** Id of the grid this header controls, for `aria-controls`. Auto-generated when omitted. */
    'uniqueId' => null,
    /** month-grid|year-grid|calendar-grid */
    'currentView' => 'calendar-grid',
    /** Currently displayed month (any strtotime-parsable string or timestamp). Defaults to today. */
    'month' => null,
    /** Month selector mode: none|label|grid|dropdown. */
    'monthMode' => 'dropdown',
    /** Year selector mode: none|label|grid|dropdown. */
    'yearMode' => 'dropdown',
    /** Whether to show the previous/next month buttons. */
    'showNavigation' => true,
    /** Whether previous-month navigation is enabled. */
    'canGoPrev' => true,
    /** Whether next-month navigation is enabled. */
    'canGoNext' => true,
    /** Year shown in the year control. Falls back to the year of `month`. */
    'selectedYear' => null,
    /** Years the year dropdown offers. null → the current year - 100 … + 20. */
    'years' => null,
    /** Whether a previous year page exists (year-grid view). */
    'hasPrevYearPage' => true,
    /** Whether a next year page exists (year-grid view). */
    'hasNextYearPage' => true,
    /** Months to disable in the month dropdown, as 0-based indices (0 = January). */
    'disabledMonths' => [],
    /** Years to disable in the year dropdown. */
    'disabledYears' => [],
    /**
     * Port-only: what each control leads to, as `tedi-date-picker-navigate`
     * details ({ month, view, yearPageIndex }) keyed prev, next, monthGrid,
     * yearGrid, prevYearPage, nextYearPage. tedi:date-picker computes them.
     */
    'navigation' => [],
    /** Port-only: month index (0-11) → its navigate detail, or null when upstream ignores it. */
    'monthTargets' => [],
    /** Port-only: year → its navigate detail, or null when upstream ignores it. */
    'yearTargets' => [],
])

@php
    $uniqueId = $uniqueId ?? \Tedi\Livewire\Tedi::id('tedi-date-picker-id-');

    $monthTs = $month ? (is_numeric($month) ? (int) $month : strtotime($month)) : time();
    $monthTs = $monthTs ?: time();

    $selectedYear = $selectedYear !== null ? (int) $selectedYear : (int) date('Y', $monthTs);

    // monthNames — the same static date-picker.* keys Angular's header reads.
    $monthKeys = [
        'january', 'february', 'march', 'april', 'may', 'june',
        'july', 'august', 'september', 'october', 'november', 'december',
    ];
    $monthNames = array_map(fn ($key) => __('tedi::tedi.date-picker.'.$key), $monthKeys);
    $monthIndex = (int) date('n', $monthTs) - 1;
    $monthName = $monthNames[$monthIndex];

    $years = is_array($years)
        ? array_map('intval', $years)
        : range((int) date('Y') - 100, (int) date('Y') + 20);
    $disabledMonths = array_map('intval', is_array($disabledMonths) ? $disabledMonths : []);
    $disabledYears = array_map('intval', is_array($disabledYears) ? $disabledYears : []);

    // `data-navigate` on a control: picker-events.js dispatches it as
    // `tedi-date-picker-navigate`. Absent: the control stays inert.
    $navigate = fn (string $key) => isset($navigation[$key]) ? json_encode($navigation[$key]) : null;
@endphp

<div {{ $attributes->class(['tedi-date-picker__header']) }}>
    @if ($currentView === 'calendar-grid')
        @if ($showNavigation)
            <tedi:button
                variant="neutral"
                size="small"
                class="tedi-date-picker__nav"
                icon-start="arrow_back"
                :icon-only="true"
                :aria-label="__('tedi::tedi.date-picker.go-prev-month')"
                :aria-controls="$uniqueId"
                :disabled="! $canGoPrev"
                :data-navigate="$navigate('prev')"
            />
        @endif

        <div class="tedi-date-picker__controls">
            @if ($monthMode === 'dropdown')
                <tedi:dropdown
                    :value="(string) $monthIndex"
                    :container-id="\Tedi\Livewire\Tedi::id('tedi-date-picker-month')"
                >
                    <tedi:dropdown-trigger aria-haspopup="listbox">
                        <button
                            type="button"
                            class="tedi-date-picker__dropdown-trigger"
                            aria-haspopup="listbox"
                            aria-label="{{ __('tedi::tedi.date-picker.select-month') }}"
                        >
                            {{ $monthName }}
                            <tedi:icon name="arrow_drop_down" size="inherit" color="inherit" />
                        </button>
                    </tedi:dropdown-trigger>
                    <tedi:dropdown-content
                        dropdown-role="listbox"
                        class="tedi-date-picker__dropdown-content tedi-date-picker__dropdown-content--month"
                    >
                        @foreach ($monthNames as $index => $name)
                            <tedi:dropdown-item
                                :value="(string) $index"
                                :disabled="in_array($index, $disabledMonths, true)"
                                :selected="$index === $monthIndex"
                                @click="$dispatch(`tedi-date-picker-month-select`, { value: '{{ $index }}', navigate: {{ \Illuminate\Support\Js::from($monthTargets[$index] ?? null) }} })"
                            >{{ $name }}</tedi:dropdown-item>
                        @endforeach
                    </tedi:dropdown-content>
                </tedi:dropdown>
            @elseif ($monthMode === 'grid')
                <button
                    type="button"
                    class="tedi-date-picker__dropdown-trigger"
                    aria-label="{{ __('tedi::tedi.date-picker.select-month') }}"
                    @if ($navigate('monthGrid')) data-navigate="{{ $navigate('monthGrid') }}" @endif
                >
                    {{ $monthName }}
                    <tedi:icon name="arrow_drop_down" size="inherit" color="inherit" />
                </button>
            @elseif ($monthMode === 'label')
                <div class="tedi-date-picker__label">{{ $monthName }}</div>
            @endif

            @if ($yearMode === 'dropdown')
                <tedi:dropdown
                    position="bottom-end"
                    :value="(string) $selectedYear"
                    :container-id="\Tedi\Livewire\Tedi::id('tedi-date-picker-year')"
                >
                    <tedi:dropdown-trigger aria-haspopup="listbox">
                        <button
                            type="button"
                            class="tedi-date-picker__dropdown-trigger"
                            aria-haspopup="listbox"
                            aria-label="{{ __('tedi::tedi.date-picker.select-year') }}"
                        >
                            {{ $selectedYear }}
                            <tedi:icon name="arrow_drop_down" size="inherit" color="inherit" />
                        </button>
                    </tedi:dropdown-trigger>
                    <tedi:dropdown-content
                        dropdown-role="listbox"
                        class="tedi-date-picker__dropdown-content tedi-date-picker__dropdown-content--year"
                    >
                        @foreach ($years as $year)
                            <tedi:dropdown-item
                                :value="(string) $year"
                                :disabled="in_array($year, $disabledYears, true)"
                                :selected="$year === $selectedYear"
                                @click="$dispatch(`tedi-date-picker-year-select`, { value: '{{ $year }}', navigate: {{ \Illuminate\Support\Js::from($yearTargets[$year] ?? null) }} })"
                            >{{ $year }}</tedi:dropdown-item>
                        @endforeach
                    </tedi:dropdown-content>
                </tedi:dropdown>
            @elseif ($yearMode === 'grid')
                <button
                    type="button"
                    class="tedi-date-picker__dropdown-trigger"
                    aria-label="{{ __('tedi::tedi.date-picker.select-year') }}"
                    @if ($navigate('yearGrid')) data-navigate="{{ $navigate('yearGrid') }}" @endif
                >
                    {{ $selectedYear }}
                    <tedi:icon name="arrow_drop_down" size="inherit" color="inherit" />
                </button>
            @elseif ($yearMode === 'label')
                <div class="tedi-date-picker__label">{{ $selectedYear }}</div>
            @endif
        </div>

        @if ($showNavigation)
            <tedi:button
                variant="neutral"
                size="small"
                class="tedi-date-picker__nav"
                icon-start="arrow_forward"
                :icon-only="true"
                :aria-label="__('tedi::tedi.date-picker.go-next-month')"
                :aria-controls="$uniqueId"
                :disabled="! $canGoNext"
                :data-navigate="$navigate('next')"
            />
        @endif
    @elseif ($currentView === 'month-grid')
        <div class="tedi-date-picker__controls">{{ $monthName }}</div>
    @elseif ($currentView === 'year-grid')
        <tedi:button
            variant="neutral"
            size="small"
            class="tedi-date-picker__nav"
            icon-start="arrow_back"
            :icon-only="true"
            :aria-label="__('tedi::tedi.date-picker.previous-years')"
            :disabled="! $hasPrevYearPage"
            :data-navigate="$navigate('prevYearPage')"
        />
        <div class="tedi-date-picker__controls">{{ $selectedYear }}</div>
        <tedi:button
            variant="neutral"
            size="small"
            class="tedi-date-picker__nav"
            icon-start="arrow_forward"
            :icon-only="true"
            :aria-label="__('tedi::tedi.date-picker.next-years')"
            :disabled="! $hasNextYearPage"
            :data-navigate="$navigate('nextYearPage')"
        />
    @endif
</div>
