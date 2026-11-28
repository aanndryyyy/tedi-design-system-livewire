@storybook([
    'name' => 'With File Size',
    'order' => 4,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.90?node-id=11335-185781&m=dev',
])

<div style="max-width: 420px">
    <tedi:file-dropzone
        name="file-dropzone"
        multiple
        show-file-size
        :files="[
            ['id' => '1', 'name' => 'arve_2026_06.pdf', 'size' => 1200000],
            ['id' => '2', 'name' => 'aastaaruanne_2025.pdf', 'size' => 5400000],
        ]"
    />
</div>
