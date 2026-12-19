{{--
    TEDI Top Nav Group.
    Port of angular/src/tedi/components/layout/top-nav/top-nav-group/top-nav-group.component.ts
    and its column in top-nav.component.html (Angular 11.0.0).

    One column of a submenu: an optional title, then a list of
    `tedi:top-nav-subitem`s labelled by it. Without `title` the group is a
    plain list, and `icon` goes with the title.

    The title is a `<p>` with a generated id, as upstream. REACT-ONLY:
    `heading-level` (h2–h6) renders it as that heading instead, for a page
    whose outline needs one; the class is the same, so it looks the same.
--}}
@props([
    /** Title above the links; without it the group is a plain list. */
    'title' => null,
    /** Material Symbols name of the icon before the title. */
    'icon' => null,
    /** React-only: h2|h3|h4|h5|h6 renders the title as that heading. Null: a `<p>`. */
    'headingLevel' => null,
])

@php
    $titleTag = in_array($headingLevel, ['h2', 'h3', 'h4', 'h5', 'h6'], true) ? $headingLevel : 'p';
    $titleId = filled($title) ? \Tedi\Livewire\Tedi::id('tedi-top-nav-group-title') : null;
@endphp

<div {{ $attributes->class(['tedi-top-nav__group']) }}>
    @if (filled($title))
        <{{ $titleTag }} class="tedi-top-nav__group-title" id="{{ $titleId }}">
            @if (filled($icon))
                <tedi:icon :name="$icon" class="tedi-top-nav__group-icon" :size="18" color="inherit" />
            @endif
            {{ $title }}
        </{{ $titleTag }}>
    @endif

    <ul class="tedi-top-nav__group-list" @if ($titleId) aria-labelledby="{{ $titleId }}" @endif>
        {{ $slot }}
    </ul>
</div>
