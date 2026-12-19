@storybook([
    'name' => 'Structure',
    'order' => 2,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=12457-128384&m=dev',
])

@php
    $maxSize = 30 * 1024 ** 2;
    $attachments = [
        ['id' => '1', 'name' => 'Kodukülastusakt_Triin.pdf'],
        ['id' => '2', 'name' => 'Raport.pdf'],
        ['id' => '3', 'name' => 'Kokkuvõte.pdf'],
    ];
@endphp

@component('story-partials.property-table', ['property' => 'Structure'])
    <div class="story-property-table__value"><tedi:tag type="secondary">Default</tedi:tag></div>
    <div><div class="story-property-table__field"><tedi:file-dropzone name="files" :max-size="$maxSize" /></div></div>
    <div class="story-property-table__value"><tedi:tag type="secondary">showRestrictions: false</tedi:tag></div>
    <div><div class="story-property-table__field"><tedi:file-dropzone name="files" :max-size="$maxSize" :show-restrictions="false" /></div></div>
    <div class="story-property-table__value"><tedi:tag type="secondary">Show attachments</tedi:tag></div>
    <div><div class="story-property-table__field"><tedi:file-dropzone name="files" :max-size="$maxSize" multiple :files="$attachments" /></div></div>
    <div class="story-property-table__value"><tedi:tag type="secondary">Show label</tedi:tag></div>
    <div>
        <div class="story-property-table__field">
            <tedi:form.label for="structure-label" required>Avalduse failid</tedi:form.label>
            <tedi:file-dropzone name="files" input-id="structure-label" required :max-size="$maxSize" />
        </div>
    </div>
@endcomponent
