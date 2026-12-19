@storybook([
    'name' => 'Controlled clearing',
    'order' => 14,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=9938-87561&m=dev',
])

{{--
    Upstream's `[(files)]` signal is a Livewire property here: see
    storybook/resources/views/livewire/file-upload-controlled-clearing.blade.php.
--}}
<livewire:file-upload-controlled-clearing />
