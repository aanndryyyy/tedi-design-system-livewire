@storybook([
    'name' => 'Usage example',
    'order' => 5,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=12457-128384&m=dev',
])

@php
    $error = 'Fail ületab lubatud suuruse, üleslaadimine ebaõnnestus';
    $files = [
        ['id' => '1', 'name' => 'Kodukülastusakt_21.07.2024.pdf', 'isValid' => false, 'error' => $error],
        ['id' => '2', 'name' => 'Kodukülastusakt_21.07.2024.pdf', 'isValid' => false, 'error' => $error],
        ['id' => '3', 'name' => 'Kodukülastusakt_21.08.2024.pdf'],
        ['id' => '4', 'name' => 'Kodukülastusakt_21.08.2024.pdf'],
        ['id' => '5', 'name' => 'Kodukülastusakt_21.08.2024.pdf'],
    ];
@endphp

{{-- The consumer's own stylesheet: `zone-class` puts the class on the drop zone alone. --}}
<style>
    .usage-example-zone { width: calc(50% - var(--layout-grid-gutters-08)); }
    @media (max-width: 767.98px) { .usage-example-zone { width: 100%; } }
</style>

<tedi:vertical-spacing :size="1">
    <tedi:text as="p" modifiers="italic" color="secondary"><tedi:text color="danger">*</tedi:text>Tärniga märgitud väljad on kohustuslikud</tedi:text>
    <tedi:select input-id="usage-example-service" label="Teenus" required bind-value="value" :options="[['value' => 'home-care', 'label' => 'Koduteenus'], ['value' => 'personal-assistant', 'label' => 'Isikliku abistaja teenus']]" />
    <tedi:form-field>
        <x-slot:label><tedi:form.label for="usage-example-description">Lühikirjeldus</tedi:form.label></x-slot:label>
        <tedi:textarea id="usage-example-description" />
    </tedi:form-field>
    <div>
        <tedi:form.label for="usage-example-files" class="sr-only">Manused</tedi:form.label>
        <tedi:file-dropzone input-id="usage-example-files" multiple :max-size="30 * 1024 ** 2" :files="$files" zone-class="usage-example-zone" />
    </div>
</tedi:vertical-spacing>
