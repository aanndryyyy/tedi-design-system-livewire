{{--
    Part of `tedi:date-time-field` (rendered with @include, sharing its
    variables, plus `kind`, `end`, `label` and `inModal`): Angular's
    `rangePickerTpl`. `data-time-kind` names the end for the owner, on
    `tedi-time-picker-select`. The native time-input branch is not ported.
--}}
@if ($end['slots'] !== null)
    <tedi:time-picker
        :role="$label !== null ? 'group' : null"
        :aria-label="$label"
        :data-time-kind="$kind"
        :value="$end['time']"
        variant="slots"
        :time-slots="$end['slots']"
        :show-slot-indicator="$gridVariant === 'radio'"
        :columns="$slotColumnsResolved"
        :minute-step="$minuteStep"
        :min-time="$end['minTime']"
    />
@else
    <tedi:time-picker
        :role="$label !== null ? 'group' : null"
        :aria-label="$label"
        :data-time-kind="$kind"
        :value="$end['time']"
        variant="scroll"
        :border="true"
        :minute-step="$minuteStep"
        :min-time="$end['minTime']"
    />
@endif
