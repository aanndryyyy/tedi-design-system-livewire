@storybook([
    'name' => 'Disabled',
    'order' => 3,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.77.99?node-id=9938-87562&m=dev',
    'args' => [
        'inputId' => 'text-editor-disabled',
        'placeholder' => 'Enter text',
        'minRows' => 10,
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
    Angular disables the bound FormControl; here `disabled` is a prop.
--}}

<tedi:form-field>
    <x-slot:label>
        <tedi:form.label id="text-editor-disabled-label">Kirjeldus</tedi:form.label>
    </x-slot:label>

    <tedi:text-editor
        :input-id="$inputId"
        :placeholder="$placeholder"
        :min-rows="(int) $minRows"
        value="<p>Disabled content</p>"
        :disabled="true"
        aria-labelledby="text-editor-disabled-label"
    />
</tedi:form-field>
