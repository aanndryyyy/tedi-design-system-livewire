@storybook([
    'name' => 'With validator',
    'order' => 9,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=12457-128384&m=dev',
])

{{--
    Upstream passes a TypeScript function; here `validator` is a JavaScript
    expression evaluated with `file` in scope (see the component's docblock).
--}}
<div style="max-width: 400px" x-data x-init="setTimeout(() => { const zone = $el.querySelector('.tedi-file-dropzone__zone'); const transfer = new DataTransfer(); transfer.items.add(new File([''], 'taotlus scan lk 1.png')); ['dragenter', 'dragover', 'drop'].forEach((type) => zone.dispatchEvent(new DragEvent(type, { dataTransfer: transfer, bubbles: true, cancelable: true }))); })">
    <tedi:file-dropzone
        name="file-dropzone"
        multiple
        keep-rejected-files
        accept=".pdf,.txt"
        :max-size="100 * 1024"
        validator="(file) => file.name.includes(' ') ? 'Failinimes ei tohi olla tühikuid' : null"
        hint="Failinimes ei tohi olla tühikuid."
    />
</div>
