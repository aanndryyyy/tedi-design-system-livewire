{{--
    TEDI Table Card.
    Port of angular/src/tedi/components/content/table-card/table-card.component.{ts,html}
    and table-card.utils.ts (Angular 10.0.0). Until 10.0.0 it was ported from
    React's content/table-card (CONVENTIONS.md §13); Angular is the source now,
    and the React-only API survives only as the deprecated aliases below.

    One table row as a stacked card of label / value pairs — the readable
    counterpart of `tedi:table` on narrow viewports.

    PARTS AND SLOTS. Angular projects its children by selector. A Blade slot
    cannot be split by element, so each projection point is a slot of its own
    (CONVENTIONS.md §3, `<ng-content select>` → named slot):

        default slot      `tedi:table-card-row`s — the card's one `<dl>`
        `groups`          `tedi:table-card-group`s, after the rows
        `summary`         a `tedi:table-card-summary`, after the groups
        `actions`         the footer's buttons, rendered in a `tedi:table-card-actions`
                          (Angular's `tedi-table-card-actions` has no inputs, so
                          the slot stands for the tag)
        `end-slot`        Angular's `[tediTableCardEndSlot]`, at the end of the header

    The rows, groups and summary read the card's layout, label size, columns and
    padding through the `@aware` lookup (Angular: `inject()` /
    TEDI_TABLE_CARD_ROWS_CONTEXT). See `tedi:table-card-group` for what that
    implies.

    MARKUP. The host is `<tedi-table-card class="tedi-table-card">` and carries
    `$attributes`; inside it is Angular's `tedi:card` (class `tedi-table-card__card`)
    with padding 0, `role="group"` and the `aria-label` when one is given.
    `tedi:text` renders the title and subtitle, `tedi:form.label` the row labels,
    `tedi:checkbox` the selection and `tedi:collapse-button` the toggle.

    STATE (CONVENTIONS.md §8). Open / closed lives in Alpine on the host
    (`tediTableCardOpen`), shared with the collapse button through its `state`
    prop. The body's `hidden` is rendered for the initial state and also bound.
    A click anywhere on the collapse row toggles, except on an
    `a, button, input, select, textarea, label, [role=button], [role=combobox], [role=link]`
    (as upstream). `open` / `selected` set only the initial state: Angular's
    two-way `model()`s are not re-emitted — bind `x-on:click` / `wire:model`
    through the markup instead. The selection checkbox is a real form control
    named `{id}-select` with value `selected`.

    DEPRECATED, FROM THE REACT PORT (kept so existing markup renders):
      * `rows` — the rows as data, ['label' => …, 'value' => …, 'bold' => bool,
        'colSpan' => int]; each becomes a `tedi:table-card-row`, before the
        slot's rows. A numeric `labelWidth` is now pixels, as in Angular (it
        was a percent).
      * `summary` as an array, ['label' => …, 'value' => …]; the slot wins.
      * `default-open` and `default-selected`; `open` / `selected` win.

    BLADE ADDITIONS: `title` and `subtitle` also take an Htmlable or a slot, and
    `id` (the prefix of the generated ids, and the host's id when given).

    DROPPED CLASS (CONVENTIONS.md §4): `tedi-table-card-rows--vertical` on the
    rows `<dl>` (here, in groups and in the summary), which Angular emits and its
    SCSS never styles. See View\TableCardRows.

    NOT PORTED: breakpoint props (`xs` … `xxl` — CONVENTIONS.md §7), and the
    dev-mode console warning for a collapsible card with no accessible name.
--}}
@props([
    /** Title shown in the header, collapsed too. It names a collapsible card's toggle. String, Htmlable, or the `title` slot. */
    'title' => null,
    /** Secondary line under the title. String, Htmlable, or the `subtitle` slot. */
    'subtitle' => null,
    /** h2|h3|h4|h5|h6 — heading tag for the title; its look stays body-sized unless `title-modifiers` says otherwise. */
    'titleElement' => 'h3',
    /** Visual size / weight of the title (text modifiers), e.g. 'h4' or ['small', 'bold']. */
    'titleModifiers' => null,
    /** Turn the header into a toggle that shows and hides the body. */
    'collapsible' => false,
    /** default|secondary — the collapse indicator: a plain chevron, or a circular outlined arrow. */
    'arrowType' => 'default',
    /** Whether a collapsible body starts expanded. Default true. Initial state only. */
    'open' => null,
    /** Show a leading checkbox that selects the row. */
    'selectable' => false,
    /** Whether the row starts selected. Default false. Initial state only. */
    'selected' => null,
    /** Accessible name of the checkbox when the title does not label it. Default: the translated "Select row". */
    'selectionLabel' => null,
    /** Accessible name of the card (`role="group"`). Also names the toggle when there is no title or subtitle. */
    'ariaLabel' => null,
    /** horizontal|vertical — label beside its value, or above it. */
    'layout' => 'horizontal',
    /** Number of columns the rows are arranged in. */
    'columns' => 1,
    /** Label column width; a number is pixels. Default var(--text-group-label-width-sm) horizontal, auto vertical. */
    'labelWidth' => null,
    /** left|right — label alignment in horizontal layout. Default right. */
    'labelAlign' => null,
    /** left|right — value alignment in horizontal layout. Default right. */
    'valueAlign' => null,
    /** start|center — vertical alignment of label and value in horizontal layout. */
    'rowAlign' => 'start',
    /** small|default — row label size. */
    'labelSize' => 'default',
    /** Card padding, as card-content's: rem number, ['vertical'=>,'horizontal'=>] or ['top'=>,…]. */
    'padding' => 1,
    /** Gap between rows; a number is rems. Default the layout gutter vertical, 0 horizontal. */
    'rowGap' => null,
    /** Blade: prefix of the generated ids, and the host's id when given. */
    'id' => null,
    /** Deprecated (React): the rows as data. Use `tedi:table-card-row`s in the slot. */
    'rows' => [],
    /** Deprecated (React) as an array ['label' => …, 'value' => …]. Use the `summary` slot. */
    'summary' => null,
    /** Deprecated (React): use `open`. */
    'defaultOpen' => null,
    /** Deprecated (React): use `selected`. */
    'defaultSelected' => null,
])

