@storybook([
    'name' => 'With restrictions',
    'order' => 10,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=12457-128384&m=dev',
])

@component('story-partials.property-table', ['property' => 'Hint'])
    <div class="story-property-table__value"><tedi:tag type="secondary">Restrictions</tedi:tag></div>
    <div><div class="story-property-table__field"><tedi:file-dropzone input-id="hint-own" name="files" accept=".jpg,.png,.pdf" :max-size="1024 ** 2" /></div></div>
    <div class="story-property-table__value"><tedi:tag type="secondary">Restrictions + hint</tedi:tag></div>
    <div><div class="story-property-table__field"><tedi:file-dropzone input-id="hint-extra" name="files" accept=".jpg,.png,.pdf" :max-size="1024 ** 2" hint="Lisa allkirjastatud avalduse koopia." /></div></div>
    <div class="story-property-table__value"><tedi:tag type="secondary">showRestrictions: false + hint</tedi:tag></div>
    <div><div class="story-property-table__field"><tedi:file-dropzone input-id="hint-replaced" name="files" accept=".jpg,.png,.pdf" :max-size="1024 ** 2" :show-restrictions="false" hint="JPG, PNG, PDF suurusega kuni 1 MB." /></div></div>
@endcomponent
