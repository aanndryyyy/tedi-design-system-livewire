@storybook([
    'name' => 'With Label',
    'order' => 5,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.90?node-id=11335-185781&m=dev',
])

<div style="max-width: 420px">
    <tedi:form.label for="avaldus" required>Avalduse failid</tedi:form.label>
    <tedi:file-dropzone name="file-dropzone" input-id="avaldus" :max-size="30 * 1024 ** 2" required />
</div>
