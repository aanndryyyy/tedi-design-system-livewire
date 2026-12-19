{{--
    TEDI Top Nav Subitem.
    Port of angular/src/tedi/components/layout/top-nav/top-nav-subitem/top-nav-subitem.component.ts
    and its row in top-nav.component.html (Angular 11.0.0).

    A link inside a `tedi:top-nav-group`: an `<li class="tedi-top-nav__subitem">`
    holding an `<a>` with `href` (`target`, `rel`, `aria-current="page"` when
    selected, "Opens in new tab" for screen readers on a `target="_blank"`
    link), or a `<button>` without one (`aria-current="true"` when selected).

    A click closes the submenu and, when focus was in it, returns focus to the
    submenu's button (upstream's `activateSubitem()`, `tediTopNav`); a
    consumer `x-on:click` / `wire:click` runs as well and stands in for
    upstream's `clicked` output.

    REACT-ONLY: `as` picks the element (React's polymorphic `as`); `is-active`
    is React's name for `selected`.
--}}
@props([
    /** URL of a plain link. Without it the subitem is a button. */
    'href' => null,
    /** Where the link opens, e.g. `_blank` for a new tab. */
    'target' => null,
    /** The link's `rel`; with `target="_blank"` it defaults to `noopener noreferrer`. */
    'rel' => null,
    /** Marks the link as the current page. */
    'selected' => false,
    /** React's name for `selected`. */
    'isActive' => false,
    /** React-only: the element to render. Null: `a` with `href`, else `button`. */
    'as' => null,
])

@php
    $selected = (bool) $selected || (bool) $isActive;
    $tag = $as ?? (filled($href) ? 'a' : 'button');
    $isLink = $tag === 'a';
    $consumerClick = implode('; ', array_filter([$attributes->get('x-on:click'), $attributes->get('@click')]));
@endphp

<li class="tedi-top-nav__subitem">
    <{{ $tag }}
        {{ $attributes->except(['x-on:click', '@click'])->class([
            'tedi-top-nav__subitem-link',
            'tedi-top-nav__subitem-link--selected' => $selected,
        ])->merge(array_filter([
            'type' => $tag === 'button' ? 'button' : null,
            'href' => filled($href) ? $href : null,
            'target' => $target,
            'rel' => $rel ?? ($target === '_blank' ? 'noopener noreferrer' : null),
            'aria-current' => $selected ? ($isLink ? 'page' : 'true') : null,
        ])) }}
        x-on:click="{{ implode('; ', array_filter(['activateSubitem()', $consumerClick])) }}"
    >{{ $slot }}@if ($target === '_blank' && filled($href))<span class="sr-only">{{ __('tedi::tedi.anchor.new-tab') }}</span>@endif</{{ $tag }}>
</li>
