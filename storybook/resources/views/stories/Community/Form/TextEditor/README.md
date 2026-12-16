<a href="https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.77.99?node-id=9938-87562&m=dev" target="_blank">Figma ↗</a>

Rich text editor built on <a href="https://github.com/KillerCodeMonkey/ngx-quill" target="_blank">ngx-quill ↗</a>.

*In this package:* the editor is <a href="https://quilljs.com" target="_blank">Quill 2 ↗</a> itself, and it
ships with the package as `dist/tedi-text-editor.js` and `dist/tedi-text-editor.css`. Both are published
with the other assets and loaded by `tedi.js` the first time an editor initialises, so there is nothing to
install or import. Bind the value with `wire:model` or `x-model` on the component.

`<label for>` cannot name the editor: Quill's editing area is a
`contenteditable` div, and only form elements are labelable. Point
`ariaLabelledby` at the label instead, or set `ariaLabel`.

<!--
Ported from community/text-editor/text-editor.stories.ts. Upstream's install
paragraph (install ngx-quill and quill yourself, forward quill.core.css and
quill.snow.css from your global styles) does not apply to this package and is
replaced by the "In this package" note above; see the README's "Angular stories
with no Blade equivalent" table.
-->
