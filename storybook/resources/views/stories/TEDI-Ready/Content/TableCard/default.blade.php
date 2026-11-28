@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.91?node-id=53155-150281&m=dev',
    'args' => [
        'title' => 'Hüvitis',
        'subtitle' => '',
        'titleElement' => 'h3',
        'titleModifiers' => '',
        'collapsible' => false,
        'arrowType' => 'default',
        'open' => true,
        'selectable' => false,
        'selected' => false,
        'selectionLabel' => '',
        'ariaLabel' => '',
        'layout' => 'horizontal',
        'columns' => 1,
        'labelWidth' => '',
        'labelAlign' => '',
        'valueAlign' => '',
        'rowAlign' => 'start',
        'labelSize' => 'small',
        'padding' => 1,
        'rowGap' => '',
    ],
    'argTypes' => [
        'title' => [
            'control' => 'text',
            'description' => 'Title shown in the header, including when collapsed. Provide one for a visible collapse heading. It also names the toggle, which falls back to `ariaLabel` without it.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'subtitle' => [
            'control' => 'text',
            'description' => 'Secondary line under the title.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'titleElement' => [
            'control' => 'radio',
            'options' => ['h2', 'h3', 'h4', 'h5', 'h6'],
            'description' => 'HTML heading level of the title. Does not affect its visual size.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TableCardTitleElement'], 'defaultValue' => ['summary' => 'h3']],
        ],
        'titleModifiers' => [
            'control' => 'text',
            'description' => 'Visual size and weight of the title, independent of `titleElement`.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TextModifiers | TextModifiers[]']],
        ],
        'collapsible' => [
            'control' => 'boolean',
            'description' => 'Turn the header into a toggle that shows and hides the body.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'arrowType' => [
            'control' => 'radio',
            'options' => ['default', 'secondary'],
            'description' => 'Style of the collapse indicator when `collapsible`: a plain chevron, or a circular outlined arrow (`secondary`).',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TableCardArrowType'], 'defaultValue' => ['summary' => 'default']],
        ],
        'open' => [
            'control' => 'boolean',
            'description' => 'Whether the body is expanded when `collapsible` is enabled.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']],
        ],
        'selectable' => [
            'control' => 'boolean',
            'description' => 'Show a leading checkbox that selects the row.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'selected' => [
            'control' => 'boolean',
            'description' => 'Whether the row is selected.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'selectionLabel' => [
            'control' => 'text',
            'description' => 'Accessible name of the checkbox when the card is collapsible or has no title.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string'], 'defaultValue' => ['summary' => 'table-card.select-row']],
        ],
        'ariaLabel' => [
            'control' => 'text',
            'description' => 'Accessible name of the card. Also names the collapse toggle when no title is provided.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'layout' => [
            'control' => 'radio',
            'options' => ['horizontal', 'vertical'],
            'description' => 'Row layout — `horizontal` puts the label beside its value, `vertical` above it.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TableCardLayout'], 'defaultValue' => ['summary' => 'horizontal']],
        ],
        'columns' => [
            'control' => ['type' => 'number', 'min' => 1, 'max' => 4],
            'description' => 'Number of columns used to arrange the rows.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'number'], 'defaultValue' => ['summary' => '1']],
        ],
        'labelWidth' => [
            'control' => 'text',
            'description' => 'Width of the label column in horizontal layout. A `number` is pixels.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string | number'], 'defaultValue' => ['summary' => 'var(--text-group-label-width-sm) horizontal, auto vertical']],
        ],
        'labelAlign' => [
            'control' => 'radio',
            'options' => ['left', 'right'],
            'description' => 'Alignment of label text in horizontal layout. Defaults to `right`. Vertical rows always align left, matching React.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TableCardAlign']],
        ],
        'valueAlign' => [
            'control' => 'radio',
            'options' => ['left', 'right'],
            'description' => 'Alignment of value content in horizontal layout, independent of labelAlign. Defaults to `right`. Vertical rows always align left, matching React.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TableCardAlign']],
        ],
        'rowAlign' => [
            'control' => 'radio',
            'options' => ['start', 'center'],
            'description' => 'Vertical alignment of labels and values in horizontal layout.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TableCardRowAlign'], 'defaultValue' => ['summary' => 'start']],
        ],
        'labelSize' => [
            'control' => 'radio',
            'options' => ['default', 'small'],
            'description' => 'Size of the row labels.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TableCardLabelSize'], 'defaultValue' => ['summary' => 'default']],
        ],
        'padding' => [
            'control' => 'number',
            'description' => 'Padding of the card. Accepts the same values as `tedi-card-content`.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'CardPadding'], 'defaultValue' => ['summary' => '1']],
        ],
        'rowGap' => [
            'control' => 'text',
            'description' => 'Gap between rows. A `number` is rems, matching `padding`; pass a string for any other CSS length.',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string | number'], 'defaultValue' => ['summary' => 'var(--layout-grid-gutters-16) vertical, 0 horizontal']],
        ],
    ],
])

@php
    // A text control hands over strings; a numeric one reads as Angular's number (px / rem).
    $lengthArg = fn ($value) => $value === '' ? null : (is_numeric($value) ? $value + 0 : $value);
@endphp

<div style="max-width: 360px">
    <tedi:table-card
        :title="$title ?: null"
        :subtitle="$subtitle ?: null"
        :title-element="$titleElement"
        :title-modifiers="$titleModifiers ?: null"
        :collapsible="(bool) $collapsible"
        :arrow-type="$arrowType"
        :open="(bool) $open"
        :selectable="(bool) $selectable"
        :selected="(bool) $selected"
        :selection-label="$selectionLabel ?: null"
        :aria-label="$ariaLabel ?: null"
        :layout="$layout"
        :columns="(int) $columns"
        :label-width="$lengthArg($labelWidth)"
        :label-align="$labelAlign ?: null"
        :value-align="$valueAlign ?: null"
        :row-align="$rowAlign"
        :label-size="$labelSize"
        :padding="$padding"
        :row-gap="$lengthArg($rowGap)"
    >
        <tedi:table-card-row label="Hüvitise arvutamine" value="Tervisekassa ei hüvita" />
        <tedi:table-card-row label="Kogus" value="2 päeva" />
        <tedi:table-card-row label="Ühe päeva hüvitis (€)" value="-" />
        <tedi:table-card-row label="Summa (€)" value="0.00 €" bold />
        <x-slot:summary>
            <tedi:table-card-summary label="Ülekande summa">0.00 €</tedi:table-card-summary>
        </x-slot:summary>
    </tedi:table-card>
</div>
