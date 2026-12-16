@storybook([
    'name' => 'Mobile Modal',
    'order' => 12,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{--
    Angular sets the `mobile1` viewport global; Blast has no per-story
    viewport, so pick a mobile viewport in the toolbar to see the modal —
    `modal` (default `md`) is resolved in the browser by `tediTimeField`.
    Each field's open state, value and draft live in its own Livewire owner
    (storybook/resources/views/livewire/time-field-state.blade.php).
    Angular's row is one column below md and two from md up (`[md]`, a
    breakpoint input — CONVENTIONS.md §7 item 1); it is one column here, the
    layout the story is about.
--}}
<tedi:row :cols="1" :gap="3">
    <tedi:col>
        <tedi:text as="p">Centered modal</tedi:text>
        <livewire:time-field-state label="Aeg" :field="['inputId' => 'mobile-modal', 'pickerTrigger' => 'input']" />
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Fullscreen modal (fullscreen=md)</tedi:text>
        <livewire:time-field-state label="Aeg" :field="['inputId' => 'fullscreen-modal', 'pickerTrigger' => 'input', 'modal' => 'md', 'fullscreen' => 'md']" />
    </tedi:col>
</tedi:row>
