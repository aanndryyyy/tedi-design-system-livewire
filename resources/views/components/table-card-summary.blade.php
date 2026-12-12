{{--
    TEDI Table Card Summary.
    Port of angular/src/tedi/components/content/table-card/table-card-summary/table-card-summary.component.{ts,html}

    The emphasised closing row of a `tedi:table-card` (a total), on a muted
    background. Put it in the card's `summary` slot: Angular projects
    `tedi-table-card-summary` after the rows and the groups, and a Blade slot
    cannot be split by element. So: an `x-slot:summary` holding a
    `tedi:table-card-summary label="Ülekande summa"` with `0.00 €` in it.

    The value is the default slot. The `label` slot stands in for Angular's
    projected `[tediTableCardRowLabel]` content and is emitted as-is.

    INHERITANCE. Angular reads the card's layout through
    `inject(TableCardComponent)`: `label-size` and `padding` default to the
    card's, and the row borrows its layout and label column, in one column, with
    the value pushed right in a horizontal card. Here every one of those is the
    `@aware` lookup (CONVENTIONS.md §3), falling back to the card's `@props`
    defaults; see `tedi:table-card-group` for what that lookup implies.
--}}
@props([
    /** Label text. Or use the `label` slot for label markup of its own. */
    'label' => null,
    /** small|default. Default: the card's. */
    'labelSize' => null,
    /** Card-content padding. Default: the card's. */
    'padding' => null,
])

@use('Illuminate\View\ComponentSlot')
@use('Tedi\Livewire\View\TableCardRows')
@php
    $fromCard = fn (string $key) => $__env->getConsumableComponentData($key, TableCardRows::CARD_DEFAULTS[$key]) ?? TableCardRows::CARD_DEFAULTS[$key];

    $resolvedLabelSize = $labelSize ?? $fromCard('labelSize');
    $resolvedPadding = TableCardRows::padding($padding ?? $fromCard('padding'));

    // rowsInputs(): the card's layout, one column, a right-aligned value when horizontal.
    $inputs = [];
    foreach (['layout', 'labelWidth', 'labelAlign', 'valueAlign', 'rowAlign', 'rowGap'] as $key) {
        $inputs[$key] = $fromCard($key);
    }
    $inputs['columns'] = 1;
    if ($inputs['layout'] !== 'vertical') {
        $inputs['valueAlign'] = 'right';
    }
@endphp

<tedi-table-card-summary {{ $attributes->class(['tedi-table-card-summary']) }}>
    <tedi:card-content class="tedi-table-card-summary__content" background-color="tertiary" :padding="$resolvedPadding">
        <dl class="{{ TableCardRows::classes($inputs) }}" style="{{ TableCardRows::styles($inputs) }}">
            <div class="tedi-table-card-row tedi-table-card-row--bold">
                <dt class="tedi-table-card-row__label">
                    @if ($label instanceof ComponentSlot)
                        {{ $label }}
                    @elseif (filled($label))
                        <tedi:form.label as="span" :size="$resolvedLabelSize === 'small' ? 'small' : 'default'">{{ $label }}</tedi:form.label>
                    @endif
                </dt>
                <dd class="tedi-table-card-row__value">
                    {{ $slot }}
                </dd>
            </div>
        </dl>
    </tedi:card-content>
</tedi-table-card-summary>
