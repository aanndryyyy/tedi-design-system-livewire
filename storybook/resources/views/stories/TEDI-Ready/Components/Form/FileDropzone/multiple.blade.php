@storybook([
    'name' => 'Multiple',
    'order' => 3,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.90?node-id=11335-185781&m=dev',
])

<div style="max-width: 420px">
    <tedi:file-dropzone
        name="file-dropzone"
        multiple
        accept=".jpg,.png,.pdf"
        :max-size="1024 ** 2"
        :files="[
            ['id' => '1', 'name' => 'report.pdf'],
            ['id' => '2', 'name' => 'report_1.pdf'],
            ['id' => '3', 'name' => 'report_2.pdf'],
        ]"
    />
</div>
