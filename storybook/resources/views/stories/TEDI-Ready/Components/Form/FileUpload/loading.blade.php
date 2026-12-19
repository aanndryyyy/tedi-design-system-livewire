@storybook([
    'name' => 'Loading',
    'order' => 10,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=9938-87561&m=dev',
])

<tedi:form-field>
    <x-slot:label>
        <tedi:form.label for="loading">Label</tedi:form.label>
    </x-slot:label>
    <tedi:file-upload
        input-id="loading"
        name="file"
        multiple
        :files="[
            ['id' => '1', 'name' => 'report.pdf', 'isLoading' => true],
            ['id' => '2', 'name' => 'report_1.pdf'],
        ]"
    />
</tedi:form-field>
