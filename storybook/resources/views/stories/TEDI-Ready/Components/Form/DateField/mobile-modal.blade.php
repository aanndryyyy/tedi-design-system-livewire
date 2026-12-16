@storybook([
    'name' => 'Mobile Modal',
    'order' => 16,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{--
    Angular sets the `mobile1` viewport global and `[useNativePicker]="false"`;
    `useNativePicker` is not ported, and `modal=true` does not depend on the
    viewport. Each field's open state, value and draft live in its own
    Livewire owner (storybook/resources/views/livewire/date-field-state.blade.php).
    Angular's row is one column below md and two from md up (`[md]`, a
    breakpoint input — CONVENTIONS.md §7 item 1); it is two columns here.
--}}
<tedi:row :cols="2" :gap="3">
    <tedi:col>
        <tedi:text as="p">Centered modal (modal=true)</tedi:text>
        <livewire:date-field-state label="Kuupäev" :field="['inputId' => 'date-modal-centered', 'modal' => true]" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p" :modifiers="['small', 'bold']">Fullscreen modal with full-width calendar</tedi:text>
        <livewire:date-field-state label="Kuupäev" :field="['inputId' => 'date-modal-fullscreen', 'modal' => true, 'fullscreen' => true, 'calendarFullWidth' => true]" />
    </tedi:col>
</tedi:row>
