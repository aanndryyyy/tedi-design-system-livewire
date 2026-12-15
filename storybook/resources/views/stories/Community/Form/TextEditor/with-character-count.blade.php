@storybook([
    'name' => 'With Character Count',
    'order' => 5,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.77.99?node-id=9938-87562&m=dev',
    'args' => [
        'inputId' => 'text-editor-character-count',
        'placeholder' => 'Enter text',
        'minRows' => 6,
        'characterLimit' => 400,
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
    The form field renders the counter from the editor's visible text (23
    characters here, not the length of the markup); the editor's module keeps
    it current as you type.
--}}

<tedi:form-field :character-limit="(int) $characterLimit">
    <x-slot:label>
        <tedi:form.label id="text-editor-character-count-label">Kirjeldus</tedi:form.label>
    </x-slot:label>

    <tedi:text-editor
        :input-id="$inputId"
        :placeholder="$placeholder"
        :min-rows="(int) $minRows"
        value="<p>Kirjeldan oma olukorda.</p>"
        aria-labelledby="text-editor-character-count-label"
        aria-describedby="text-editor-character-count-hint"
    />

    <x-slot:feedback>
        <tedi:feedback-text id="text-editor-character-count-hint" text="Kirjeldage olukorda oma sõnadega." />
    </x-slot:feedback>
</tedi:form-field>
