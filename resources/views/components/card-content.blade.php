{{--
    TEDI Card Content.
    Port of angular/src/tedi/components/content/card/card-content/card-content.component.ts

    Inherits unset `backgroundColor`/`padding` from the parent tedi-card via
    @aware (Angular: `inject(CardComponent)`).

    `background` is the deprecated alias of `backgroundColor` (Angular
    10.1.0-rc.3). Angular resolves own `backgroundColor`, own `background`, the
    card's `backgroundColor`, the card's `background`, then `primary`. `@aware`
    folds each own value and the card's value into one variable, which would
    let the card's `backgroundColor` beat this block's own deprecated
    `background`, so the own values are read off the attribute bag before
    `@aware` and `@props` run.

    Known divergence: `@aware` walks the card stack once per name, so with
    nested cards that mix the two names (`background-color` on the outer
    card, `background` on the inner one) the outer card's value wins, where
    Angular takes the nearest card's. Use one name throughout.
--}}
@php
    $ownBackgroundColor = $attributes->get('backgroundColor', $attributes->get('background-color'));
    $ownBackground = $attributes->get('background');
@endphp
@aware([
    'backgroundColor' => null,
    'background' => null,
    'padding' => null,
])
@props([
    /** primary|secondary|tertiary|accent|brand-primary|brand-secondary|brand-tertiary|brand-quaternary|danger-primary|danger-secondary|success-primary|success-secondary|info-primary|info-secondary|warning-primary|warning-secondary|neutral-primary|neutral-secondary */
    'backgroundColor' => null,
    /** Deprecated (Angular 10.1.0-rc.3): use `backgroundColor`. */
    'background' => null,
    /** rem number, or ['vertical'=>,'horizontal'=>] / ['top'=>,'right'=>,'bottom'=>,'left'=>] */
    'padding' => null,
    'backgroundImage' => null,
    'backgroundPosition' => null,
    'backgroundSize' => null,
    'backgroundRepeat' => null,
    'autoWidth' => false,
])

@php
    $blockClass = 'tedi-card-content';
    $resolvedBackground = $ownBackgroundColor ?? $ownBackground ?? $backgroundColor ?? $background ?? 'primary';
    $resolvedPadding = $padding ?? 1;

    // getPaddingCssVariables()
    if (is_numeric($resolvedPadding)) {
        $sides = ['top' => $resolvedPadding, 'right' => $resolvedPadding, 'bottom' => $resolvedPadding, 'left' => $resolvedPadding];
    } elseif (array_key_exists('vertical', $resolvedPadding) && array_key_exists('horizontal', $resolvedPadding)) {
        $sides = [
            'top' => $resolvedPadding['vertical'], 'bottom' => $resolvedPadding['vertical'],
            'right' => $resolvedPadding['horizontal'], 'left' => $resolvedPadding['horizontal'],
        ];
    } else {
        $sides = [
            'top' => $resolvedPadding['top'] ?? 0,
            'right' => $resolvedPadding['right'] ?? 0,
            'bottom' => $resolvedPadding['bottom'] ?? 0,
            'left' => $resolvedPadding['left'] ?? 0,
        ];
    }

    $styles = [
        '--card-content-padding-top: '.$sides['top'].'rem',
        '--card-content-padding-right: '.$sides['right'].'rem',
        '--card-content-padding-bottom: '.$sides['bottom'].'rem',
        '--card-content-padding-left: '.$sides['left'].'rem',
    ];

    if ($backgroundImage) {
        $styles[] = 'background-image: url('.$backgroundImage.')';
    }
    if ($backgroundPosition) {
        $styles[] = 'background-position: '.$backgroundPosition;
    }
    if ($backgroundSize) {
        $styles[] = 'background-size: '.$backgroundSize;
    }
    if ($backgroundRepeat) {
        $styles[] = 'background-repeat: '.$backgroundRepeat;
    }
@endphp

<div
    style="{{ implode('; ', $styles) }}"
    {{ $attributes->class([
        $blockClass,
        $blockClass.'--background--'.$resolvedBackground,
        $blockClass.'--auto-width' => (bool) $autoWidth,
    ]) }}
>
    {{ $slot }}
</div>
