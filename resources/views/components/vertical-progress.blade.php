{{--
    TEDI Vertical Progress.
    Port of react/src/community/components/vertical-progress/vertical-progress.tsx
    (CONVENTIONS.md §13).

    The steps of a multi-step form, one `tedi:vertical-progress-item` each,
    stacked 0.5em apart. Upstream recommends a `tedi:table-of-contents` beside
    it. How the user moves between steps is the application's logic, for
    example freely back and forth, or forward only once the current step is
    completed.

    Upstream's `onItemOpen(index)` callback is the bubbling `tedi:item-open`
    DOM event the items' edit buttons dispatch, with `{ index }` in its detail;
    listen here with `x-on:tedi:item-open` (see the item's header). The
    listener needs an Alpine scope: a Livewire component, or an `x-data`
    ancestor or `x-data` on this tag.

    The root is upstream's `VerticalSpacing size={0.5}`: `tedi:vertical-spacing`
    plus React's `role="presentation"`.
--}}
<tedi:vertical-spacing :size="0.5" role="presentation" {{ $attributes }}>
    {{ $slot }}
</tedi:vertical-spacing>
