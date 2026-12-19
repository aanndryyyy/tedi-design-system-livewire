{{--
    Part of `tedi:date-time-field` (rendered with @include, sharing its
    variables, plus `panelId` and `inModal`): the range switch and the
    `role="tabpanel"` it controls, holding the active end's slots, or an empty
    state until both dates are picked.
--}}
<tedi:date-time-field-range-switch
    :from-date="$short($range['from']['date'] ?? null)"
    :from-time="$fromTime"
    :to-date="$short($range['to']['date'] ?? null)"
    :to-time="$toTime"
    :panel-id="$panelId"
    :active="$activeRangeEnd"
/>
<div class="tedi-date-time-field-range-panel" role="tabpanel" id="{{ $panelId }}" aria-labelledby="{{ $panelId }}-{{ $activeRangeEnd }}-tab">
    @if ($rangeDatesPicked)
        @include('tedi::partials.date-time-field._range-picker', ['kind' => $activeRangeEnd, 'end' => $rangeEnds[$activeRangeEnd], 'label' => null, 'inModal' => $inModal])
    @else
        <tedi:empty-state type="inside" icon="calendar_today" icon-color="tertiary">{{ __('tedi::tedi.date-time-field.pick-dates-first') }}</tedi:empty-state>
    @endif
</div>
