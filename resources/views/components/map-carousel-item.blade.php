{{--
    TEDI Map Carousel item.
    The `tedi-carousel__item` wrapper upstream's `Carousel`
    (react/src/community/components/map-components/carousel/carousel.tsx)
    puts around each child: a div with an inline `flex: 0 0 <100 / N>%`,
    N being the parent `tedi:map-carousel`'s `item-count-shown` (read through
    `@aware`). Blade cannot wrap a slot's children, so the consumer writes one
    per item (CONVENTIONS.md §13.5). `data-tedi-map-carousel-item` is how the
    carousel counts its items; `class` and other attributes go on the div.
--}}
@aware([
    'itemCountShown' => 1,
])

@php
    $basis = 100 / max(1, (int) $itemCountShown);
    $basis = rtrim(rtrim(number_format($basis, 4, '.', ''), '0'), '.');
@endphp

<div {{ $attributes->class(['tedi-carousel__item'])->merge(['style' => 'flex: 0 0 '.$basis.'%']) }} data-tedi-map-carousel-item>{{ $slot }}</div>
