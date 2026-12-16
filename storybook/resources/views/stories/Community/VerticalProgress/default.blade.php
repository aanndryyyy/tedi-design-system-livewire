@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'subset',
    'args' => [
        'defaultActiveItem' => 0,
    ],
    'argTypes' => [
        'defaultActiveItem' => ['control' => 'number', 'description' => 'Index of the item that is open first. The item before it starts completed.', 'table' => ['type' => ['summary' => 'number']]],
    ],
])

{{--
    Upstream's Template keeps the open and completed steps in React state;
    here they are Livewire properties: see
    storybook/resources/views/livewire/vertical-progress-steps.blade.php.
--}}
<livewire:vertical-progress-steps :default-active-item="(int) $defaultActiveItem" />
