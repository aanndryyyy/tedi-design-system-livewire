{{--
    TEDI Table Card Row.
    Port of angular/src/tedi/components/content/table-card/table-card-row/table-card-row.component.{ts,html}

    One label / value pair: the `<dt>` / `<dd>` of the enclosing
    `tedi:table-card`'s or `tedi:table-card-group`'s `<dl>`, so it is only
    valid in the DEFAULT slot of one of those two. Angular's selector is
    `div[tedi-table-card-row]`; the div keeps the literal attribute
    (CONVENTIONS.md §4), because a `<dl>` may only group its terms in plain divs.

    THE ROWS CONTEXT. Angular injects TEDI_TABLE_CARD_ROWS_CONTEXT, which the
    nearest card or group provides, for the label size and the column count.
    Here that is the `@aware` lookup (CONVENTIONS.md §3): `labelSize` and
    `columns` from the nearest enclosing component that was written with them,
    so a group's own value wins over its card's. The fallbacks equal the card's
    `@props` defaults. Like every `@aware`, the lookup does not stop at the
    card: an unrelated outer component written with a `columns` or `label-size`
    would also be found when neither the card nor the group sets one, and a
    component whose own view contains the card wins even over the card's value
    (see `tedi:table-card-group`).

    The label: the `label` prop renders as Angular's `tedi-label` (`tedi:form.label`),
    a `<label for>` when `label-for` is set, else a `<span>`; `label-id` is its
    id. A `label` SLOT stands in for Angular's projected `[tediTableCardRowLabel]`
    content and is emitted as-is (the prop and the slot share the name, so
    use one or the other). An Htmlable `label` prop is also emitted as-is.

    The value: a string `value` is escaped, an Htmlable one emitted as-is, and
    the default slot follows it, as Angular renders both.
--}}
@props([
    /** Label text. Or use the `label` slot for label markup of its own. */
    'label' => null,
    /** ID of the native control this row labels; renders the label as a `<label for>`. */
    'labelFor' => null,
    /** ID of the generated label, for a control's `aria-labelledby`. */
    'labelId' => null,
    /** Plain-text value. Richer content goes in the slot; both render when both are given. */
    'value' => null,
    /** Emphasise the value. */
    'bold' => false,
    /** Span this many columns. Clamped to the columns in force. */
    'colSpan' => null,
])
@aware([
    'labelSize' => 'default',
    'columns' => 1,
])

@use('Illuminate\Contracts\Support\Htmlable')
@use('Illuminate\View\ComponentSlot')
@php
    // gridColumn()
    $span = min((int) ($colSpan ?? 1), max(1, (int) $columns));

    $labelIsMarkup = $label instanceof ComponentSlot || $label instanceof Htmlable;
    $hasLabel = $labelIsMarkup ? trim($label->toHtml()) !== '' : filled($label);
    $hasValue = $value instanceof Htmlable || filled($value);
@endphp

@php
    $rowAttributes = $attributes->class([
        'tedi-table-card-row',
        'tedi-table-card-row--bold' => (bool) $bold,
    ]);
    if ($span > 1) {
        $rowAttributes = $rowAttributes->style(['grid-column: span '.$span]);
    }
@endphp
<div tedi-table-card-row {{ $rowAttributes }}>
    <dt class="tedi-table-card-row__label">
        @if ($labelIsMarkup)
            {!! $label->toHtml() !!}
        @elseif ($hasLabel)
            <tedi:form.label :as="$labelFor ? 'label' : 'span'" :for="$labelFor" :id="$labelId" :size="$labelSize === 'small' ? 'small' : 'default'">{{ $label }}</tedi:form.label>
        @endif
    </dt>
    <dd class="tedi-table-card-row__value">
        @if ($hasValue)
            {!! $value instanceof Htmlable ? $value->toHtml() : e($value) !!}
        @endif
        {{ $slot }}
    </dd>
</div>
