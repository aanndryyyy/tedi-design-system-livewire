An `*tediFileDropzoneFile` template replaces the built-in attachment row. It
receives each file along with `remove`, `removeLabel` and `removeIcon`, so a
custom row can carry the same remove control as the built-in one while
composing anything `tedi-attachment` supports — a leading icon, a progress
bar, per-file feedback, extra actions.

Ordering stays with the dropzone: rejected files lead the list whichever
template renders them.

<!--
In this package the template is the `file-template` callable, and `remove`
arrives as `removeAttributes` to spread on the control — see the story source.
-->
