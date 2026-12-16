@storybook([
    'name' => 'Sizes',
    'order' => 2,
    'status' => 'subset',
])

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/time-field-state.blade.php. --}}
<tedi:row :cols="1" :gap-y="3">
    <tedi:row :cols="2" align-items="center" class="padding-14-16 border-bottom">
        <b>Default</b>
        <livewire:time-field-state label="Aeg" :field="['inputId' => 'size-default']" />
    </tedi:row>
    <tedi:row :cols="2" align-items="center" class="padding-14-16">
        <b>Small</b>
        <livewire:time-field-state :form-field="['size' => 'small']" label="Aeg" :label-props="['size' => 'small']" :field="['inputId' => 'size-small']" />
    </tedi:row>
</tedi:row>
