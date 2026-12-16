@storybook([
    'name' => 'States',
    'order' => 3,
    'status' => 'subset',
    'args' => ['pseudoStates' => true],
    'argTypes' => ['pseudoStates' => ['table' => ['disable' => true]]],
])

{{--
    The Hover, Active and Focus rows are forced by storybook-addon-pseudo-states
    (CONTRACT.md §5): the `pseudoStates` arg is what .storybook/preview.js turns
    into the addon's `parameters.pseudo`, and Angular's map is the default
    `#Hover` / `#Active` / `#Focus` one. `inputId` is what puts those ids on the
    <input>, exactly as in the Angular story. Disabled is ordinary markup, not a
    pseudo-class.
--}}
@php
    $states = ['Default', 'Hover', 'Focus', 'Active', 'Disabled'];
@endphp

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/time-field-state.blade.php. --}}
<tedi:row :cols="1" :gap-y="3">
    @foreach ($states as $state)
        <tedi:row :cols="6" align-items="center">
            <tedi:col :width="1">
                <tedi:text as="p" modifiers="bold">{{ $state }}</tedi:text>
            </tedi:col>
            <tedi:col :width="5">
                <livewire:time-field-state
                    :key="'state-'.$state"
                    :form-field="['disabled' => $state === 'Disabled']"
                    label="Aeg"
                    :field="['inputId' => $state, 'value' => $state === 'Disabled' ? '12:00' : null, 'disabled' => $state === 'Disabled']"
                />
            </tedi:col>
        </tedi:row>
    @endforeach
    <tedi:row :cols="6" align-items="center">
        <tedi:col :width="1">
            <tedi:text as="p" modifiers="bold">Success</tedi:text>
        </tedi:col>
        <tedi:col :width="5">
            <livewire:time-field-state :form-field="['valid' => true]" label="Aeg" :feedback="['text' => 'Tagasiside tekst', 'type' => 'valid']" :field="['inputId' => 'state-success', 'value' => '12:00']" />
        </tedi:col>
    </tedi:row>
    <tedi:row :cols="6" align-items="center">
        <tedi:col :width="1">
            <tedi:text as="p" modifiers="bold">Error</tedi:text>
        </tedi:col>
        <tedi:col :width="5">
            <livewire:time-field-state :form-field="['invalid' => true]" label="Aeg" :feedback="['text' => 'Tagasiside tekst', 'type' => 'error']" :field="['inputId' => 'state-error', 'invalid' => true, 'value' => '12:00']" />
        </tedi:col>
    </tedi:row>
</tedi:row>
