{{--
    Part of `tedi:date-time-field` (rendered with @include, sharing its
    variables): Angular's `singleTimePickerTpl`. The native time-input branch
    (`useNativeTimeInput()`) is not ported; see the component's header.
--}}
@if ($singleSlots !== null)
    <tedi:time-picker
        role="group"
        :aria-label="$timeHeadingText"
        :value="$singleTime"
        variant="slots"
        :time-slots="$singleSlots"
        :show-slot-indicator="$gridVariant === 'radio'"
        :columns="$slotColumnsResolved"
        :minute-step="$minuteStep"
    />
@else
    <tedi:time-picker :value="$singleTime" variant="scroll" :minute-step="$minuteStep" />
@endif
