@storybook([
    'name' => 'Size',
    'order' => 2,
    'status' => 'subset',
])

{{-- The date field inherits `size` from the wrapping form-field (Angular 8.0's field context). --}}
{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php. --}}
<tedi:row class="example-list" :cols="1" :gap-y="3">
    <tedi:row :cols="2" align-items="center" class="padding-14-16 border-bottom">
        <b>Default</b>
        <livewire:date-field-state :form-field="['size' => 'default']" label="Kuupäev" :field="['inputId' => 'date-size-default']" />
    </tedi:row>
    <tedi:row :cols="2" align-items="center" class="padding-14-16">
        <b>Small</b>
        <livewire:date-field-state :form-field="['size' => 'small']" label="Kuupäev" :label-props="['size' => 'small']" :field="['inputId' => 'date-size-small']" />
    </tedi:row>
</tedi:row>
