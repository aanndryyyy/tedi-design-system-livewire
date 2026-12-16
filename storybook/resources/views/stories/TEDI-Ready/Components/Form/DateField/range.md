`mode='range'` builds a `{ from, to }` value across two clicks. It combines with the same constraint inputs as single mode (`minDate`/`maxDate`, `disablePast`) and with `numberOfMonths` for a multi-month view. All fields honour the shared controls (e.g. set `modal` to open them in a modal).

> `disablePast` is matcher machinery with no server-side analogue; this port passes `min-date` (today) instead, which is the same `{ before: today }` rule. `minDate` / `maxDate` are ported. The modal variant is not ported, so `modal` is not a control here.
