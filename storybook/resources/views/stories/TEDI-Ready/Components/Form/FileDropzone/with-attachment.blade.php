@storybook([
    'name' => 'With attachment',
    'order' => 3,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=12457-128384&m=dev',
])


{{--
    Upstream's `*tediFileDropzoneFile` template becomes `file-template`: a
    callable that receives each file and the row context (`removeLabel`,
    `removeIcon`, `disabled`, and `removeAttributes` — upstream's `remove()`,
    as attributes to spread on the remove control). The Discard rejected row
    drops a `.png` on the zone when the story opens, as upstream's
    `storyRejectedDrop`.
--}}
@php
    $progress = 64;
    $reports = [['id' => '1', 'name' => 'report.pdf'], ['id' => '2', 'name' => 'report_1.pdf'], ['id' => '3', 'name' => 'report_2.pdf']];
    $discarded = [['id' => '1', 'name' => 'Kodukülastusakt_Triin.pdf'], ['id' => '2', 'name' => 'Kodukülastusakt_Triin_2.pdf']];
    $kept = [
        ['id' => '1', 'name' => 'Kodukülastusakt_Triin.pdf'],
        ['id' => '5', 'name' => 'Kodukülastusakt_Triin_4.pdf', 'isValid' => false, 'error' => 'Fail on liiga suur'],
        ['id' => '2', 'name' => 'Kodukülastusakt_Triin_2.pdf'],
        ['id' => '3', 'name' => 'Kodukülastusakt_Triin_3.pdf'],
        ['id' => '4', 'name' => 'Kodukülastusakt_Triin.png', 'isValid' => false, 'error' => 'Failiformaat ei ole lubatud'],
    ];
    $sized = [['id' => '1', 'name' => 'arve_2026_06.pdf', 'size' => 1200000], ['id' => '2', 'name' => 'aastaaruanne_2025.pdf', 'size' => 5400000]];
    $withProgress = [...$sized, ['id' => '3', 'name' => 'esitlus.mp4', 'size' => 140000000, 'isLoading' => true]];

    $fileTemplate = fn (array $file, array $row) => new \Illuminate\Support\HtmlString(\Illuminate\Support\Facades\Blade::render(<<<'BLADE'
        <tedi:attachment
            :name="$file['name']"
            icon="description"
            :file-size="\Tedi\Livewire\Tedi::formatFileSize($file['size'] ?? 0)"
        >
            @if (! empty($file['isLoading']))
                <x-slot:progress>
                    <tedi:progress-bar :value="$progress" :aria-label="$file['name']" />
                </x-slot:progress>
            @endif
            <x-slot:actions>
                <tedi:tooltip>
                    <tedi:tooltip-trigger :interactive="false">
                        <tedi:button variant="neutral" icon-only :disabled="$row['disabled']" :aria-label="$row['removeLabel']" :attributes="$row['removeAttributes']"><tedi:icon :name="$row['removeIcon']" :size="18" color="inherit" /></tedi:button>
                    </tedi:tooltip-trigger>
                    <tedi:tooltip-content>{{ $row['removeLabel'] }}</tedi:tooltip-content>
                </tedi:tooltip>
            </x-slot:actions>
        </tedi:attachment>
        BLADE, ['file' => $file, 'row' => $row, 'progress' => $progress]));
@endphp

@component('story-partials.property-table', ['property' => 'With attachment'])
    <div class="story-property-table__value"><tedi:tag type="secondary">With attachments</tedi:tag></div>
    <div><div class="story-property-table__field"><tedi:file-dropzone name="files" multiple accept=".jpg,.png,.pdf" :max-size="1024 ** 2" :files="$reports" /></div></div>
    <div class="story-property-table__value"><tedi:tag type="secondary">Discard rejected</tedi:tag></div>
    <div><div class="story-property-table__field" x-data x-init="setTimeout(() => { const zone = $el.querySelector('.tedi-file-dropzone__zone'); const transfer = new DataTransfer(); transfer.items.add(new File([''], 'Kodukülastusakt_Triin.png')); ['dragenter', 'dragover', 'drop'].forEach((type) => zone.dispatchEvent(new DragEvent(type, { dataTransfer: transfer, bubbles: true, cancelable: true }))); })"><tedi:file-dropzone name="files" multiple accept=".pdf,.txt" :max-size="1024 ** 2" :files="$discarded" /></div></div>
    <div class="story-property-table__value"><tedi:tag type="secondary">Keep rejected</tedi:tag></div>
    <div><div class="story-property-table__field"><tedi:file-dropzone name="files" multiple accept=".pdf,.txt" keep-rejected-files :files="$kept" /></div></div>
    <div class="story-property-table__value"><tedi:tag type="secondary">With file size</tedi:tag></div>
    <div><div class="story-property-table__field"><tedi:file-dropzone name="files" multiple show-file-size :files="$sized" /></div></div>
    <div class="story-property-table__value"><tedi:tag type="secondary">Attachment props</tedi:tag></div>
    <div><div class="story-property-table__field"><tedi:file-dropzone name="files" multiple :max-size="200 * 1024 ** 2" :files="$withProgress" :file-template="$fileTemplate" /></div></div>
@endcomponent
