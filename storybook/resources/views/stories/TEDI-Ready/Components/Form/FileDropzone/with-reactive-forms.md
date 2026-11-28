<!--
Upstream's description documents Angular reactive forms (`FormControl`,
`Validators.required`, the `rejectedFiles` error, touched / dirty), which this
package does not have, so per CONTRACT.md §6 it is replaced with a note.
-->
The Livewire equivalent of a bound form control: `wire:model` uploads what the
dropzone accepts, and the component validates it on the server (`required`,
`extensions:pdf,txt`, `max:1024`). With `keep-rejected-files`, files the
dropzone rejects itself stay listed as invalid but are never uploaded.

The round trip needs the host app's `web` middleware, as the FileUpload
"With Reactive Forms" story explains: it works in the deployed Storybook, not
in the local `:6006` dev server.
