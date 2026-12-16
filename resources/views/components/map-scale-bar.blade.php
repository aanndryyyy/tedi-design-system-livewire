{{--
    TEDI Map Scale Bar.
    Port of `ScaleBar` in
    react/src/community/components/map-components/scale-bar/scale-bar.tsx
    (CONVENTIONS.md §13, §13.8: `scale-bar` → `map-scale-bar`).

    A map's distance scale: a bracketed line and a "<distance> 1:<ratio>"
    label, both derived from the map's zoom level with upstream's formula
    (Web Mercator metres per pixel at the equator, a 50px line doubling per
    zoom step). The maths is upstream's, verbatim, including its quirks: the
    ratio is `round(100 / metresPerPixel)`, so it reads `1:0` at low zoom.

    MARKUP is upstream's: a `tedi-scale-bar__wrapper` div holding the
    `tedi-scale-bar__indicator` line (inline `width`) and the label div.
    Upstream's label names `tedi-scale-bar__data`, but the module has no rule
    for it, so CSS Modules drop the class (React renders a bare `<div>`), and
    so does the port. `class` and other attributes go on the wrapper.

    Computed server-side, so the label is in the first paint. Upstream
    formats the ratio with `toLocaleString()` in the browser's locale; the
    server has none, so the port groups thousands with a comma, as React's
    Storybook (en-US) shows it.
--}}
@props([
    /** The map's current zoom level; sets the bar's width and label. */
    'zoomLevel' => 0,
])

@php
    $defaultZoom = 0;
    $baseWidthPx = 50;
    $zoom = (float) $zoomLevel;

    $zoomFactor = 2 ** ($zoom - $defaultZoom);
    $widthPx = (int) round($baseWidthPx * $zoomFactor);
    $metersPerPixel = 156543.03392 / (2 ** $zoom);
    $distanceInMeters = $metersPerPixel * $widthPx;
    $km = round(($distanceInMeters / 1000) * 10) / 10;
    $ratio = number_format(round(1 / ($metersPerPixel / 100)), 0, '.', ',');

    $displayText = $km < 1
        ? round($distanceInMeters).' m 1:'.$ratio
        : number_format($km, 1, '.', '').' km 1:'.$ratio;
@endphp

<div {{ $attributes->class(['tedi-scale-bar__wrapper']) }}>
    <div class="tedi-scale-bar__indicator" style="width: {{ $widthPx }}px"></div>
    <div>{{ $displayText }}</div>
</div>
