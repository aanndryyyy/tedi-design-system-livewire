@storybook([
    'name' => 'With Validator',
    'order' => 8,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.90?node-id=11335-185781&m=dev',
])

{{--
    Upstream passes a TypeScript function; here `validator` is a JavaScript
    expression evaluated with `file` in scope (see the component's docblock).
--}}
<div style="max-width: 420px">
    <tedi:file-dropzone
        name="file-dropzone"
        multiple
        keep-rejected-files
        accept=".pdf,.txt"
        validator="(file) => file.name.includes(' ') ? 'Failinimes ei tohi olla tühikuid' : null"
        hint="Failinimes ei tohi olla tühikuid."
    />
</div>
