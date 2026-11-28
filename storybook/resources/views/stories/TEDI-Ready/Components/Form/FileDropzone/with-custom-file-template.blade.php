@storybook([
    'name' => 'With Custom File Template',
    'order' => 9,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.90?node-id=11335-185781&m=dev',
])

{{--
    Upstream's `*tediFileDropzoneFile` template becomes `file-template`: a
    callable that receives each file and the row context (`removeLabel`,
    `removeIcon`, `disabled`, and `removeAttributes` — upstream's `remove()`,
    as attributes to spread on the remove control).
--}}
@php
    $progress = 64;
    $files = [
        ['id' => '1', 'name' => 'arve_2026_06.pdf', 'size' => 1200000],
        ['id' => '2', 'name' => 'aastaaruanne_2025.pdf', 'size' => 24500, 'isValid' => false],
        ['id' => '3', 'name' => 'esitlus.mp4', 'size' => 140000000, 'isLoading' => true],
    ];

    $fileTemplate = fn (array $file, array $row) => new \Illuminate\Support\HtmlString(\Illuminate\Support\Facades\Blade::render(<<<'BLADE'
        <tedi:attachment
            :name="$file['name']"
            icon="description"
            :error="($file['isValid'] ?? null) === false ? 'Fail on liiga suur. Lubatud on failid suurusega kuni 1 MB' : null"
        >
            @if (! empty($file['isLoading']))
                <x-slot:progress>
                    <tedi:progress-bar :value="$progress" :aria-label="$file['name']" />
                </x-slot:progress>
            @endif
            <x-slot:actions>
                @if (($file['isValid'] ?? null) !== false && empty($file['isLoading']))
                    <tedi:tooltip>
                        <tedi:tooltip-trigger :interactive="false">
                            <tedi:button variant="neutral" icon-only :aria-label="'Laadi alla '.$file['name']"><tedi:icon name="download" :size="18" color="inherit" /></tedi:button>
                        </tedi:tooltip-trigger>
                        <tedi:tooltip-content>Laadi alla {{ $file['name'] }}</tedi:tooltip-content>
                    </tedi:tooltip>
                @endif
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

<div style="max-width: 420px">
    <tedi:file-dropzone name="file-dropzone" multiple accept=".pdf,.mp4" :files="$files" :file-template="$fileTemplate" />
</div>
