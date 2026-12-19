{{--
    TEDI Top Nav Item.
    Port of angular/src/tedi/components/layout/top-nav/top-nav-item/top-nav-item.component.ts
    and its row in top-nav.component.html (Angular 11.0.0). See
    `tedi:top-nav` for the whole family.

    An `<li class="tedi-top-nav__item">` holding one control, chosen as
    Angular chooses it:
    * an item with a submenu is a `<button>` that opens it, whatever `href`
      says (`aria-expanded`, `aria-controls` while open, `aria-current="true"`
      when selected);
    * otherwise, with `href`, a link (`target`, `rel`, `aria-current="page"`
      when selected);
    * otherwise a `<button>` (`aria-current="true"` when selected).

    Angular knows an item has a submenu by its group children; here `key`
    implies it (it pairs the button with its panel), as does a `submenu` slot.
    `has-submenu` forces it either way.

    The control holds the `start` slot (upstream's `tediTopNavItemStart`), the
    `icon-left` icon, the label (the default slot, plus "Opens in new tab" for
    screen readers on a `target="_blank"` link), the `icon-right` icon, the
    chevron of a submenu item and the `end` slot (`tediTopNavItemEnd`, e.g. a
    tag or a status badge). Icons are 18px with `color="inherit"`, as upstream.

    `tedi-top-nav__link--selected` is upstream's `open || selected` for a
    submenu button, `selected` otherwise; the open half and the chevron's
    `--open` are Alpine bindings on the nav's `openKey`, after
    `$attributes->class()` (CONVENTIONS.md §4). The server renders an item
    open when the nav's `open-key` names it. `tedi-top-nav__item--has-inline-submenu`
    is on the `<li>` while a content-width submenu is open, as upstream.

    The consumer's attributes go on the control (React's `className` does the
    same; Angular has no host attributes to pass on), so `x-on:click` /
    `wire:click` there stand in for upstream's `clicked` output.

    CLASSES WITH NO RULE (CONVENTIONS.md §4): upstream's `tedi-top-nav__label`
    on the label's span is dropped; the vendored SCSS does not style it. The
    span stays, so the label and its screen-reader note are one flex item.

    REACT-ONLY: `disabled` (React's TopNav.Item; Angular has none) — a link
    loses its `href` and gets `aria-disabled`, a button gets `disabled`.
    `is-active` is kept as React's name for `selected`.
--}}
@props([
    /** Pairs a submenu item with its panel; implies a submenu. */
    'key' => null,
    /** URL of a plain link. Not used when the item has a submenu. */
    'href' => null,
    /** Where the link opens, e.g. `_blank` for a new tab. */
    'target' => null,
    /** The link's `rel`; with `target="_blank"` it defaults to `noopener noreferrer`. */
    'rel' => null,
    /** Material Symbols name of the icon before the label. */
    'iconLeft' => null,
    /** Material Symbols name of the icon after the label, e.g. `arrow_outward` for an external link. */
    'iconRight' => null,
    /** Marks the item as the current page or section; an item with a submenu starts open. */
    'selected' => false,
    /** React's name for `selected`. */
    'isActive' => false,
    /** Whether the item owns a submenu. Null: when it has a `key` or a `submenu` slot. */
    'hasSubmenu' => null,
    /** React-only: disables the item. */
    'disabled' => false,
])

@aware([
    /** Matches tedi:top-nav's default. */
    'submenuFit' => 'full',
    /** Matches tedi:top-nav's default. */
    'panelId' => 'top-nav-submenu',
    /** Matches tedi:top-nav's default. */
    'openKey' => null,
])

@php
    $selected = (bool) $selected || (bool) $isActive;
    $hasSubmenu = $hasSubmenu ?? ($key !== null || isset($submenu));
    $key = $hasSubmenu ? ($key ?? \Tedi\Livewire\Tedi::id('item')) : $key;
    $jsKey = \Illuminate\Support\Js::from((string) $key);
    $panelKey = $panelId.'-'.$key;
    $isInline = $submenuFit === 'content' && $hasSubmenu && isset($submenu);

    // openItem(): the server's half of the open state. The nav's `open-key`
    // when given, else the selected item itself (upstream opens it).
    $open = $hasSubmenu && ($openKey !== null ? (string) $openKey === (string) $key : $selected);

    // Our click handler and a consumer's `x-on:click` / `@click` both run:
    // one attribute bag keeps one value per key (as file-upload.blade.php).
    $consumerClick = implode('; ', array_filter([$attributes->get('x-on:click'), $attributes->get('@click')]));
    $attributes = $attributes->except(['x-on:click', '@click']);
    $onClick = fn (string $own) => implode('; ', array_filter([$own, $consumerClick]));

    $opensNewTab = ! $hasSubmenu && $target === '_blank' && filled($href) && ! $disabled;
    $resolvedRel = $rel ?? ($target === '_blank' ? 'noopener noreferrer' : null);
@endphp

@php ob_start(); @endphp
{{ $start ?? '' }}
@if (filled($iconLeft))
    <tedi:icon :name="$iconLeft" class="tedi-top-nav__icon" :size="18" color="inherit" />
@endif
<span>{{ $slot }}@if ($opensNewTab)<span class="sr-only">{{ __('tedi::tedi.anchor.new-tab') }}</span>@endif</span>
@if (filled($iconRight))
    <tedi:icon :name="$iconRight" class="tedi-top-nav__icon" :size="18" color="inherit" />
@endif
@if ($hasSubmenu)
    <tedi:icon
        name="keyboard_arrow_down"
        :size="18"
        color="inherit"
        @class(['tedi-top-nav__icon', 'tedi-top-nav__chevron', 'tedi-top-nav__chevron--open' => $open])
        x-bind:class="{ 'tedi-top-nav__chevron--open': isOpen({{ $jsKey }}) }"
    />
@endif
{{ $end ?? '' }}
@php $content = trim(ob_get_clean()); @endphp

<li
    @class(['tedi-top-nav__item', 'tedi-top-nav__item--has-inline-submenu' => $isInline && $open])
    @if ($isInline) x-bind:class="{ 'tedi-top-nav__item--has-inline-submenu': isOpen({{ $jsKey }}) }" @endif
>
    @if ($hasSubmenu)
        <button
            type="button"
            {{ $attributes->class([
                'tedi-top-nav__link',
                'tedi-top-nav__link--selected' => $open || $selected,
            ])->merge(array_filter([
                'aria-expanded' => $open ? 'true' : 'false',
                'aria-controls' => $open ? $panelKey : null,
                'aria-current' => $selected ? 'true' : null,
            ])) }}
            @disabled($disabled)
            data-top-nav-key="{{ $key }}"
            @if ($selected) data-top-nav-selected @endif
            x-bind:class="{ 'tedi-top-nav__link--selected': isOpen({{ $jsKey }}) || {{ $selected ? 'true' : 'false' }} }"
            x-bind:aria-expanded="isOpen({{ $jsKey }}).toString()"
            x-bind:aria-controls="isOpen({{ $jsKey }}) ? {{ \Illuminate\Support\Js::from($panelKey) }} : null"
            x-on:click="{{ $onClick('toggleSubmenu('.$jsKey.')') }}"
        >{!! $content !!}</button>
    @elseif (filled($href))
        <a
            {{ $attributes->class([
                'tedi-top-nav__link',
                'tedi-top-nav__link--selected' => $selected,
            ])->merge(array_filter([
                'href' => $disabled ? null : $href,
                'target' => $target,
                'rel' => $resolvedRel,
                'aria-current' => $selected ? 'page' : null,
                'aria-disabled' => $disabled ? 'true' : null,
            ])) }}
            x-on:click="{{ $onClick('follow()') }}"
        >{!! $content !!}</a>
    @else
        <button
            type="button"
            {{ $attributes->class([
                'tedi-top-nav__link',
                'tedi-top-nav__link--selected' => $selected,
            ])->merge(array_filter([
                'aria-current' => $selected ? 'true' : null,
            ])) }}
            @disabled($disabled)
            @if ($consumerClick !== '') x-on:click="{{ $consumerClick }}" @endif
        >{!! $content !!}</button>
    @endif

    @if ($isInline)
        <div
            id="{{ $panelKey }}"
            class="tedi-top-nav__submenu tedi-top-nav__submenu--inline"
            data-top-nav-panel="{{ $key }}"
            x-show="isOpen({{ $jsKey }})"
            @unless ($open) x-cloak @endunless
        >
            <div class="tedi-top-nav__submenu-inner">
                {{ $submenu }}
            </div>
        </div>
    @endif
</li>
