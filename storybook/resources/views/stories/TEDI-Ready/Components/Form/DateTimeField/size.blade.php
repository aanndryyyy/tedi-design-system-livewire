@storybook([
    'name' => 'Size',
    'order' => 2,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.65.80?node-id=9938-87564&m=dev',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-time-field-state.blade.php. --}}
<tedi:row class="example-list" :cols="1">
    @foreach (['default' => 'Default', 'small' => 'Small'] as $size => $tag)
        <tedi:row :cols="6" :gap="3" align-items="center" :class="\Illuminate\Support\Arr::toCssClasses(['padding-14-16', 'border-bottom' => ! $loop->last])">
            <tedi:col :width="1"><tedi:tag type="secondary">{{ $tag }}</tedi:tag></tedi:col>
            <tedi:col :width="5">
                <livewire:date-time-field-state :key="'size-'.$size" :form-field="['size' => $size]" label="Kuupäev" :field="['inputId' => 'dtf-size-'.$size, 'placeholder' => 'pp.kk.aaaa tt:mm']" />
            </tedi:col>
        </tedi:row>
    @endforeach
</tedi:row>
