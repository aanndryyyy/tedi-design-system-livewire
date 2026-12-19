{{--
    TEDI Map Button.
    Port of `MapButton` in
    react/src/community/components/map-components/map-button/map-button.tsx
    (CONVENTIONS.md §13; React's community tree).

    The square control-bar button of the map family: an optional icon above a
    one-line label, in two sizes, with selected, loading and dropdown states.

    MARKUP is upstream's `<Button noStyle>`: a `<button type="button">` with
    `tedi-btn--no-style tedi-map-button tedi-map-button--<size>` and, as they apply,
    `--selected`, `--dropdown`, `--is-active`, `--is-hovered`, `--underline`,
    then `class`, then core's `no-print` (React's Button adds
    it). It holds the icon (`tedi:icon`, class `tedi-map-button__icon`) or,
    while loading, a spinner with that class, then the label: a
    `tedi-map-button__text` div, or with `hide-label` a `sr-only` span, so
    the label stays the accessible name.

    The class list starts with `tedi-btn--no-style`, React's Button class for
    `noStyle`. React's button module is not loaded here, so its one rule (a
    button reset) is restated under that name in no-style.composition.scss.

    Loading (React 22, #1110): `aria-disabled="true"` on the button, which
    stays focusable and keeps its name; it is described by a visually hidden
    `button.loading` text ("Loading", aria-hidden so it stays out of the name)
    after any `aria-describedby` of the consumer's. The click and a
    middle-click (`auxclick`) are swallowed in the capture phase (upstream's
    Button blocks activation while loading), through an `x-data` of its own
    unless the consumer wrote one. The spinner is a decorative `tedi:spinner`,
    size 16 in the small button and 18 in the default one, as upstream.
    Not ported: the assertive announcement when the focused button switches
    into loading (React's AccessibilityProvider). React's
    `tedi-btn__loading-description` class lives in its button module, which
    is not loaded here, so the text carries core's `sr-only` instead.

    TOOLTIP. With `hide-label` and a tooltip text (`tooltip-content`, default
    the label), the button is wrapped in `tedi:tooltip` placed right, as
    upstream, opening on hover and focus (a click does not toggle it, as
    React's tooltip). `tooltip-content=""` turns it off (CONVENTIONS.md §3's
    empty-string escape hatch). Not with `dropdown-items`, as upstream.

    DROPDOWN. With `dropdown-items` (upstream's MapDropdownItem[]:
    `children`, `isActive`, `isDisabled`, plus `attributes` for the item
    button — see `tedi:map-dropdown`), the button is a map-dropdown trigger
    placed `right-start`: `role="combobox"`, `aria-haspopup="listbox"`,
    `aria-expanded`, and it shows `--selected` while the list is open
    (upstream: `selected || isDropdownOpen`). It does not use
    `tedi:map-dropdown`'s wrapper: the button itself is the Alpine root
    (`tediMapDropdown`) and the list sits in a `<template x-teleport="body">`
    inside it, so the button stays one element in a map button group's
    `:first-child` / `:last-child` rules. `show-dropdown-indicator` draws the
    corner arrow without a dropdown.

    A `hide-label` button with its tooltip is wrapped in `<tedi-tooltip>`, so
    inside a map button group it is not a plain child of the strip and does
    not get the strip's corners and dividers (README).

    IN A GROUP (`tedi:map-button-group`) the button also gets
    `tedi-button-group__item` and `--active` (`is-active`), what upstream's
    ButtonGroup `cloneElement`s onto it.

    CSS Modules drop a class the module has no rule for, so upstream's source
    names two classes the rendered DOM never carries,
    `tedi-map-button--loading` and `tedi-button-group__item--disabled`. They
    are not emitted here either.

    Every other attribute (`id`, `disabled`, `wire:click`, `aria-*`, …) goes
    on the button, as upstream's `...rest`.
--}}
@props([
    /** default|small */
    'size' => 'default',
    /** Material Symbols name of the icon above the label; replaced by a spinner while loading. */
    'icon' => null,
    /** Icon size; default 18, or 24 in the small button. */
    'iconSize' => null,
    /** Selected state, for toggles and filters. */
    'selected' => false,
    /** Hide the label visually; it stays the accessible name (and the tooltip text). */
    'hideLabel' => false,
    /** Tooltip text shown with `hide-label`. Default: the label. `''` turns the tooltip off. */
    'tooltipContent' => null,
    /** Upstream's MapDropdownItem[]; makes the button a dropdown trigger. */
    'dropdownItems' => null,
    /** Draw the dropdown corner arrow without a dropdown. */
    'showDropdownIndicator' => false,
    /** Forced active (pressed) look. */
    'isActive' => false,
    /** Forced hover look. */
    'isHovered' => false,
    /** Underline the label. */
    'underline' => false,
    /** Loading: spinner instead of the icon, aria-disabled, described as loading, clicks ignored. */
    'isLoading' => false,
])

@php
    $size = $size === 'small' ? 'small' : 'default';
    $hasDropdown = is_array($dropdownItems) && $dropdownItems !== [];
    $inGroup = (bool) $__env->getConsumableComponentData('mapButtonGroup', false);
    $resolvedIconSize = $iconSize ?? ($size === 'small' ? 24 : 18);
    $tooltip = $tooltipContent ?? $slot;
    $hasTooltip = $hideLabel && ! $hasDropdown && trim((string) $tooltip) !== '';
    $listId = $hasDropdown ? \Tedi\Livewire\Tedi::id('tedi-map-dropdown') : null;

    // React 22 (#1110): a loading button is described by the loading label.
    $loadingDescriptionId = $isLoading ? \Tedi\Livewire\Tedi::id('tedi-map-button-loading') : null;
    $describedBy = array_values(array_unique(array_filter(array_merge(
        preg_split('/\s+/', (string) $attributes->get('aria-describedby', '')),
        [$loadingDescriptionId],
    ))));

    $buttonAttributes = $attributes->except('aria-describedby')->class([
        'tedi-btn--no-style',
        'tedi-map-button',
        'tedi-map-button--'.$size,
        'tedi-map-button--selected' => (bool) $selected,
        'tedi-map-button--dropdown' => $hasDropdown || $showDropdownIndicator,
        'tedi-map-button--is-active' => (bool) $isActive,
        'tedi-map-button--is-hovered' => (bool) $isHovered,
        'tedi-map-button--underline' => (bool) $underline,
        'tedi-button-group__item' => $inGroup,
        'tedi-button-group__item--active' => $inGroup && $isActive,
        'no-print',
    ])->merge(array_filter([
        'type' => 'button',
        'aria-disabled' => $isLoading ? 'true' : null,
        'aria-describedby' => $describedBy !== [] ? implode(' ', $describedBy) : null,
    ]));
@endphp

@php ob_start(); @endphp
@if ($isLoading)
    <tedi:spinner
        :size="$size === 'small' ? 16 : 18"
        class="tedi-map-button__icon"
    />
@elseif ($icon)
    <tedi:icon :name="$icon" :size="$resolvedIconSize" class="tedi-map-button__icon" />
@endif
@if ($hideLabel)
    <span class="sr-only">{{ $slot }}</span>
@else
    <div class="tedi-map-button__text">{{ $slot }}</div>
@endif
@if ($isLoading)
    <span id="{{ $loadingDescriptionId }}" aria-hidden="true" class="sr-only">{{ __('tedi::tedi.button.loading') }}</span>
@endif
@php
    $content = new \Illuminate\Support\HtmlString(ob_get_clean());
    // Upstream's Button drops onClick while loading: swallow the click before
    // any other listener on the button (wire:click, x-on:click) sees it.
    $swallowClick = '$event.stopImmediatePropagation(); $event.preventDefault()';
@endphp

@if ($hasTooltip)
    <tedi:tooltip position="right" open-with="hover">
        <tedi:tooltip-trigger>
            <button {{ $buttonAttributes }} @if ($isLoading) @unless ($attributes->has('x-data')) x-data @endunless x-on:click.capture="{{ $swallowClick }}" x-on:auxclick.capture="{{ $swallowClick }}" @endif>{{ $content }}</button>
        </tedi:tooltip-trigger>
        <tedi:tooltip-content>{{ $tooltip }}</tedi:tooltip-content>
    </tedi:tooltip>
@elseif ($hasDropdown)
    <button
        {{ $buttonAttributes->merge([
            'tabindex' => '0',
            'role' => 'combobox',
            'aria-haspopup' => 'listbox',
            'aria-expanded' => 'false',
        ]) }}
        x-data="tediMapDropdown(@js(['placement' => 'right-start']))"
        x-ref="trigger"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        x-bind:aria-controls="open ? @js($listId) : null"
        x-bind:class="{ 'tedi-map-button--selected': open || {{ $selected ? 'true' : 'false' }} }"
        @if ($isLoading) x-on:click.capture="{{ $swallowClick }}" x-on:auxclick.capture="{{ $swallowClick }}" @endif
        x-on:click="triggerClick()"
        x-on:keydown="triggerKeydown($event)"
    >{{ $content }}<template x-teleport="body"><tedi:map-dropdown-panel :items="$dropdownItems" placement="right-start" :id="$listId" /></template></button>
@else
    <button {{ $buttonAttributes }} @if ($isLoading) @unless ($attributes->has('x-data')) x-data @endunless x-on:click.capture="{{ $swallowClick }}" x-on:auxclick.capture="{{ $swallowClick }}" @endif>{{ $content }}</button>
@endif
