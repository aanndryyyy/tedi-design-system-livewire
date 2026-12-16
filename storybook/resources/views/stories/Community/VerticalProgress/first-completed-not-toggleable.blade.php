@storybook([
    'name' => 'First Completed Not Toggleable',
    'order' => 2,
    'status' => 'subset',
    'args' => [
        'defaultActiveItem' => 1,
    ],
    'argTypes' => [
        'defaultActiveItem' => ['control' => 'number', 'description' => 'Index of the item that is open first. The item before it starts completed.', 'table' => ['type' => ['summary' => 'number']]],
    ],
])

{{--
    Upstream's Template with `items(false)`: the first step cannot be reopened.
    The open and completed steps are Livewire properties: see
    storybook/resources/views/livewire/vertical-progress-steps.blade.php.
--}}
<livewire:vertical-progress-steps :is-toggable-first="false" :default-active-item="(int) $defaultActiveItem" />
