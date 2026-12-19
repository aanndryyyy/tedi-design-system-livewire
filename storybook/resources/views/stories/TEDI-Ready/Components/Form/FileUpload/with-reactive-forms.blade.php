@storybook([
    'name' => 'With reactive forms',
    'order' => 15,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=9938-87561&m=dev',
])

{{--
    Angular reactive forms become `wire:model` plus server validation: see
    storybook/resources/views/livewire/file-upload-with-validation.blade.php.
--}}
<livewire:file-upload-with-validation />
