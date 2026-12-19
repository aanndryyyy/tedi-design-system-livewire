@storybook([
    'name' => 'Validation: keeping rejected files',
    'order' => 12,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=9938-87561&m=dev',
])

{{--
    Upstream's story-only `storyRejectedFile` directive: selects a file by this
    name once the field is up, so the story shows the rejection the field
    writes for itself.
--}}
<div x-data x-init="setTimeout(() => { const input = $el.querySelector('input[type=file]'); const transfer = new DataTransfer(); transfer.items.add(new File([''], 'taotlus_scan_lk_1.png')); input.files = transfer.files; input.dispatchEvent(new Event('change')); })">
    <tedi:form-field>
        <x-slot:label>
            <tedi:form.label for="rejected-kept">Label</tedi:form.label>
        </x-slot:label>
        <tedi:file-upload input-id="rejected-kept" name="file" multiple accept=".pdf,.txt" :max-size="1024" keep-rejected-files :files="[['id' => '1', 'name' => 'taotlus_scan_lk_2.pdf']]" />
    </tedi:form-field>
</div>
