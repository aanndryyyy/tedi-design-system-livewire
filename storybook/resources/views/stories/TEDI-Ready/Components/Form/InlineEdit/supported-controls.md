Use InlineEdit with these TEDI controls:

- Text: `tedi:text-field`, `tedi:textarea`, `tedi:search`
- Numeric: `tedi:number-field`, `tedi:slider`
- Choice: `tedi:select` (single or multiple), `tedi:checkbox-group`, `tedi:radio-group`
- Date and time: `tedi:date-field`, `tedi:time-field`, `tedi:time-picker`
- Boolean: `tedi:toggle`

Each editor keeps its own value binding. Bind `display-value` to the same
source, formatting it for the read view, and give the editor its own
accessible label. The InlineEdit label names only the read trigger.

The examples below show date, number and multiline editors. For file
management, use `tedi:file-upload` or `tedi:file-dropzone` separately;
for checkbox and radio choices, use the group components listed above.
