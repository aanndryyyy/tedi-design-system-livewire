@storybook([
    'name' => 'Validation: discarding rejected files',
    'order' => 7,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=12457-128384&m=dev',
])

{{--
    Upstream's story-only `storyRejectedDrop` directive: drops a file by this
    name on the zone once it is up (dragenter, dragover, drop), so the story
    shows the summary the dropzone writes for itself.
--}}
<div style="max-width: 400px" x-data x-init="setTimeout(() => { const zone = $el.querySelector('.tedi-file-dropzone__zone'); const transfer = new DataTransfer(); transfer.items.add(new File([''], 'Kodukülastusakt_Triin.png')); ['dragenter', 'dragover', 'drop'].forEach((type) => zone.dispatchEvent(new DragEvent(type, { dataTransfer: transfer, bubbles: true, cancelable: true }))); })">
    <tedi:file-dropzone
        name="file-dropzone"
        accept=".pdf,.txt"
        :max-size="1024 ** 2"
        multiple
        show-file-size
        :files="[
            ['id' => '1', 'name' => 'Kodukülastusakt_Triin.pdf', 'size' => 943718],
            ['id' => '2', 'name' => 'Kodukülastusakt_Triin_2.pdf', 'size' => 1258291],
        ]"
    />
</div>
