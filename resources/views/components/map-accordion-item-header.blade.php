{{--
    TEDI Map Accordion item header.
    Port of `MapAccordionItemHeader` in
    react/src/community/components/map-components/map-accordion/map-accordion-item-header.tsx
    (CONVENTIONS.md §13). Use inside `tedi:map-accordion-item`.

    MARKUP is upstream's: `<div data-name="map-accordion-item-header"
    role="button">` with `tabindex` 0 (-1 when the item is disabled),
    `aria-disabled`, `aria-expanded` (live) and `aria-controls="<id>-content"`,
    classed `tedi-map-accordion__item-header`,
    `tedi-map-accordion__item-header-<background-color>`, `-separator`
    (`has-separator`), then `class`. Inside:
      - `tedi-map-accordion__item-header-content` > `-title`, the title, which
        is the `title` attribute or named slot. Upstream renders only `title`
        and drops its children; here the default slot stands in for a missing
        title.
      - `tedi-map-accordion__item-header-actions`, holding in order: the
        `actions` slot; with `dropdown-content` (upstream's MapDropdownItem[],
        see tedi:map-dropdown), a `tedi:map-dropdown` whose trigger is a small
        neutral-inverted icon-only `more_vert` button named "Show more" (as
        upstream); the `close` slot; and the toggle button.

    As upstream, only the toggle button toggles the item. The header itself is
    a focusable `role="button"` with no click or key handler of its own.

    THE TOGGLE BUTTON is React's `<Button size="small" visualType="neutral"
    color="inverted" icon=…>`, here `tedi:button variant="neutral-inverted"
    size="small" icon-only` with `tedi-map-accordion__item-toggler`, the icon
    `expand_more` while open and `chevron_right` while closed, and the
    translated "Open" / "Close" as its `aria-label` (upstream renders it as
    the button's hidden text). It does nothing while the item is disabled.
    With both `open-icon` and `close-icon` slots (each ONE element) the button
    shows those instead, in a `<span>`, and is not icon-only, as upstream.
    `render-toggle-button="false"` leaves it out.

    THE CLOSE SLOT stands in for the accordion's `renderCloseButton(id)`.
    Upstream clones the returned element so that its click also toggles the
    item; here the slot's content is rendered as written, so give it that
    click yourself (`x-on:click="toggle('<id>')"`; the accordion scope's
    `toggle` and `isOpen` are in reach). Upstream's clone adds
    `tedi-map-accordion__item-closer`, a class its module has no rule for and
    CSS Modules drop.
--}}
@props([
    /** primary|secondary */
    'backgroundColor' => 'primary',
    /** Draw a bottom border. */
    'hasSeparator' => false,
    /** Render the toggle button. */
    'renderToggleButton' => true,
    /** The title, or use the `title` slot. */
    'title' => null,
    /** Upstream's MapDropdownItem[]; adds the "Show more" dropdown. */
    'dropdownContent' => null,
])
@aware(['id', 'disabled' => false, 'defaultOpenItem' => []])

@php
    $isOpen = in_array($id, (array) $defaultOpenItem, true);
    $titleContent = filled((string) $title) ? $title : ($slot->isNotEmpty() ? $slot : null);
    $jsId = \Illuminate\Support\Js::from($id);
    $openLabel = __('tedi::tedi.open');
    $closeLabel = __('tedi::tedi.close');
    $hasCustomIcons = isset($openIcon, $closeIcon);
    // Upstream's handleClick: a disabled item's toggle does nothing.
    $toggleHandler = $disabled ? 'void 0' : 'toggle('.$jsId.')';
@endphp

<div
    data-name="map-accordion-item-header"
    role="button"
    tabindex="{{ $disabled ? -1 : 0 }}"
    aria-disabled="{{ $disabled ? 'true' : 'false' }}"
    {{ $attributes->class([
        'tedi-map-accordion__item-header',
        'tedi-map-accordion__item-header-'.$backgroundColor,
        'tedi-map-accordion__item-header-separator' => (bool) $hasSeparator,
    ]) }}
    aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
    x-bind:aria-expanded="isOpen({{ $jsId }}) ? 'true' : 'false'"
    aria-controls="{{ $id }}-content"
>
    <div class="tedi-map-accordion__item-header-content">
        @if (filled((string) $titleContent))
            <div class="tedi-map-accordion__item-header-title">{{ $titleContent }}</div>
        @endif
    </div>

    <div class="tedi-map-accordion__item-header-actions">
        {{ $actions ?? '' }}
        @if ($dropdownContent)
            <tedi:map-dropdown :items="$dropdownContent">
                <x-slot:trigger><tedi:button variant="neutral-inverted" size="small" icon-start="more_vert" icon-only aria-label="Show more" class="tedi-map-accordion__item-toggler" /></x-slot:trigger>
            </tedi:map-dropdown>
        @endif
        {{ $close ?? '' }}
        @if ($renderToggleButton)
            @if ($hasCustomIcons)
                <tedi:button
                    variant="neutral-inverted"
                    size="small"
                    class="tedi-map-accordion__item-toggler"
                    x-on:click="{{ $toggleHandler }}"
                ><span><template x-if="isOpen({{ $jsId }})">{{ $openIcon }}</template><template x-if="! isOpen({{ $jsId }})">{{ $closeIcon }}</template></span></tedi:button>
            @else
                <tedi:button
                    variant="neutral-inverted"
                    size="small"
                    icon-only
                    class="tedi-map-accordion__item-toggler"
                    :aria-label="$isOpen ? $closeLabel : $openLabel"
                    x-bind:aria-label="isOpen({{ $jsId }}) ? {{ \Illuminate\Support\Js::from($closeLabel) }} : {{ \Illuminate\Support\Js::from($openLabel) }}"
                    x-on:click="{{ $toggleHandler }}"
                ><tedi:icon :name="$isOpen ? 'expand_more' : 'chevron_right'" :size="18" color="inherit" x-text="isOpen({{ $jsId }}) ? 'expand_more' : 'chevron_right'" /></tedi:button>
            @endif
        @endif
    </div>
</div>