@use('Illuminate\Contracts\Support\Htmlable')
@use('Illuminate\View\ComponentSlot')
@use('Tedi\Livewire\View\TableCardRows')
@php
    $filled = fn ($value) => $value instanceof ComponentSlot ? $value->isNotEmpty() : ($value instanceof Htmlable || filled($value));
    $render = fn ($value) => $value instanceof Htmlable ? $value->toHtml() : e((string) ($value ?? ''));

    $groups = $groups ?? null;
    $actions = $actions ?? null;
    $endSlot = $endSlot ?? null;

    $prefix = $id ?? \Tedi\Livewire\Tedi::id('tedi-table-card');
    $bodyId = $prefix.'-body';
    $titleId = $prefix.'-title';
    $titleGroupId = $prefix.'-title-group';
    $selectId = $prefix.'-select';

    $isOpen = $collapsible ? (bool) ($open ?? $defaultOpen ?? true) : true;
    $isSelected = (bool) ($selected ?? $defaultSelected ?? false);

    $hasTitle = $filled($title);
    $hasSubtitle = $filled($subtitle);
    $hasTitleGroup = $hasTitle || $hasSubtitle;
    $hasEndSlot = $filled($endSlot);
    $hasRows = $slot->isNotEmpty() || ! empty($rows);
    $hasGroups = $filled($groups);
    $hasActions = $filled($actions);
    $summaryIsSlot = $summary instanceof ComponentSlot;
    $hasSummary = $summaryIsSlot ? $summary->isNotEmpty() : is_array($summary);

    $hasHeader = $selectable || $collapsible || $hasTitleGroup || $hasEndSlot;

    // headerPadding(): without a separator, the body's top padding is the gap.
    $sides = TableCardRows::paddingSides($padding);
    $headerPadding = $collapsible ? $padding : ['top' => $sides['top'], 'right' => $sides['right'], 'bottom' => 0, 'left' => $sides['left']];

    // titleLabelsSelection(): the title is the checkbox's label only when it is not the toggle.
    $titleLabelsSelection = $selectable && ! $collapsible && $hasTitle;
    $resolvedSelectionLabel = $selectionLabel ?? __('tedi::tedi.table-card.select-row');
    $titleColor = $collapsible && ! $hasSubtitle ? 'secondary' : 'primary';
    $titleClasses = 'tedi-table-card__title'.(filled($titleModifiers) ? '' : ' tedi-table-card__title--body');

    $rowsInputs = compact('layout', 'columns', 'labelWidth', 'labelAlign', 'valueAlign', 'rowAlign', 'rowGap');

    $headingTag = in_array($titleElement, ['h2', 'h3', 'h4', 'h5', 'h6'], true) ? $titleElement : 'h3';

    $root = $attributes->class(['tedi-table-card'])->merge(array_filter([
        'id' => $id,
        'x-data' => $collapsible ? '{ tediTableCardOpen: '.($isOpen ? 'true' : 'false').' }' : null,
    ], fn ($v) => $v !== null));
