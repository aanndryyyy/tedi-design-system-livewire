{{--
    TEDI Table Card Stack.
    Port of angular/src/tedi/components/content/table-card/table-card-stack/table-card-stack.component.ts
    (Angular 11.0.0, #980; React's TableCardStack, #1239, is the same component).

    Stacks `tedi:table-card`s into one outlined block, e.g. a list of
    selectable rows. The cards sit without a gap and share their borders; only
    the first and last card keep the outer radius.

    Put the cards DIRECTLY in the default slot: the stylesheet joins direct
    child `.tedi-table-card`s only, so a wrapper element around a card keeps it
    separate. Do not add spacing between them.

    The root is the Angular host element `<tedi-table-card-stack>` (§4).
--}}

<tedi-table-card-stack {{ $attributes->class(['tedi-table-card-stack']) }}>{{ $slot }}</tedi-table-card-stack>
