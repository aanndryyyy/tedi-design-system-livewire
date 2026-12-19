{{--
    TEDI Top Nav Submenu panel (the full-width fit).
    Blade-only piece of angular/src/tedi/components/layout/top-nav/top-nav.component.html
    (Angular 11.0.0): the `submenuFit === "full"` panel Angular renders after
    the bar for the open item, from that item's groups.

    Blade cannot move a descendant's slot (CONVENTIONS.md §5/§13.5), so the
    groups are written where Angular RENDERS them: in `tedi:top-nav`'s
    `submenu` slot, one panel per submenu item, each naming its item's `key`
    in `for`. The markup, classes and the inner max-width are upstream's; the
    difference is N panels in the document instead of the open one, which §8
    wants anyway, each `x-show`n on the nav's open key.

    The content-width fit renders inside its item instead; see
    `tedi:top-nav-item`'s `submenu` slot.
--}}
@props([
    /** The `key` of the item this panel belongs to. */
    'for' => null,
])

@aware([
    /** Matches tedi:top-nav's default. */
    'panelId' => 'top-nav-submenu',
    /** Matches tedi:top-nav's default. */
    'maxWidth' => 'xxl',
    /** Matches tedi:top-nav's default. */
    'openKey' => null,
])

@php
    $resolvedMaxWidth = \Tedi\Livewire\Tedi::maxWidth($maxWidth);
    $open = $openKey !== null && (string) $openKey === (string) $for;
@endphp

<div
    id="{{ $panelId }}-{{ $for }}"
    {{ $attributes->class(['tedi-top-nav__submenu']) }}
    data-top-nav-panel="{{ $for }}"
    x-show="isOpen({{ \Illuminate\Support\Js::from((string) $for) }})"
    @unless ($open) x-cloak @endunless
>
    <div class="tedi-top-nav__submenu-inner" @style(['max-width: '.$resolvedMaxWidth => $resolvedMaxWidth !== null])>
        {{ $slot }}
    </div>
</div>
