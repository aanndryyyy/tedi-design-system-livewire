@storybook([
    'name' => 'Usage example',
    'order' => 8,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=9938-87561&m=dev',
])

<tedi:vertical-spacing :size="1">
    <tedi:select input-id="usage-example-type" label="Taotluse tüüp" bind-value="value" :options="[['value' => 'benefit', 'label' => 'Toetuse taotlus'], ['value' => 'service', 'label' => 'Teenuse taotlus']]" />
    <tedi:form-field>
        <x-slot:label><tedi:form.label for="usage-example-files">Dokumendid</tedi:form.label></x-slot:label>
        <tedi:file-upload input-id="usage-example-files" name="usage-example-files" multiple />
    </tedi:form-field>
</tedi:vertical-spacing>
