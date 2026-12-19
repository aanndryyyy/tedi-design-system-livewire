@storybook([
    'name' => 'With restrictions',
    'order' => 9,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=9938-87561&m=dev',
])

@component('story-partials.property-table', ['property' => 'Hint'])
    <div class="story-property-table__value"><tedi:tag type="secondary">Restrictions</tedi:tag></div>
    <div>
            <tedi:form-field>
                <x-slot:label><tedi:form.label for="hint-own">Dokumendid</tedi:form.label></x-slot:label>
                <tedi:file-upload input-id="hint-own" name="file" accept=".jpg,.png,.pdf" :max-size="1024 ** 2" />
            </tedi:form-field>
    </div>
    <div class="story-property-table__value"><tedi:tag type="secondary">Restrictions + hint</tedi:tag></div>
    <div>
            <tedi:form-field>
                <x-slot:label><tedi:form.label for="hint-extra">Dokumendid</tedi:form.label></x-slot:label>
                <tedi:file-upload input-id="hint-extra" name="file" accept=".jpg,.png,.pdf" :max-size="1024 ** 2" hint="Lisa allkirjastatud avalduse koopia." />
            </tedi:form-field>
    </div>
    <div class="story-property-table__value"><tedi:tag type="secondary">showRestrictions: false + hint</tedi:tag></div>
    <div>
            <tedi:form-field>
                <x-slot:label><tedi:form.label for="hint-replaced">Dokumendid</tedi:form.label></x-slot:label>
                <tedi:file-upload input-id="hint-replaced" name="file" accept=".jpg,.png,.pdf" :max-size="1024 ** 2" :show-restrictions="false" hint="JPG, PNG, PDF suurusega kuni 1 MB." />
            </tedi:form-field>
    </div>
@endcomponent
