{{--
    TEDI Table Card Actions.
    Port of angular/src/tedi/components/content/table-card/table-card-actions/table-card-actions.component.{ts,html}

    The footer of a `tedi:table-card` or a `tedi:table-card-group`. You do
    not write this tag yourself: put the buttons in the card's or the group's
    `actions` slot, and that component renders them in this footer. Angular
    has no inputs here and reads everything from the enclosing card or group
    (`inject()`), so the three props below are how the card and the group hand
    over the same values; they are set for you.

    Text buttons share the width and wrap; icon-only buttons keep their
    circular size (the vendored SCSS, keyed on `tedi-button--icon-only`).
--}}
@props([
    /** Set by the card / group: its resolved padding. The footer keeps its horizontal sides, with 0.5rem vertical. */
    'padding' => 1,
    /** Set by a group: drops the top border, the footer belongs to the group. */
    'inGroup' => false,
    /** Set by a group: the group's background color. */
    'backgroundColor' => 'primary',
])

@use('Tedi\Livewire\View\TableCardRows')
@php
    // resolvedPadding()
    $sides = TableCardRows::paddingSides($padding);
    $resolvedPadding = ['top' => 0.5, 'right' => $sides['right'], 'bottom' => 0.5, 'left' => $sides['left']];
@endphp

<tedi-table-card-actions {{ $attributes->class([
    'tedi-table-card-actions',
    'tedi-table-card-actions--in-group' => (bool) $inGroup,
]) }}>
    <tedi:card-content class="tedi-table-card-actions__content" :background-color="$backgroundColor" :padding="$resolvedPadding">
        {{ $slot }}
    </tedi:card-content>
</tedi-table-card-actions>
