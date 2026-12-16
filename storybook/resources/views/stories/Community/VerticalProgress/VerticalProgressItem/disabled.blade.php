@storybook([
    'name' => 'Disabled',
    'order' => 5,
    'status' => 'subset',
    'args' => [
        'index' => 0,
        'title' => 'Step title',
        'state' => 'disabled',
        'isToggable' => true,
    ],
    'argTypes' => [
        'index' => ['control' => 'number', 'description' => 'The index of the item. Index is used to pass to onItemOpen callback', 'table' => ['category' => 'Required props', 'type' => ['summary' => 'number']]],
        'title' => ['control' => 'text', 'description' => 'Title of the item. By design it should be visually h4 Heading component', 'table' => ['category' => 'Required props', 'type' => ['summary' => 'ReactNode']]],
        'state' => ['control' => 'select', 'options' => ['', 'active', 'completed', 'error', 'disabled'], 'description' => 'State of the item. active: item is currently open item; completed: item is completed; error: item has error; disabled: item is disabled; undefined: item is not current, completed, no error and not disabled', 'table' => ['type' => ['summary' => 'active | completed | error | disabled']]],
        'isToggable' => ['control' => 'boolean', 'description' => 'Can item be toggled. If true, item can be opened with edit button.', 'table' => ['defaultValue' => ['summary' => 'true, if state is not disabled or active']]],
    ],
])

{{-- Upstream's Template: one item inside the parent. The edit button
     dispatches tedi:item-open, which the story does not handle (upstream logs it). --}}
<tedi:vertical-progress>
    <tedi:vertical-progress-item :index="(int) $index" :state="$state ?: null" :is-toggable="(bool) $isToggable">
        <x-slot:title><h4>{{ $title }}</h4></x-slot:title>
        <tedi:vertical-spacing :size="1">
            <p class="text-bold">Disabled content</p>
            <p>
                Content can be visible in every states, application should decide which content to render and if to render.
                <br />
                In Disabled state there can be brief summary why this step is disabled.<b>Usually there is no content in disabled states. </b>
                <br /> <br />
                Disabled steps do not show edit button, because user should not be able to open disabled items.
            </p>
        </tedi:vertical-spacing>
    </tedi:vertical-progress-item>
</tedi:vertical-progress>
