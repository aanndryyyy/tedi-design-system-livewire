<!--
Upstream's description documents the Angular form value (rejected files kept
in it, marked `isValid: false`, and a bound control failing while one is
listed), which this package does not have, so per CONTRACT.md §6 it is
replaced with a note.
-->
The list is server state: render rejected entries back with
`'isValid' => false` and their `error`, and they lead the list whatever order
they arrive in. Files the dropzone rejects itself are listed the same way but
never uploaded. Still validate on the server before you keep the files.
