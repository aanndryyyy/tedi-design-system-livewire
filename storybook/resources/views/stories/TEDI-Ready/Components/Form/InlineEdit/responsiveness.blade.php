@storybook([
    'name' => 'Responsiveness',
    'order' => 6,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.106.103?node-id=65952-130950&m=dev',
    'args' => [],
])

{{-- Upstream sets `globals.viewport` to mobile1; Blast has no globals
     passthrough, so pick a mobile viewport in the toolbar. --}}
<tedi:inline-edit display-value="Mari Maasikas" label="Nimi" sync-display>
    <x-slot:control>
        <tedi:text-field value="Mari Maasikas" aria-label="Nimi" />
    </x-slot:control>
</tedi:inline-edit>
