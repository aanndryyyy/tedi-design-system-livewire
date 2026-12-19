@storybook([
    'name' => 'States',
    'order' => 7,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=9938-87561&m=dev',
])

@php
    $states = [
        ['label' => 'Default'],
        ['label' => 'Error', 'feedback' => 'error'],
        ['label' => 'Success', 'feedback' => 'valid'],
        ['label' => 'Disabled', 'disabled' => true],
    ];
@endphp

@component('story-partials.property-table', ['property' => 'State'])
    @foreach ($states as $state)
        <div class="story-property-table__value"><tedi:tag type="secondary">{{ $state['label'] }}</tedi:tag></div>
        <div>
            <tedi:form-field>
                <x-slot:label><tedi:form.label :for="'state-'.$state['label']">Dokumendid</tedi:form.label></x-slot:label>
                <tedi:file-upload
                    :input-id="'state-'.$state['label']"
                    name="file"
                    :disabled="! empty($state['disabled'])"
                    :error="($state['feedback'] ?? null) === 'error' ? 'Failiformaat ei vasta nõuetele' : null"
                    :success="($state['feedback'] ?? null) === 'valid' ? 'Fail on üles laaditud' : null"
                />
            </tedi:form-field>
        </div>
    @endforeach
@endcomponent
