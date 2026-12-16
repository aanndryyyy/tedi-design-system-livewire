`CardNotification` renders an alert edge to edge inside a card: a card block with no padding of its own, whose alert takes the card's padding and drops its side borders and radius.

<!--
Deprecated upstream (React `Community/Card`, status "deprecated, ExistsInTediReady").
Only CardNotification is ported, as `tedi:community-card-notification`. React's
community Card, CardHeader and CardContent duplicate `tedi:card`,
`tedi:card-header` and `tedi:card-content`, which are ported from Angular
(TEDI-Ready/Content/Card), so this directory holds only the one story that
exercises CardNotification; the other 15 Community/Card stories belong to the
card itself. In new code prefer Angular's pattern,
`tedi:alert variant="noSideBorders"` placed directly in the card.

In this port: `padding` falls back to the card's padding, then 1; every other
attribute and the `action` slot go to the inner `tedi:alert`. The wrapper drops
React's `card__content` / background classes and `data-name` attributes (the
community card stylesheet is not ported), and the vendored rule that overlaps
the header's bottom border by 1px never matches Angular's card header.
-->
