{{--
    TEDI Map Legend.
    Port of `Legend` in
    react/src/community/components/map-components/legend/legend.tsx
    (CONVENTIONS.md §13; React's community tree). Named `map-legend`
    (CONVENTIONS.md §13.8).

    One legend row: a small framed swatch (text, a colour block or an image)
    and its description.

    MARKUP is upstream's: a `<dl class="tedi-legend">` holding
    `<dt class="tedi-legend__label">` (the `label`) and a `<dd>` with the
    description in React's `<Text modifiers="small">`, which renders a
    `<p class="text-small">`. That is `tedi:text as="p" modifiers="small"`
    here, which also adds core's `tedi-text--primary` (React's Text emits no
    colour class for the default colour).

    `label-width` sets the `--label-width` custom property on the root, a
    number as a percentage, as upstream does. Upstream's stylesheet reads no
    `--label-width` (the label is a fixed 40px), so it changes nothing unless
    the consumer's CSS uses it. Upstream's `icon` prop is declared but never
    rendered, so it is not ported.

    `label` is the attribute or the `label` named slot (a colour block, an
    `<img>`); `description` is the attribute or the default slot.
--}}
@props([
    /** The swatch content: text, or use the `label` slot for markup. */
    'label' => null,
    /** The description text, or use the default slot. */
    'description' => null,
    /** Sets `--label-width`: a number or numeric string is a percentage; anything else is used as is. */
    'labelWidth' => null,
])

@php
    $labelWidthStyle = is_numeric($labelWidth) ? $labelWidth.'%' : $labelWidth;
    $descriptionContent = $slot->isNotEmpty() ? $slot : $description;
@endphp

<dl {{ $attributes->class(['tedi-legend'])->merge(filled($labelWidthStyle) ? ['style' => '--label-width: '.$labelWidthStyle] : []) }}>
    <dt class="tedi-legend__label">{{ $label }}</dt>
    <dd>
        <tedi:text as="p" modifiers="small">{{ $descriptionContent }}</tedi:text>
    </dd>
</dl>
