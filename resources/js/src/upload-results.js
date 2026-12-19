// Upload results — what happened to each listed file since the list was last
// seen, for `tedi:file-upload` and `tedi:file-dropzone`.
//
// Port of angular/src/tedi/components/form/file-upload/upload-results.ts
// (Angular 11.0.0). No Alpine and no DOM: the behaviours feed it the file list
// the server rendered (from the prototype template's `data-state`) on init and
// after every Livewire morph, and announce what it returns. A consumer reports
// an upload back by setting `isLoading`, then `isValid` / `error`, on a listed
// file; nothing else tells a screen reader user how it went.

const countBy = (items) => {
    const counts = new Map();
    for (const item of items) counts.set(item, (counts.get(item) ?? 0) + 1);

    return counts;
};

// `/` cannot be part of a file name, so this never meets a real one.
const detailKeyOf = (file) => `${file.name}/${file.size}/${file.lastModified}`;

// Without an id, a file is tracked by its name and by name, size and mtime,
// whichever are unique, so removing a namesake does not lose it. A file with
// neither has nothing to follow it by across a re-render (upstream falls back
// to the object itself, which a morph never preserves), so it gets no key.
const uploadKeysOf = (files) => {
    const named = files.filter((file) => file.id == null && file.name != null);
    const names = countBy(named.map((file) => file.name));
    const details = countBy(named.map(detailKeyOf));

    return files.map((file) => {
        if (file.id != null) return [`id:${file.id}`];
        if (file.name == null) return [];

        const keys = [];
        if (details.get(detailKeyOf(file)) === 1) keys.push(`detail:${detailKeyOf(file)}`);
        if (names.get(file.name) === 1) keys.push(`name:${file.name}`);

        return keys;
    });
};

// A file that carries an error has failed, whatever `isValid` says.
const uploadStateOf = (file) => ({
    loading: !!file.isLoading,
    invalid: file.isValid === false || !!file.error,
});

/** What happened to a file between two looks at the list, if anything. */
const uploadChange = (before, now) => {
    if (!before || now.loading) return undefined;
    if (now.invalid && (before.loading || !before.invalid)) return 'failed';
    if (!now.invalid && before.loading) return 'uploaded';

    return undefined;
};

/**
 * One message for the listed files that finished loading or turned invalid
 * since `seen` (a Map) was recorded, failures first. Updates `seen`. New files
 * are skipped: their selection announced them.
 *
 * `labels`: `uploaded` / `uploadedPlural` (`:files`, `:count`) and
 * `uploadFailed` (`:file`), placeholders left in.
 */
export function uploadResultsMessage(seen, files, labels) {
    const uploaded = [];
    const failed = [];
    const next = new Map();
    const keys = uploadKeysOf(files);

    files.forEach((file, index) => {
        const fileKeys = keys[index];
        const now = uploadStateOf(file);
        const quoted = `'${file.name ?? ''}'`;
        const before = fileKeys.map((key) => seen.get(key)).find(Boolean);
        const change = uploadChange(before, now);

        if (change === 'failed') {
            failed.push(
                [(labels.uploadFailed || '').replace(':file', () => quoted), file.error ? String(file.error).replace(/[\s.]+$/, '') : '']
                    .filter(Boolean)
                    .join('. '),
            );
        } else if (change === 'uploaded') {
            uploaded.push(quoted);
        }

        fileKeys.forEach((key) => next.set(key, now));
    });

    seen.clear();
    next.forEach((state, key) => seen.set(key, state));

    if (uploaded.length) {
        const one = labels.uploaded || '';
        const other = labels.uploadedPlural || one;
        failed.push((uploaded.length === 1 ? one : other).replace(':files', () => uploaded.join(', ')).replace(':count', String(uploaded.length)));
    }

    return failed.join('. ') || undefined;
}
