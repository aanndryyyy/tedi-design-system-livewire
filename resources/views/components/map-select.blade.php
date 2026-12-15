{{--
    TEDI Map Select.
    Port of `MapSelect` in
    react/src/community/components/map-components/map-select/map-select.tsx
    (CONVENTIONS.md §13; React's community tree). Named `map-select`, as
    upstream; `tedi:select` is the TEDI-Ready one.

    Upstream is React's `Select` with two extra classes, which force the
    form-input colours on the control and the selected value with
    `!important` ("will be fixed in tedi-select, this override is for the
    dark-mode"). Here it is `tedi:select` — every prop and the slot are passed
    through — with `tedi-map-select__control-wrapper` on the control. The port's
    select is a native `<select>` (see select.blade.php), which is both the
    control and the place the selected value is drawn, so the second class,
    `tedi-map-select__single-value`, has no element to go on: the control rule
    already sets the same text colour.

    Upstream ships no story for it.
--}}
<tedi:select {{ $attributes->class(['tedi-map-select__control-wrapper']) }} />
