@storybook([
    'name' => 'Mobile Modal',
    'order' => 12,
    'status' => 'subset',
    'args' => [
        'centeredOpen' => false,
        'fullscreenOpen' => false,
    ],
    'argTypes' => [
        'centeredOpen' => [
            'description' => "Opens the first field's picker. Stands in for Angular's runtime open state, which a server render cannot hold: set `open` from your Livewire component, and close it again on `tedi-time-field-confirm` (commit `draft`) or `tedi-modal-close` (discard it). Below `md` it opens as the modal, from `md` up as the popover.",
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Story',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'fullscreenOpen' => [
            'description' => "Opens the second field's picker.",
            'control' => ['type' => 'boolean'],
            'table' => [
                'category' => 'Story',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
    ],
])

{{--
    Angular sets the `mobile1` viewport global; Blast has no per-story
    viewport, so pick a mobile viewport in the toolbar to see the modal —
    `modal` (default `md`) is resolved in the browser by `tediTimeField`.
    Each field has its own `open` arg so the two modals never stack.
    Angular's row is one column below md and two from md up (`[md]`, a
    breakpoint input — CONVENTIONS.md §7 item 1); it is one column here, the
    layout the story is about.
--}}
<tedi:row :cols="1" :gap="3">
    <tedi:col>
        <tedi:text as="p">Centered modal</tedi:text>
        <tedi:form-field>
            <x-slot:label>
                <tedi:form.label for="mobile-modal">Aeg</tedi:form.label>
            </x-slot:label>
            <tedi:time-field input-id="mobile-modal" picker-trigger="input" :open="(bool) $centeredOpen" />
        </tedi:form-field>
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Fullscreen modal (fullscreen=md)</tedi:text>
        <tedi:form-field>
            <x-slot:label>
                <tedi:form.label for="fullscreen-modal">Aeg</tedi:form.label>
            </x-slot:label>
            <tedi:time-field
                input-id="fullscreen-modal"
                picker-trigger="input"
                modal="md"
                fullscreen="md"
                :open="(bool) $fullscreenOpen"
            />
        </tedi:form-field>
    </tedi:col>
</tedi:row>
