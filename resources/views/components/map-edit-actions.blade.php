{{--
    TEDI Map Edit Actions.
    Port of `EditingActions` in
    react/src/community/components/map-components/edit-actions/editing-actions.tsx
    (CONVENTIONS.md §13; React's community tree). The tag is the upstream
    directory's name with the map family's `map-` prefix (CONVENTIONS.md §13.8).

    A floating bar of map editing actions: a white rounded box with a shadow,
    whose direct children are divided by a thin rule. From `md` down it
    spans the width and drops the dividers. MARKUP is upstream's: one
    `tedi-editing-actions` div around the slot; `class` and other attributes
    are added to it (upstream takes only `children`).

    Upstream ships no story for it.
--}}
<div {{ $attributes->class(['tedi-editing-actions']) }}>{{ $slot }}</div>
