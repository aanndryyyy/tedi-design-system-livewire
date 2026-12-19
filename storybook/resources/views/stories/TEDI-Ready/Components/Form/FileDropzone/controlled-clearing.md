<!--
Upstream's description is about Angular's two-way `[(files)]` binding ("bind
`files` two-way … to control the file list from the parent component"). Here
`:files` re-renders on every request, so per CONTRACT.md §6 it is replaced
with a note.
-->
The list is a Livewire property rendered through `:files`: `wire:model`
uploads what the dropzone accepts, and the row remove buttons and "Clear
files" change the property, so the dropzone follows whichever side changes
it. Emptying the list from outside also clears the dropzone's own state.

The round trip needs the host app's `web` middleware, as the FileUpload
"Controlled clearing" story explains: it works in the deployed Storybook, not
in the local `:6006` dev server.
