{{--
    TEDI Map Accordion item content.
    Port of `MapAccordionItemContent` in
    react/src/community/components/map-components/map-accordion/map-accordion-item-content.tsx
    (CONVENTIONS.md §13). Use inside `tedi:map-accordion-item`.

    MARKUP is upstream's:
      - react-animate-height's wrapper: `<div role="region"
        aria-labelledby="<item id>" id="<item id>-content" aria-hidden>`,
        `height: 0px; overflow: hidden` while closed and `height: auto;
        overflow: visible` while open, around an inner `<div>` that is
        `display: none` while closed. The library's own `rah-static*` /
        `rah-animating*` classes are unstyled and not emitted. The height
        animates over 300ms (`tediMapAccordionContent`).
      - a borderless, square-cornered `tedi:card`, and in it a
        `tedi:card-content` with no padding, `data-name="map-accordion-item-content"`
        and `tedi-map-accordion__item-content` (then `class`), holding the
        slot. Upstream always sets the padding to 0 after spreading the
        consumer's props, so a `padding` passed here is ignored, as upstream.
        Every other attribute goes on the card content, as upstream's
        `...rest`.

    Upstream renders the content without the animated wrapper while printing
    (`usePrint`); that switch is not ported, so a closed item stays closed in
    print.
--}}
@aware(['id', 'defaultOpenItem' => []])

@php
    $isOpen = in_array($id, (array) $defaultOpenItem, true);
    $contentAttributes = $attributes->except(['padding'])->class(['tedi-map-accordion__item-content']);
@endphp

<div
    role="region"
    aria-labelledby="{{ $id }}"
    id="{{ $id }}-content"
    aria-hidden="{{ $isOpen ? 'false' : 'true' }}"
    style="{{ $isOpen ? 'height: auto; overflow: visible;' : 'height: 0px; overflow: hidden;' }}"
    x-data="tediMapAccordionContent(@js($id))"
><div @unless ($isOpen) style="display: none;" @endunless><tedi:card borderless :border-radius="false"><tedi:card-content :padding="0" data-name="map-accordion-item-content" :attributes="$contentAttributes">{{ $slot }}</tedi:card-content></tedi:card></div></div>
