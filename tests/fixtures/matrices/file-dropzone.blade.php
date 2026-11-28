{{--
    Variant matrix for the TEDI-Ready `tedi:file-dropzone`
    (angular/src/tedi/components/form/file-dropzone).

    Harvested by IntegrityTest::test_rendered_matrix_classes_exist_in_stylesheet,
    which asserts every tedi-* class emitted here has a rule in dist/tedi.css.
    Covers: the bare zone, disabled, required, invalid / error / success, the
    hint, a file list with a rejected and a sized file, and a custom row. The
    client pipeline's prototype template (the list, a rejected row, the error
    text) is part of every render, so its classes are harvested too.
--}}
@php
    $files = [
        ['name' => 'avaldus.pdf', 'size' => 943718],
        ['name' => 'lisa.png', 'isValid' => false, 'error' => 'Failiformaat ei ole lubatud'],
    ];
@endphp

<tedi:file-dropzone name="failid" />
<tedi:file-dropzone name="failid" disabled :files="$files" />
<tedi:file-dropzone name="failid" required accept=".pdf" :max-size="1024" hint="Vihje" />
<tedi:file-dropzone name="failid" invalid />
<tedi:file-dropzone name="failid" error="Viga" />
<tedi:file-dropzone name="failid" success="Korras" />
<tedi:file-dropzone name="failid" multiple show-file-size keep-rejected-files duplicates="rename" :files="$files" />
<tedi:file-dropzone name="failid" upload-folder :files="$files" :file-template="fn ($file, $row) => $file['name']" />
