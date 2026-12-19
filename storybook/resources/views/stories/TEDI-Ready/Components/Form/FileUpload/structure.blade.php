@storybook([
    'name' => 'Structure',
    'order' => 3,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=9938-87561&m=dev',
])

@component('story-partials.property-table', ['property' => 'Structure'])
    <div class="story-property-table__value"><tedi:tag type="secondary">Default</tedi:tag></div>
    <div>
            <tedi:form-field>
                <x-slot:label><tedi:form.label for="structure-default">Dokumendid</tedi:form.label></x-slot:label>
                <tedi:file-upload input-id="structure-default" name="file" />
            </tedi:form-field>
    </div>
    <div class="story-property-table__value"><tedi:tag type="secondary">With hint</tedi:tag></div>
    <div>
            <tedi:form-field>
                <x-slot:label><tedi:form.label for="structure-hint">Dokumendid</tedi:form.label></x-slot:label>
                <tedi:file-upload input-id="structure-hint" name="file" hint="JPG, PNG, PDF suuruses 10MB" />
            </tedi:form-field>
    </div>
@endcomponent
