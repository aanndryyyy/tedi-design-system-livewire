@storybook([
    'name' => 'States',
    'order' => 6,
    'status' => 'subset',
    'args' => ['pseudoStates' => true],
    'argTypes' => ['pseudoStates' => ['table' => ['disable' => true]]],
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.65.80?node-id=9938-87564&m=dev',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-time-field-state.blade.php. --}}
{{-- Hover, Active and Focus are forced by storybook-addon-pseudo-states on the
     `#Hover` / `#Active` / `#Focus` inputs (CONTRACT.md §5), as in Angular. --}}
@php
    $states = [
        ['tag' => 'Default', 'id' => 'Default'],
        ['tag' => 'Hover', 'id' => 'Hover'],
        ['tag' => 'Focus', 'id' => 'Focus'],
        ['tag' => 'Active', 'id' => 'Active'],
        ['tag' => 'Disabled', 'id' => 'dtf-state-disabled', 'disabled' => true],
        ['tag' => 'Success', 'id' => 'dtf-state-valid', 'feedback' => 'valid'],
        ['tag' => 'Error', 'id' => 'dtf-state-error', 'feedback' => 'error'],
    ];
@endphp

<tedi:row class="example-list" :cols="1">
    @foreach ($states as $state)
        <tedi:row :cols="6" :gap="3" align-items="center" :class="\Illuminate\Support\Arr::toCssClasses(['padding-14-16', 'border-bottom' => ! $loop->last])">
            <tedi:col :width="1"><tedi:tag type="secondary">{{ $state['tag'] }}</tedi:tag></tedi:col>
            <tedi:col :width="5">
                <livewire:date-time-field-state
                    :key="'state-'.$state['id']"
                    :form-field="array_filter(['valid' => ($state['feedback'] ?? null) === 'valid', 'invalid' => ($state['feedback'] ?? null) === 'error'])"
                    label="Kuupäev"
                    :feedback="isset($state['feedback']) ? ['text' => 'Tagasiside tekst', 'type' => $state['feedback']] : null"
                    :field="['inputId' => $state['id'], 'inputDisabled' => $state['disabled'] ?? false, 'placeholder' => 'pp.kk.aaaa tt:mm']"
                />
            </tedi:col>
        </tedi:row>
    @endforeach
</tedi:row>
