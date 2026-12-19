@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY?node-id=6459-181755&m=dev',
    'layout' => 'fullscreen',
    'args' => [
        'mobileBreakpoint' => 'sm',
        'maxWidth' => '',
        'columns' => '',
        'collapsible' => false,
        'defaultOpen' => false,
        'headingLevel' => 'h2',
        'iconBreakpoint' => 'lg',
        'placement' => 'end',
        'position' => 'center',
        'navigationLabel' => '',
    ],
    'argTypes' => [
        'mobileBreakpoint' => [
            'control' => 'select',
            'options' => ['xs', 'sm', 'md', 'lg', 'xl', 'xxl'],
            'description' => 'Below this breakpoint the footer stacks and collapsible sections become accordions.',
            'table' => [
                'category' => 'footer inputs',
                'type' => ['summary' => 'Breakpoint'],
                'defaultValue' => ['summary' => 'sm'],
            ],
        ],
        'maxWidth' => [
            'control' => 'text',
            'description' => 'Caps the width of the content row and the bottom strip\'s content.',
            'table' => [
                'category' => 'footer inputs',
                'type' => ['summary' => 'number | string'],
            ],
        ],
        'columns' => [
            'control' => 'number',
            'description' => 'Lays sections out as a grid of this many equal columns instead of a filling row.',
            'table' => [
                'category' => 'footer-body inputs',
                'type' => ['summary' => 'number'],
            ],
        ],
        'heading' => [
            'control' => false,
            'description' => 'Section heading; on mobile also the accordion toggle\'s label.',
            'table' => [
                'category' => 'footer-section inputs',
                'type' => ['summary' => 'string'],
            ],
        ],
        'icon' => [
            'control' => false,
            'description' => 'Material Symbols icon shown beside the heading.',
            'table' => [
                'category' => 'footer-section inputs',
                'type' => ['summary' => 'string'],
            ],
        ],
        'collapsible' => [
            'control' => 'boolean',
            'description' => 'Turns the section into an accordion below the footer\'s `mobileBreakpoint`.',
            'table' => [
                'category' => 'footer-section inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'collapse' => [
            'control' => false,
            'description' => 'Deprecated, use `collapsible`.',
            'table' => [
                'category' => 'footer-section inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'defaultOpen' => [
            'control' => 'boolean',
            'description' => 'Opens the accordion initially.',
            'table' => [
                'category' => 'footer-section inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
        'headingLevel' => [
            'control' => 'select',
            'options' => ['h2', 'h3', 'h4', 'h5', 'h6'],
            'description' => 'Semantic heading level of the section heading on desktop; the visual style stays the same.',
            'table' => [
                'category' => 'footer-section inputs',
                'type' => ['summary' => 'h2 | h3 | h4 | h5 | h6'],
                'defaultValue' => ['summary' => 'h2'],
            ],
        ],
        'iconBreakpoint' => [
            'control' => 'select',
            'options' => ['xs', 'sm', 'md', 'lg', 'xl', 'xxl'],
            'description' => 'The icon is hidden below this breakpoint.',
            'table' => [
                'category' => 'footer-section inputs',
                'type' => ['summary' => 'Breakpoint'],
                'defaultValue' => ['summary' => 'lg'],
            ],
        ],
        'placement' => [
            'control' => 'radio',
            'options' => ['start', 'end'],
            'description' => 'Side of the body the slot sits on.',
            'table' => [
                'category' => 'footer-side inputs',
                'type' => ['summary' => 'FooterSidePlacement'],
                'defaultValue' => ['summary' => 'start'],
            ],
        ],
        'position' => [
            'control' => 'radio',
            'options' => ['start', 'center', 'end'],
            'description' => 'Vertical alignment of the slot\'s content.',
            'table' => [
                'category' => 'footer-side inputs',
                'type' => ['summary' => 'FooterSidePosition'],
                'defaultValue' => ['summary' => 'center'],
            ],
        ],
        'navigationLabel' => [
            'control' => 'text',
            'description' => 'Wraps the first list in a `<nav>` landmark with this label. Opt-in; the label must be unique within the page.',
            'table' => [
                'category' => 'footer-list inputs',
                'type' => ['summary' => 'string'],
            ],
        ],
        'separator' => [
            'control' => false,
            'description' => 'Shows a dot between items. On `tedi-footer-list` it applies to the list; on `tedi-footer-bottom` it applies to directly projected children.',
            'table' => [
                'category' => 'footer-bottom inputs',
                'type' => ['summary' => 'boolean'],
                'defaultValue' => ['summary' => 'false'],
            ],
        ],
    ],
])

{{--
    Upstream's breakpoint inputs (xs … xxl, `FooterBodyInputs` / `FooterSideInputs`)
    are not ported (CONVENTIONS.md §7), so their argTypes are left out.
--}}
<tedi:footer :mobile-breakpoint="$mobileBreakpoint" :max-width="$maxWidth">
    <tedi:footer.body :columns="$columns ?: null">
        @include('story-partials.footer.sections', [
            'contactIcon' => 'call',
            'collapsible' => (bool) $collapsible,
            'defaultOpen' => (bool) $defaultOpen,
            'headingLevel' => $headingLevel,
            'iconBreakpoint' => $iconBreakpoint,
            'navigationLabel' => $navigationLabel,
        ])
    </tedi:footer.body>
    <tedi:footer.side :placement="$placement" :position="$position">
        @include('story-partials.footer.logo')
    </tedi:footer.side>
</tedi:footer>
