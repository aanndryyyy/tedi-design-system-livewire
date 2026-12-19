{{--
    TEDI Date Time Field Range Switch — internal to `tedi:date-time-field`.
    Port of angular/src/tedi/components/form/date-time-field/date-time-field-range-switch/date-time-field-range-switch.component.{ts,html}
    (Angular 11.0.0, #522).

    The range-mode summary of both ends plus the start / end tabs for the time
    picker panel below it (`range-time-layout="button-group"`). The parent
    renders that panel as `role="tabpanel"` with `id` set to `panel-id`.

    The tabs are a `tedi:button-group behavior="tabs"`. Angular's two-way
    `[(active)]` is the parent's explicit `active-range-end` prop: a tab click
    (or an arrow key, which clicks the next tab) dispatches
    `tedi-date-time-field-range-end` with `detail.end` from
    resources/js/src/picker-events.js, and the owner re-renders. The group's own
    Alpine state flips the tab at once in the meantime.
--}}
@props([
    /** Formatted start date, empty when unset. */
    'fromDate' => '',
    /** Start time, null while it is still to be picked. */
    'fromTime' => null,
    /** Formatted end date, empty when unset. */
    'toDate' => '',
    /** End time, null while it is still to be picked. */
    'toTime' => null,
    /** Id of the tab panel the tabs control. Auto-generated when omitted. */
    'panelId' => null,
    /** from|to — the selected tab. */
    'active' => 'from',
])

@php
    $panelId = $panelId ?? \Tedi\Livewire\Tedi::id('tedi-date-time-field-range-time');
    // EMPTY_TIME
    $emptyTime = '--:--';
    $ends = ['from', 'to'];
    $active = $active === 'to' ? 'to' : 'from';

    // spokenSummary(): `date time` for one end, empty until its date is picked.
    $spokenSummary = function (string $end, string $notPicked) use ($fromDate, $fromTime, $toDate, $toTime): string {
        $date = $end === 'from' ? $fromDate : $toDate;
        if (blank($date)) {
            return '';
        }
        $time = $end === 'from' ? $fromTime : $toTime;

        return $date.' '.($time ?? $notPicked);
    };
    $summaryId = fn (string $end): string => $panelId.'-'.$end.'-summary';
    $tabId = fn (string $end): string => $panelId.'-'.$end.'-tab';
    $label = fn (string $end): string => __($end === 'from' ? 'tedi::tedi.date-time-field.time-heading-from' : 'tedi::tedi.date-time-field.time-heading-to');
@endphp

<tedi-date-time-field-range-switch {{ $attributes->class(['tedi-date-time-field-range-switch']) }}>
    @if (filled($fromDate) || filled($toDate))
        {{-- Each tab is described by its end's date and time instead; hidden here so it isn't read twice. --}}
        <div class="tedi-date-time-field-range-switch__summary" aria-hidden="true">
            @foreach ($ends as $end)
                <span @class([
                    'tedi-date-time-field-range-switch__end',
                    'tedi-date-time-field-range-switch__end--active' => $active === $end,
                ])>{{ $spokenSummary($end, $emptyTime) }}</span>
            @endforeach
        </div>
    @endif
    @foreach ($ends as $end)
        <span class="sr-only" id="{{ $summaryId($end) }}">{{ $spokenSummary($end, __('tedi::tedi.date-time-field.time-not-picked')) }}</span>
    @endforeach
    {{-- `size` is written out: the items' `@aware` would otherwise find an
         outer component's `size` (the modal is `small`). --}}
    <tedi:button-group
        class="tedi-date-time-field-range-switch__group"
        variant="secondary-button-group"
        behavior="tabs"
        size="default"
        :stretch="true"
        :aria-label="__('tedi::tedi.date-time-field.range-time-switch')"
        :value="$active"
    >
        @foreach ($ends as $end)
            <tedi:button-group-button
                :id="$tabId($end)"
                :value="$end"
                :label="$label($end)"
                :controls="$panelId"
                :selected="$active === $end"
                :aria-describedby="$spokenSummary($end, $emptyTime) !== '' ? $summaryId($end) : null"
                :data-date-time-field-range-end="$end"
            />
        @endforeach
    </tedi:button-group>
</tedi-date-time-field-range-switch>
