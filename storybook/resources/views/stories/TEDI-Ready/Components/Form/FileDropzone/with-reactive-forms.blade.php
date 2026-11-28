@storybook([
    'name' => 'With Reactive Forms',
    'order' => 11,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.90?node-id=11335-185781&m=dev',
])

{{--
    Angular reactive forms become `wire:model` plus server validation: see
    storybook/resources/views/livewire/file-dropzone-with-validation.blade.php.
--}}
<livewire:file-dropzone-with-validation />
