{{--
    TEDI community Card Notification (deprecated upstream).
    Port of react/src/community/components/card/card-notification/card-notification.tsx

    An alert that spans a card edge to edge: a card block with no padding of
    its own, holding a `tedi:alert` that takes the block's padding instead
    and drops its side borders and radius. Put it inside `tedi:card`,
    between `tedi:card-header` and `tedi:card-content`.

    Deprecated upstream in favour of the TEDI-Ready `Card.Notification`. The
    Angular card this package ports has no notification block; its own
    pattern is `tedi:alert variant="noSideBorders"` placed directly in the
    card (TEDI-Ready/Content/Card "With Notification"). The tag carries the
    `community-` prefix (CONVENTIONS.md §12.1) so `card-notification` stays
    free for a TEDI-Ready port.

    Props: `padding` (React's `Pick<CardContentProps, 'padding'>`) plus every
    `tedi:alert` prop (React's `AlertProps`). The alert props, every other
    attribute (`class` included) and the `action` slot go to the alert, as
    React spreads `...rest` onto its Alert.

    `padding` falls back to the parent card's `padding` through `@aware`, then
    to 1, exactly as `tedi:card-content` resolves it (React: CardContext).
    The four `--card-content-padding-*` properties the stylesheet reads are not
    core tokens: they are written inline on the wrapper here, as React's
    `getPaddingCssVariables()` writes them, and the alert inherits them.

    Differences from React's markup:
    - React's wrapper is a community `CardContent`, so it also carries
      `card__content` and a background class (`bg-default` from the community
      card's context), plus `data-name="card-notification"` and `data-padding`.
      Those belong to the community card stylesheet and helpers, which are not
      ported (`tedi:card` is ported from Angular), so they would be classes
      and attributes with no rule (CONVENTIONS.md §4) and are dropped.
    - The vendored `[data-name='card-header'] + &` rule (pull the alert up 1px
      over the header's bottom border) never matches: `tedi:card-header`
      renders Angular's markup, which has no `data-name`. Nothing is lost:
      Angular's header draws no bottom border on screen, so the alert's top
      border is the only line either way.
    - The alert is the Angular `tedi:alert`, so its inner markup is Angular's
      (`tedi-alert__body` / `tedi-alert__content`), not React's grid of
      `row` / `col`. With `show-close`, the alert's own rules pad
      and place the close button by the alert's padding, not the card's.
    - The wrapper is not one of the blocks `tedi:card` rounds corners on, so
      keep a card block on each side of it: as the last block, the header
      above keeps rounded bottom corners; as the first, so does the content
      below (top corners).
--}}
@aware([
    'padding' => null,
])
@props([
    /** rem number, or ['vertical'=>,'horizontal'=>] / ['top'=>,'right'=>,'bottom'=>,'left'=>]. Defaults to the card's padding, then 1. */
    'padding' => null,
    // The alert's props, with the alert's defaults, passed on one by one: a
    // spread attribute bag reaches the alert with kebab-case keys
    // (`show-close`), which its @props would not match.
    'title' => null,
    /** info|success|warning|danger */
    'type' => 'info',
    /** Material Symbols icon name. */
    'icon' => '',
    'showClose' => false,
    'closeAriaLabel' => null,
    /** alert|status|none */
    'role' => 'alert',
    /** default|global|noSideBorders */
    'variant' => 'default',
    /** default|small */
    'size' => 'default',
    /** h1|h2|h3|h4|h5|h6|div */
    'titleElement' => 'h2',
    'open' => true,
    'closeDelay' => 0,
    'closeAttributes' => [],
])

@php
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

    $style = implode('; ', [
        '--card-content-padding-top: '.$sides['top'].'rem',
        '--card-content-padding-right: '.$sides['right'].'rem',
        '--card-content-padding-bottom: '.$sides['bottom'].'rem',
        '--card-content-padding-left: '.$sides['left'].'rem',
    ]);
@endphp

<div class="card__notification-content" style="{{ $style }}">
    <tedi:alert
        :title="$title"
        :type="$type"
        :icon="$icon"
        :show-close="$showClose"
        :close-aria-label="$closeAriaLabel"
        :role="$role"
        :variant="$variant"
        :size="$size"
        :title-element="$titleElement"
        :open="$open"
        :close-delay="$closeDelay"
        :close-attributes="$closeAttributes"
        {{ $attributes->class(['card__notification']) }}
    >
        {{ $slot }}
        @isset($action)
            <x-slot:action>{{ $action }}</x-slot:action>
        @endisset
    </tedi:alert>
</div>
