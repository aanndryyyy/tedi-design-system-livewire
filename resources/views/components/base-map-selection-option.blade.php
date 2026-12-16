{{--
    TEDI Base Map Selection option.
    Port of `BaseMapOption` (`BaseMapSelection.Option`) in
    react/src/community/components/map-components/base-map-selection/base-map-option.tsx
    (CONVENTIONS.md §13; a subcomponent appends to its parent's tag, §13.8).

    One selectable base map: a thumbnail card with its title, in three looks
    (`type`): `selection` (thumbnail, title below; the default), `button`
    (square thumbnail, title overlaid) and `historical` (wide, title on a
    band). Used inside `tedi:base-map-selection`'s popover, or on its own
    (upstream's carousel story).

    MARKUP is upstream's `<Button noStyle>`: a `<button type="button">` with
    `tedi-btn--no-style tedi-base-map-selection__wrapper`, then as they apply
    `--selected`, `--<type>`, `--multiple`, `--disabled`, then `class`, then
    core's `no-print`; `aria-pressed` (the `selected` state) and, when
    disabled, `aria-disabled="true"`. It holds the `tedi-base-map-selection__content`
    div (`aria-hidden`, the default slot: the thumbnail), with `tooltip-text`
    the `tedi-base-map-selection__info` span around a 16px `info` / `error`
    icon on a `brand-secondary` circle (brand / danger), then the
    `tedi-base-map-selection__title` div. `id` and every other attribute
    (`wire:click`, `x-on:click`, …: upstream's `onSelect`) go on the button.

    DISABLED. Without a tooltip the button is natively `disabled`; with one it
    stays focusable (so the tooltip can explain why), `aria-disabled`, and
    swallows its clicks, as upstream's `handleSelect` does.

    TOOLTIP. Upstream always wraps the option in a hover tooltip showing the
    title (`aria-hidden`) and, below it, `tooltip-text`; without a text the
    tooltip is `ariaHidden`, so it only repeats the title visually. Here it is
    `tedi:tooltip` (placed top, React Tooltip's default, opening on hover);
    without a text its trigger is not interactive, so it adds no
    `aria-describedby`. `tedi:tooltip` adds its `<tedi-tooltip>` /
    `<tedi-tooltip-trigger>` elements around the button (`display: contents`
    for the first); upstream's tooltip clones onto the button. Focus opens
    the tooltip only when it is `:focus-visible` (floating-ui's `useFocus`
    default), so the focus the popover moves to its first option after a
    click shows none: the button stops a non-visible `focusin` before the
    trigger's handler sees it.
--}}
@props([
    /** The title, under (or over) the thumbnail. */
    'title' => '',
    /** Selected state (aria-pressed). */
    'selected' => false,
    /** selection|button|historical */
    'type' => 'selection',
    /** Draw the "stacked" look for a layer of several maps. */
    'multiple' => false,
    /** Disabled look; natively disabled unless it has a tooltip. */
    'disabled' => false,
    /** Tooltip text; also draws the info icon in the middle of the option. */
    'tooltipText' => null,
    /** info|error — the tooltip icon. */
    'tooltipType' => 'info',
])

@php
    $type = in_array($type, ['button', 'historical', 'selection'], true) ? $type : 'selection';
    $hasTooltipText = filled($tooltipText);
    $isError = $tooltipType === 'error';
    $swallowClick = '$event.stopImmediatePropagation(); $event.preventDefault()';
@endphp

<tedi:tooltip open-with="hover">
    <tedi:tooltip-trigger :interactive="$hasTooltipText">
        <button
            type="button"
            @disabled($disabled && ! $hasTooltipText)
            {{ $attributes->class([
                'tedi-btn--no-style',
                'tedi-base-map-selection__wrapper',
                'tedi-base-map-selection--selected' => (bool) $selected,
                'tedi-base-map-selection--'.$type,
                'tedi-base-map-selection--multiple' => (bool) $multiple,
                'tedi-base-map-selection--disabled' => (bool) $disabled,
                'no-print',
            ])->merge(array_filter([
                'aria-pressed' => $selected ? 'true' : 'false',
                'aria-disabled' => $disabled ? 'true' : null,
            ])) }}
            x-on:focusin="$event.target.matches(':focus-visible') || $event.stopPropagation()"
            @if ($disabled && $hasTooltipText) x-on:click.capture="{{ $swallowClick }}" @endif
        ><div aria-hidden="true" class="tedi-base-map-selection__content">{{ $slot }}</div>@if ($hasTooltipText)<span class="tedi-base-map-selection__info"><tedi:icon background-color="brand-secondary" :name="$isError ? 'error' : 'info'" :size="16" :color="$isError ? 'danger' : 'brand'" /></span>@endif<div class="tedi-base-map-selection__title">{{ $title }}</div></button>
    </tedi:tooltip-trigger>
    <tedi:tooltip-content><div aria-hidden="true">{{ $title }}</div>{{ $tooltipText }}</tedi:tooltip-content>
</tedi:tooltip>
