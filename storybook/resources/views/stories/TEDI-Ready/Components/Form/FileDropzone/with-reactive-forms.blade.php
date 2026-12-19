@storybook([
    'name' => 'With reactive forms',
    'order' => 12,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=12457-128384&m=dev',
])

{{--
    Angular reactive forms become `wire:model` plus server validation: see
    storybook/resources/views/livewire/file-dropzone-with-validation.blade.php.
--}}
<livewire:file-dropzone-with-validation />
