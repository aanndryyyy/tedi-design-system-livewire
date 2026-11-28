@storybook([
    'name' => 'States',
    'order' => 10,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.90?node-id=11335-185781&m=dev',
    'args' => ['pseudoStates' => [
        'hover' => ['#Hover .tedi-file-dropzone__zone'],
        'active' => ['#Active .tedi-file-dropzone__zone'],
        'focusVisible' => ['#Focus .tedi-file-dropzone__zone'],
    ]],
    'argTypes' => ['pseudoStates' => ['table' => ['disable' => true]]],
])

{{--
    Hover, Active and Focus are forced by storybook-addon-pseudo-states, with
    upstream's selector map: the states live on the zone, not on the host.
    Upstream puts each row's `id` on the host; here a plain `id` is the
    input's (see the component's docblock), so it goes on a wrapper the same
    selectors reach. Drop over is live drag state: as upstream's
    `storyDropOver` directive, the row raises a real `dragenter` carrying a
    file.
--}}
@php
    $states = [
        ['id' => 'Default', 'label' => 'Default'],
        ['id' => 'Hover', 'label' => 'Hover'],
        ['id' => 'Active', 'label' => 'Active'],
        ['id' => 'Error', 'label' => 'Error', 'error' => 'Fail on liiga suur. Valige mõni teine fail või vähendage suurust.'],
        ['id' => 'DropOver', 'label' => 'Drop over', 'dropOver' => true],
        ['id' => 'Disabled', 'label' => 'Disabled', 'disabled' => true],
        ['id' => 'Focus', 'label' => 'Focus'],
    ];
@endphp

<tedi:row :cols="1" :gap-y="4">
    @foreach ($states as $state)
        <tedi:row :cols="6" align-items="center">
            <tedi:col :width="1">
                <tedi:text as="p" modifiers="bold">{{ $state['label'] }}</tedi:text>
            </tedi:col>
            <tedi:col :width="5">
                <div
                    style="max-width: 420px"
                    id="{{ $state['id'] }}"
                    @if (! empty($state['dropOver']))
                    x-data
                    x-init="setTimeout(() => { const transfer = new DataTransfer(); transfer.items.add(new File([''], 'example.pdf')); $el.querySelector('.tedi-file-dropzone__zone').dispatchEvent(new DragEvent('dragenter', { dataTransfer: transfer, bubbles: true, cancelable: true })); })"
                    @endif
                >
                    <tedi:file-dropzone
                        :input-id="$state['id'].'-input'"
                        :max-size="30 * 1024 ** 2"
                        :disabled="! empty($state['disabled'])"
                        :error="$state['error'] ?? null"
                    />
                </div>
            </tedi:col>
        </tedi:row>
    @endforeach
</tedi:row>
