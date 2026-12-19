{{--
    Variant matrix for `tedi:date-time-field`, ported from
    @tedi-design-system/angular form/date-time-field (Angular 11.0.0, #522).

    Harvested by IntegrityTest::test_rendered_matrix_classes_exist_in_stylesheet:
    every layout of the popover and the modal, the range switch and its empty
    state, sizes and surface states.
--}}
@php
    $slots = ['09:30', '10:00', '11:30'];
@endphp

{{-- Closed: sizes and states --}}
<tedi:date-time-field value="2026-03-04 10:30" />
<tedi:date-time-field size="small" :invalid="true" />
<tedi:date-time-field size="large" :input-disabled="true" />
<tedi:form-field :valid="true"><tedi:date-time-field /></tedi:form-field>

{{-- Popover: single side-by-side (wheel, slots), multi-step date and time --}}
<tedi:date-time-field :open="true" value="2026-03-04 10:30" />
<tedi:date-time-field :open="true" :available-times="$slots" />
<tedi:date-time-field :open="true" layout="multi-step" draft="2026-03-04" :available-times="$slots" />
<tedi:date-time-field :open="true" layout="multi-step" step="time" draft="2026-03-04" :available-times="$slots" />

{{-- Popover: range stacked (one and two months), button-group (empty and picked), multi-step time --}}
<tedi:date-time-field :open="true" mode="range" :value="['from' => '2026-03-04 10:00', 'to' => '2026-03-04 12:00']" />
<tedi:date-time-field :open="true" mode="range" :number-of-months="2" :available-times="$slots" />
<tedi:date-time-field :open="true" mode="range" range-time-layout="button-group" :available-times="$slots" />
<tedi:date-time-field :open="true" mode="range" range-time-layout="button-group" :number-of-months="2" active-range-end="to" :draft="['from' => '2026-03-04 09:30', 'to' => '2026-03-06']" :available-times="$slots" />
<tedi:date-time-field :open="true" mode="range" layout="multi-step" step="time" :number-of-months="2" step-width="640px" :draft="['from' => '2026-03-04 10:00', 'to' => '2026-03-06 12:00']" />

{{-- Modal: single, range, multi-step range (date and time), range switch --}}
<tedi:date-time-field :open="true" :modal="true" value="2026-03-04 10:30" />
<tedi:date-time-field :open="true" :modal="true" mode="range" />
<tedi:date-time-field :open="true" :modal="true" layout="multi-step" mode="range" :number-of-months="2" />
<tedi:date-time-field :open="true" :modal="true" layout="multi-step" step="time" mode="range" :draft="['from' => '2026-03-04 10:00', 'to' => '2026-03-06']" />
<tedi:date-time-field :open="true" :modal="true" mode="range" range-time-layout="button-group" :draft="['from' => '2026-03-04 09:30', 'to' => '2026-03-06']" :available-times="$slots" />
<tedi:date-time-field :open="true" :modal="true" layout="multi-step" step="time" draft="2026-03-04 10:00" :available-times="$slots" />
