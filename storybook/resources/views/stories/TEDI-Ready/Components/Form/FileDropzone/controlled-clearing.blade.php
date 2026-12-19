@storybook([
    'name' => 'Controlled clearing',
    'order' => 11,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=12457-128384&m=dev',
])

{{--
    Upstream's `[(files)]` signal is a Livewire property here: see
    storybook/resources/views/livewire/file-dropzone-controlled-clearing.blade.php.
--}}
<livewire:file-dropzone-controlled-clearing />
