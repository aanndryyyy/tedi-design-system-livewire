@storybook([
    'name' => 'Upload flow',
    'order' => 6,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=12457-128384&m=dev',
])

@php
    $maxSize = 30 * 1024 ** 2;
    $flowFile = ['id' => '1', 'name' => 'Kodukülastusakt_Triin.pdf', 'size' => 943718];
    $uploading = [$flowFile, ['id' => '2', 'name' => 'esitlus.mp4', 'size' => 140000000, 'isLoading' => true]];
    $added = [$flowFile, ['id' => '2', 'name' => 'Kodukülastusakt_Triin_2.pdf', 'size' => 1258291]];
    $fileTemplate = fn (array $file, array $row) => new \Illuminate\Support\HtmlString(\Illuminate\Support\Facades\Blade::render(<<<'BLADE'
        <tedi:attachment :name="$file['name']" :file-size="\Tedi\Livewire\Tedi::formatFileSize($file['size'] ?? 0)">
            @if (! empty($file['isLoading']))
                <x-slot:progress>
                    <tedi:progress-bar :value="64" value-position="bottom" :aria-label="$file['name']">
                        <tedi:feedback-text text="Üleslaadimine" type="hint" />
                    </tedi:progress-bar>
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
        BLADE, ['file' => $file, 'row' => $row]));
@endphp

{{-- Upstream's story-only `story-example-steps`: the steps of an upload, each in a card. --}}
<style>
    .story-example-steps { display: grid; gap: var(--layout-grid-gutters-24); padding: 0; margin: 0; list-style: none; }
    .story-example-steps__title { margin-bottom: var(--layout-grid-gutters-08); }
    .story-example-steps__card { padding: var(--layout-grid-gutters-16); background: var(--general-surface-primary); border: var(--tedi-borders-01) solid var(--general-border-primary); border-radius: var(--card-radius-rounded); }
    .story-example-steps__field { width: 400px; max-width: 100%; }
</style>

<ol class="story-example-steps">
    <li>
        <tedi:text as="h4" modifiers="h4" class="story-example-steps__title">1. Default</tedi:text>
        <div class="story-example-steps__card"><div class="story-example-steps__field"><tedi:file-dropzone input-id="flow-default" multiple :max-size="$maxSize" /></div></div>
    </li>
    <li>
        <tedi:text as="h4" modifiers="h4" class="story-example-steps__title">2. Drop over</tedi:text>
        <div class="story-example-steps__card"><div class="story-example-steps__field" x-data x-init="setTimeout(() => { const transfer = new DataTransfer(); transfer.items.add(new File([''], 'example.pdf')); $el.querySelector('.tedi-file-dropzone__zone').dispatchEvent(new DragEvent('dragenter', { dataTransfer: transfer, bubbles: true, cancelable: true })); })"><tedi:file-dropzone input-id="flow-drop-over" multiple :max-size="$maxSize" /></div></div>
    </li>
    <li>
        <tedi:text as="h4" modifiers="h4" class="story-example-steps__title">3. Uploading</tedi:text>
        <div class="story-example-steps__card"><div class="story-example-steps__field"><tedi:file-dropzone input-id="flow-uploading" multiple :max-size="$maxSize" :files="$uploading" :file-template="$fileTemplate" /></div></div>
    </li>
    <li>
        <tedi:text as="h4" modifiers="h4" class="story-example-steps__title">4. Files added</tedi:text>
        <div class="story-example-steps__card"><div class="story-example-steps__field"><tedi:file-dropzone input-id="flow-files-added" multiple show-file-size :max-size="$maxSize" :files="$added" /></div></div>
    </li>
</ol>
