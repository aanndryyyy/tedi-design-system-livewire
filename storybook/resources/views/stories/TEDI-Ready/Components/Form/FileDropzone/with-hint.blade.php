@storybook([
    'name' => 'With Hint',
    'order' => 2,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.90?node-id=11335-185781&m=dev',
])

<div style="max-width: 420px">
    <tedi:file-dropzone name="file-dropzone" accept=".jpg,.png,.pdf" :max-size="1024 ** 2" hint="Lisa allkirjastatud avalduse koopia." />
</div>
