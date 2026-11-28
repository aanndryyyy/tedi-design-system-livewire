@storybook([
    'name' => 'Is Accordion',
    'order' => 4,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.75.91?node-id=53155-150281&m=dev',
    'args' => [
        'title' => 'Hambaarst',
        'subtitle' => '14.04.2026 15:30',
        'collapsible' => true,
        'arrowType' => 'default',
        'open' => false,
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
    ],
])

@php
    // Upstream drops the secondary action's text below the `sm` breakpoint
    // (BreakpointService), keeping its name in `aria-label`. Breakpoints are
    // not ported (CONVENTIONS.md §7), so every action keeps its text here.
    $actions = [
        ['icon' => 'edit', 'label' => 'Muuda'],
        ['icon' => 'close', 'label' => 'Tühista'],
        ['icon' => 'more_vert', 'label' => 'Rohkem'],
    ];
@endphp

<div style="max-width: 360px">
    <tedi:vertical-spacing :size="1">
        <tedi:table-card
            :title="$title ?: null"
            :subtitle="$subtitle ?: null"
            :collapsible="(bool) $collapsible"
            :arrow-type="$arrowType"
            :open="(bool) $open"
            label-align="left"
            value-align="left"
            row-align="center"
        >
            <tedi:table-card-row label="Vanus" value="25" />
            <tedi:table-card-row label="Külastuste arv" value="6" />
            <tedi:table-card-row label="Taotluse olek">
                <tedi:status-badge color="brand" text="Menetluses" />
            </tedi:table-card-row>
        </tedi:table-card>

        <tedi:table-card
            title="Hambaarst"
            subtitle="14.04.2026 15:30"
            :collapsible="true"
            :open="false"
            label-align="left"
            value-align="left"
            row-align="center"
        >
            <tedi:table-card-row label="Vanus" value="25" />
            <tedi:table-card-row label="Külastuste arv" value="6" />
            <tedi:table-card-row label="Taotluse olek">
                <tedi:status-badge color="brand" text="Menetluses" />
            </tedi:table-card-row>
            <x-slot:actions>
                @foreach ($actions as $action)
                    <tedi:button variant="neutral" :icon-start="$action['icon']">{{ $action['label'] }}</tedi:button>
                @endforeach
            </x-slot:actions>
        </tedi:table-card>

        <tedi:table-card
            title="Mari Maasikas"
            title-modifiers="bold"
            subtitle="Vanus: 25"
            :collapsible="true"
            :open="false"
            label-align="left"
            value-align="left"
        >
            <x-slot:end-slot>
                <tedi:status-badge color="success" text="Verifitseeritud" />
            </x-slot:end-slot>
            <tedi:table-card-row label="Vanus" value="25" />
            <tedi:table-card-row label="Külastuste arv" value="6" />
            <tedi:table-card-row label="Taotluse olek">
                <tedi:status-badge color="brand" text="Menetluses" />
            </tedi:table-card-row>
        </tedi:table-card>

        <tedi:table-card
            title="Kadri Kaasik"
            :collapsible="true"
            label-align="left"
            value-align="left"
        >
            <tedi:table-card-row label="Vanus" value="25" />
            <tedi:table-card-row label="Külastuste arv" value="6" />
            <tedi:table-card-row label="Taotluse olek">
                <tedi:status-badge color="brand" text="Menetluses" />
            </tedi:table-card-row>
            <x-slot:actions>
                <tedi:button variant="neutral" icon-start="edit">Muuda</tedi:button>
            </x-slot:actions>
        </tedi:table-card>

        <tedi:table-card
            title="Kadri Kaasik"
            :collapsible="true"
            layout="vertical"
            :columns="3"
        >
            <tedi:table-card-row label="Vanus" value="25" />
            <tedi:table-card-row label="Külastuste arv" value="6" />
            <tedi:table-card-row label="Olek">
                <tedi:status-badge color="brand" text="Menetluses" />
            </tedi:table-card-row>
        </tedi:table-card>
    </tedi:vertical-spacing>
</div>
