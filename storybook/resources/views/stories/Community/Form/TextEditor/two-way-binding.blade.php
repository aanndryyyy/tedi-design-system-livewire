@storybook([
    'name' => 'Two Way Binding',
    'order' => 7,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.77.99?node-id=9938-87562&m=dev',
    'args' => [
        'inputId' => 'text-editor-two-way',
        'ariaLabel' => 'Kirjeldus',
        'minRows' => 6,
    ],
    'argTypes' => [
        'value' => [
            'control' => 'text',
            'description' => 'Editor contents as Quill HTML.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string'], 'defaultValue' => ['summary' => '""']],
        ],
        'inputId' => [
            'control' => 'text',
            'description' => 'Id set on the editing area.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'ariaLabelledby' => [
            'control' => 'text',
            'description' => 'Id of the element labelling the editor.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'ariaLabel' => [
            'control' => 'text',
            'description' => 'Accessible name for when there is no visible label, ignored when `ariaLabelledby` is set.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'placeholder' => [
            'control' => 'text',
            'description' => 'Placeholder shown while the editor is empty.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string'], 'defaultValue' => ['summary' => '""']],
        ],
        'modules' => [
            'control' => 'object',
            'description' => 'Quill module configuration that replaces the default toolbar rather than extending it; Tab is left to the browser unless you rebind it.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'QuillModules']],
        ],
        'invalid' => [
            'control' => 'boolean',
            'description' => 'Forces the error state on, combining with the state derived from the bound control.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'required' => [
            'control' => 'boolean',
            'description' => 'Marks the editor as required, combining with the bound control\'s validators.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'characterLimit' => [
            'control' => 'number',
            'description' => 'Maximum number of characters. Shows a live counter that turns into an error state once exceeded.',
            'table' => ['category' => 'Form Field inputs', 'type' => ['summary' => 'number | undefined']],
        ],
        'minRows' => [
            'control' => ['type' => 'number', 'min' => 1],
            'description' => 'Rows the editing area rests at, and the fewest it can ever show.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'number'], 'defaultValue' => ['summary' => '10']],
        ],
    ],
])

{{--
    Angular's `[(value)]` becomes `x-model` on the component (it reaches the
    editor through `x-modelable`); `wire:model` works the same way. The `<pre>`
    shows the value as Angular's `json` pipe does.
--}}

<div x-data="{ value: '<p>Muuda seda teksti.</p>' }">
    <tedi:row :cols="1" :gap-y="3">
        <tedi:text-editor
            :input-id="$inputId"
            :aria-label="$ariaLabel"
            :min-rows="(int) $minRows"
            value="<p>Muuda seda teksti.</p>"
            x-model="value"
        />

        <tedi:alert type="info" :show-close="false">
            <tedi:text as="pre" modifiers="small" x-text="JSON.stringify(value, null, 2)">"&lt;p&gt;Muuda seda teksti.&lt;/p&gt;"</tedi:text>
        </tedi:alert>
    </tedi:row>
</div>
