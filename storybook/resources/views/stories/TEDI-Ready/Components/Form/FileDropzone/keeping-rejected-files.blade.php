@storybook([
    'name' => 'Validation: keeping rejected files',
    'order' => 8,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=12457-128384&m=dev',
])

<div style="max-width: 400px">
    <tedi:file-dropzone
        name="file-dropzone"
        multiple
        keep-rejected-files
        accept=".pdf,.txt"
        :files="[
            ['id' => '1', 'name' => 'Kodukülastusakt_Triin.pdf'],
            ['id' => '5', 'name' => 'Kodukülastusakt_Triin_4.pdf', 'isValid' => false, 'error' => 'Fail on liiga suur'],
            ['id' => '2', 'name' => 'Kodukülastusakt_Triin_2.pdf'],
            ['id' => '3', 'name' => 'Kodukülastusakt_Triin_3.pdf'],
            ['id' => '4', 'name' => 'Kodukülastusakt_Triin.png', 'isValid' => false, 'error' => 'Failiformaat ei ole lubatud'],
        ]"
    />
</div>
