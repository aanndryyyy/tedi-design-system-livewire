@storybook([
    'name' => 'Value type',
    'order' => 4,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=9938-87561&m=dev',
])

@php
    $tags = [
        ['id' => '1', 'name' => 'taotlus_scan_lk_1.pdf'],
        ['id' => '2', 'name' => 'koolitused_erialane.zip'],
        ['id' => '3', 'name' => 'diplom_2024.pdf'],
        ['id' => '4', 'name' => 'diplom_ulikool_2020.pdf'],
        ['id' => '5', 'name' => 'taotlus_scan_lk_1.pdf', 'isValid' => false],
    ];
    $readOnly = array_map(fn ($id) => ['id' => $id, 'name' => 'taotlus_scan_lk_1.pdf'], ['1', '2', '3', '4']);
@endphp

@component('story-partials.property-table', ['property' => 'Value type'])
    <div class="story-property-table__value"><tedi:tag type="secondary">No value</tedi:tag></div>
    <div>
        <tedi:form-field>
            <x-slot:label><tedi:form.label for="value-none">Dokumendid</tedi:form.label></x-slot:label>
            <tedi:file-upload input-id="value-none" name="file" />
        </tedi:form-field>
    </div>
    <div class="story-property-table__value"><tedi:tag type="secondary">Single</tedi:tag></div>
    <div>
        <tedi:form-field>
            <x-slot:label><tedi:form.label for="value-single">Dokumendid</tedi:form.label></x-slot:label>
            <tedi:file-upload input-id="value-single" name="file" :files="[['id' => '1', 'name' => 'taotlus_scan_lk_2.pdf']]" />
        </tedi:form-field>
    </div>
    <div class="story-property-table__value"><tedi:tag type="secondary">Tags</tedi:tag></div>
    <div>
        <tedi:form-field>
            <x-slot:label><tedi:form.label for="value-tags">Dokumendid</tedi:form.label></x-slot:label>
            <tedi:file-upload input-id="value-tags" name="file" multiple error="Failiformaat ei vasta nõuetele" :files="$tags" />
        </tedi:form-field>
    </div>
    <div class="story-property-table__value"><tedi:tag type="secondary">Read-only</tedi:tag></div>
    <div>
        <tedi:form-field>
            <x-slot:label><tedi:form.label for="value-read-only">Dokumendid</tedi:form.label></x-slot:label>
            <tedi:file-upload input-id="value-read-only" name="file" multiple read-only :files="$readOnly" />
        </tedi:form-field>
    </div>
@endcomponent
