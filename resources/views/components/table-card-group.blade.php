{{--
    TEDI Table Card Group.
    Port of angular/src/tedi/components/content/table-card/table-card-group/table-card-group.component.{ts,html}

    A nested block of `tedi:table-card-row`s inside a `tedi:table-card`,
    divided from what precedes it and collapsing with the rest of the body.
    Put groups in the card's `groups` slot: Angular projects
    `tedi-table-card-group` after the card's own `<dl>`, and a Blade slot cannot
    be split by element, so the rows (default slot) and the groups get a slot
    each. The group's own footer is its `actions` slot, rendered as a
    `tedi:table-card-actions` (Angular's projected `tedi-table-card-actions`).

    INHERITANCE. Angular merges the group's own layout inputs over the card's
    (`inject(TableCardComponent)`). Here each one is the `@aware` lookup
    (CONVENTIONS.md §3): the group's own value when written, else the nearest
    enclosing component's — the card's — else the card's `@props` default.
    Because the lookup is `@aware`'s, an unrelated outer component written with
    the same name (`padding` on a `tedi:card` around the table card) is
    found when the table card does not set it; set it on the table card then.
    And when the table card is written inside another Blade component's OWN
    view, that component's same-named data wins even over the card's values
    (Laravel checks the current view's data before the component stack). A
    `padding` that card-content cannot take falls back to the card default.

    Breakpoint props (`xs` … `xxl`) are not ported (CONVENTIONS.md §7).
--}}
@props([
    /** Background color, default `tertiary`: `tertiary` sets it apart from the card's own rows, `primary` keeps the card surface. Any card-content background. */
    'backgroundColor' => null,
    /** Deprecated (Angular 10.1.0-rc.3): use `backgroundColor`. */
    'background' => null,
    /** horizontal|vertical. Default: the card's. */
    'layout' => null,
    /** Number of columns. Default: the card's. */
    'columns' => null,
    /** Label column width; a number is pixels. Default: the card's. */
    'labelWidth' => null,
    /** left|right. Default: the card's. */
    'labelAlign' => null,
    /** left|right. Default: the card's. */
    'valueAlign' => null,
    /** start|center. Default: the card's. */
    'rowAlign' => null,
    /** small|default. Default: the card's. */
    'labelSize' => null,
    /** Card-content padding. Default: the card's. */
    'padding' => null,
    /** Gap between rows; a number is rems. Default: the card's. */
    'rowGap' => null,
])

@use('Tedi\Livewire\View\TableCardRows')
@php
    $actions = $actions ?? null;

    // breakpointInputs(): own, else the card's (@aware), else the card's default.
    $inputs = [];
    foreach (TableCardRows::CARD_DEFAULTS as $key => $default) {
        $inputs[$key] = $$key ?? $__env->getConsumableComponentData($key, $default) ?? $default;
    }
    $inputs['padding'] = TableCardRows::padding($inputs['padding']);

    // resolvedBackgroundColor()
    $resolvedBackgroundColor = $backgroundColor ?? $background ?? 'tertiary';

    $hasActions = $actions !== null && $actions->isNotEmpty();
@endphp

<tedi-table-card-group {{ $attributes->class(['tedi-table-card-group']) }}>
    <tedi:card-content class="tedi-table-card-group__rows-content" :background-color="$resolvedBackgroundColor" :padding="$inputs['padding']">
        <dl class="{{ TableCardRows::classes($inputs) }}" style="{{ TableCardRows::styles($inputs) }}">
            {{ $slot }}
        </dl>
    </tedi:card-content>

    @if ($hasActions)
        <tedi:table-card-actions :padding="$inputs['padding']" :in-group="true" :background-color="$resolvedBackgroundColor">
            {{ $actions }}
        </tedi:table-card-actions>
    @endif
</tedi-table-card-group>
