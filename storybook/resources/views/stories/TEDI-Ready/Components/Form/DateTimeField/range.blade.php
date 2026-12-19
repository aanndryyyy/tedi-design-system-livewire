@storybook([
    'name' => 'Range',
    'order' => 5,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.65.80?node-id=9938-87564&m=dev',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-time-field-state.blade.php. --}}
@php
    $predefined = ['09:30', '10:00', '11:30', '15:30', '18:30', '20:30'];
    $ranges = [
        ['tags' => ['Range stacked', 'Wheel'], 'numberOfMonths' => 1],
        ['tags' => ['Range stacked', 'Wheel', 'Multiple months'], 'numberOfMonths' => 2],
        ['tags' => ['Range stacked', 'Predefined'], 'numberOfMonths' => 1, 'availableTimes' => $predefined],
        ['tags' => ['Range stacked', 'Predefined', 'Multiple months'], 'numberOfMonths' => 2, 'availableTimes' => $predefined],
        ['tags' => ['Range split', 'Predefined'], 'numberOfMonths' => 1, 'availableTimes' => $predefined, 'rangeTimeLayout' => 'button-group'],
        ['tags' => ['Range split', 'Predefined', 'Multiple months'], 'numberOfMonths' => 2, 'availableTimes' => $predefined, 'rangeTimeLayout' => 'button-group'],
    ];
@endphp

<tedi:row class="example-list" :cols="1">
    @foreach ($ranges as $i => $row)
        <tedi:row :cols="6" :gap="3" align-items="center" :class="\Illuminate\Support\Arr::toCssClasses(['padding-14-16', 'border-bottom' => ! $loop->last])">
            <tedi:col :width="1">
                <div class="flex flex-column align-items-start gap-2">
                    @foreach ($row['tags'] as $tag)
                        <tedi:tag type="secondary">{{ $tag }}</tedi:tag>
                    @endforeach
                </div>
            </tedi:col>
            <tedi:col :width="5">
                <livewire:date-time-field-state :key="'range-'.$i" label="Kuupäevavahemik" :field="array_filter([
                    'inputId' => 'dtf-range-'.$i,
                    'mode' => 'range',
                    'numberOfMonths' => $row['numberOfMonths'],
                    'availableTimes' => $row['availableTimes'] ?? null,
                    'rangeTimeLayout' => $row['rangeTimeLayout'] ?? 'stacked',
                    'placeholder' => 'pp.kk.aaaa tt:mm – pp.kk.aaaa tt:mm',
                ], fn ($v) => $v !== null)" />
            </tedi:col>
        </tedi:row>
    @endforeach
</tedi:row>
