// File selection — the pure helpers `tedi:file-upload` and `tedi:file-dropzone`
// share. No Alpine state and no DOM writes beyond `setInputFiles()`.
//
// Upstream keeps a private copy of each in file-upload.component.ts and
// file-dropzone.component.ts; the two are line-for-line alike (accept
// matching, the rejection summary, the count-worded messages), so the port
// keeps one.

/**
 * Upstream's private ADD_ANNOUNCE_DELAY: closing the file dialog leaves the
 * screen reader busy, and a message inserted during it is dropped.
 */
export const ADD_ANNOUNCE_DELAY = 300;

/**
 * Upstream's `fileIdentity`: name alone collides across devices, so size and
 * mtime join it.
 */
export const fileIdentity = (file) => `${file.name}:${file.size}:${file.lastModified}`;

/**
 * The dropzone's `fileIdentity` also prefixes the folder path, which keeps two
 * same-named files of one folder upload apart.
 */
export const fileIdentityWithPath = (file) => `${file.webkitRelativePath ?? ''}:${fileIdentity(file)}`;

/** Upstream's translate() with a `count` compared as a string: "1" or not. */
export const counted = (one, other, count) => (String(count) === '1' ? one : other || one) || '';

/** A count-worded message with its `:files` and `:count` placeholders filled. */
export const formatCounted = (one, other, files, count) =>
    counted(one, other, count).replace(':files', files).replace(':count', String(count));

/** Upstream's `acceptTokens`: trimmed, lower-cased, empties dropped. */
export const acceptTokens = (accept) =>
    (accept || '')
        .split(',')
        .map((token) => token.trim().toLowerCase())
        .filter(Boolean);

/**
 * `isAcceptedType()` + `isAcceptedSize()`: every rule the file breaks, not
 * just the first. The type check mirrors how the browser reads `accept`, so a
 * dropped file is held to the same rule as a picked one; an extension matches
 * as a suffix, so `.tar.gz` accepts `backup.tar.gz` (Angular 10.0.0).
 */
export function rejectionReasons(file, tokens, maxSize) {
    const reasons = [];

    if (tokens.length) {
        const name = file.name.toLowerCase();
        const mimeType = (file.type || '').toLowerCase();
        const ok = tokens.some((token) => {
            if (token.startsWith('.')) return name.endsWith(token);
            if (token.endsWith('/*')) return !!mimeType && mimeType.startsWith(token.slice(0, -1));

            return token === mimeType;
        });
        if (!ok) reasons.push('extension');
    }

    if (maxSize != null && file.size > maxSize) reasons.push('size');

    return reasons;
}

/**
 * Runs the consumer's `validator` JavaScript expression with Alpine, in the
 * component's scope with `file` in scope; a function result is called with the
 * file. Returns the rejection message, or undefined.
 */
export function runValidator(root, validator, file, component) {
    const Alpine = window.Alpine;
    if (!validator || !Alpine || typeof Alpine.evaluate !== 'function') return undefined;

    try {
        const result = Alpine.evaluate(root, validator, { scope: { file }, params: [file] });

        return typeof result === 'string' && result ? result : undefined;
    } catch (error) {
        console.error(`${component} validator failed`, error);

        return undefined;
    }
}

/**
 * `rejectionSummary()`: one message for every rejection — built-in reasons
 * first, grouped by reason, then each validator message followed by the files
 * it refused. `labels` carries `extensionRejected`, `sizeRejected` and their
 * `…Plural` forms.
 */
export function rejectionSummary(rejections, labels) {
    const builtIn = { extension: [], size: [] };
    const custom = new Map();

    for (const { name, reasons, message } of rejections) {
        const quoted = `'${name}'`;
        reasons.forEach((reason) => builtIn[reason].push(quoted));
        if (message) custom.set(message, [...(custom.get(message) || []), quoted]);
    }

    const parts = [
        ...Object.entries(builtIn)
            .filter(([, names]) => names.length)
            .map(([reason, names]) =>
                formatCounted(labels[`${reason}Rejected`], labels[`${reason}RejectedPlural`], names.join(', '), names.length),
            ),
        ...Array.from(custom, ([message, names]) => `${message.replace(/[\s.]+$/, '')}: ${names.join(', ')}`),
    ];

    return parts.join('. ') || null;
}

/** Writes `files` into a file input through a DataTransfer. */
export function setInputFiles(input, files) {
    if (!input) return;

    try {
        const transfer = new DataTransfer();
        files.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
    } catch (error) {
        // No DataTransfer constructor (very old Safari): leave the input.
    }
}