@endphp

<tedi-table-card {{ $root }}>
    <tedi:card class="tedi-table-card__card" :padding="0" :role="$ariaLabel ? 'group' : null" :aria-label="$ariaLabel">
        @if ($hasHeader)
            <tedi:card-content class="tedi-table-card__header" :padding="$headerPadding">
                @if ($selectable)
                    <tedi:checkbox
                        class="tedi-table-card__select"
                        :id="$selectId"
                        :name="$selectId"
                        value="selected"
                        :checked="$isSelected"
                        :aria-label="$titleLabelsSelection ? null : $resolvedSelectionLabel"
                        :aria-describedby="$hasTitle && ! $titleLabelsSelection ? $titleId : null"
                    />
                @endif

                @if ($collapsible)
                    <div
                        class="tedi-table-card__collapse-row"
                        x-on:click="if (! $event.target.closest('a, button, input, select, textarea, label, [role=button], [role=combobox], [role=link]')) tediTableCardOpen = ! tediTableCardOpen"
                    >
                @endif

                <div class="tedi-table-card__header-main">
                    @if ($hasTitleGroup)
                        <{{ $headingTag }} class="tedi-table-card__heading">
                            <span class="tedi-table-card__title-group" id="{{ $titleGroupId }}">
                                @if ($hasTitle)
                                    <tedi:text
                                        :as="$titleLabelsSelection ? 'label' : 'span'"
                                        :id="$titleId"
                                        :for="$titleLabelsSelection ? $selectId : null"
                                        :color="$titleColor"
                                        :modifiers="$titleModifiers"
                                        :class="$titleClasses"
                                    >{!! $render($title) !!}</tedi:text>
                                @endif
                                @if ($hasSubtitle)
                                    <tedi:text color="secondary" modifiers="small">{!! $render($subtitle) !!}</tedi:text>
                                @endif
                            </span>
                        </{{ $headingTag }}>
                    @endif
                    <span class="tedi-table-card__end-slot">@if ($hasEndSlot){!! $render($endSlot) !!}@endif</span>
                </div>

                @if ($collapsible)
                        <tedi:collapse-button
                            :hide-text="true"
                            :arrow-type="$arrowType"
                            :size="$arrowType === 'secondary' ? 'default' : 'small'"
                            :open="$isOpen"
                            state="tediTableCardOpen"
                            :aria-controls="$bodyId"
                            :aria-label="$hasTitleGroup ? null : $ariaLabel"
                            :aria-labelledby="$hasTitleGroup ? $titleGroupId : null"
                        />
                    </div>
                @endif
            </tedi:card-content>
        @endif

        <div
            @class([
                'tedi-table-card__body',
                'tedi-table-card__body--separator' => $collapsible,
                'tedi-table-card__body--no-rows' => ! $hasRows,
            ])
            id="{{ $bodyId }}"
            @if (! $isOpen) hidden @endif
            @if ($collapsible) x-bind:hidden="! tediTableCardOpen" @endif
        >
            <tedi:card-content class="tedi-table-card__rows-content" :hidden="! $hasRows" :padding="$padding">
                <dl class="{{ TableCardRows::classes($rowsInputs) }}" style="{{ TableCardRows::styles($rowsInputs) }}">
                    @foreach ($rows as $row)
                        <tedi:table-card-row
                            :label="$row['label'] ?? null"
                            :value="$row['value'] ?? null"
                            :bold="$row['bold'] ?? false"
                            :col-span="$row['colSpan'] ?? null"
                        />
                    @endforeach
                    {{ $slot }}
                </dl>
            </tedi:card-content>

            @if ($hasGroups)
                {{ $groups }}
            @endif

            @if ($summaryIsSlot && $hasSummary)
                {{ $summary }}
            @elseif ($hasSummary)
                {{-- Rendered inside `tedi:card` with padding 0: hand over the card's own values, or the lookup finds that 0. --}}
                <tedi:table-card-summary :label="$summary['label'] ?? null" :label-size="$labelSize" :padding="$padding">{!! $render($summary['value'] ?? null) !!}</tedi:table-card-summary>
            @endif
        </div>

        @if ($hasActions)
            <tedi:table-card-actions :padding="$padding">
                {{ $actions }}
            </tedi:table-card-actions>
        @endif
    </tedi:card>
</tedi-table-card>
