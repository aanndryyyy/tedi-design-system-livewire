@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.102.102?node-id=65376-125297&m=dev',
    'args' => [
        'closeOnBackdropClick' => true,
        'closeOnEscape' => true,
        'role' => 'dialog',
        'showHandle' => true,
        'padding' => 'default',
        'radius' => 'default',
        'title' => 'Filtreerimine',
        'headingLevel' => 'h3',
        'variant' => 'default',
        'titlePosition' => 'start',
        'collapsible' => false,
        'closeButton' => false,
        'dockedCloseButton' => false,
        'toggle' => true,
        'align' => 'left',
        'fullWidth' => true,
        'trapFocus' => true,
        'returnFocus' => true,
        'showOverlay' => true,
        'lockScroll' => true,
        'keepMounted' => false,
        'visuallyHiddenDismiss' => true,
        'minHeight' => '',
        'maxHeight' => '',
    ],
    'argTypes' => [
        'closeOnBackdropClick' => ['control' => 'boolean', 'description' => 'Close the sheet on a click outside it. Ignored while the sheet is collapsed in a `tedi:sheet-group`.', 'table' => ['category' => 'tedi-sheet', 'defaultValue' => ['summary' => 'true']]],
        'closeOnEscape' => ['control' => 'boolean', 'description' => 'Close the sheet on Escape.', 'table' => ['category' => 'tedi-sheet', 'defaultValue' => ['summary' => 'true']]],
        'role' => ['control' => 'radio', 'options' => ['dialog', 'alertdialog'], 'description' => 'Use `alertdialog` for interruptive confirmations.', 'table' => ['category' => 'tedi-sheet', 'defaultValue' => ['summary' => 'dialog']]],
        'showHandle' => ['control' => 'boolean', 'description' => 'Show the drag handle. While it is shown, the sheet can be dragged from the handle or from anywhere on the header except its interactive content.', 'table' => ['category' => 'tediSheetContent', 'defaultValue' => ['summary' => 'true']]],
        'padding' => ['control' => 'radio', 'options' => ['default', 'small'], 'description' => 'Padding of the header, body and footer.', 'table' => ['category' => 'tediSheetContent', 'defaultValue' => ['summary' => 'default']]],
        'radius' => ['control' => 'radio', 'options' => ['default', 'card', 'none'], 'description' => 'Top corner radius. Upstream also accepts a breakpoint object; this port takes the base value only.', 'table' => ['category' => 'tediSheetContent', 'defaultValue' => ['summary' => 'default']]],
        'trapFocus' => ['control' => 'boolean', 'description' => 'Trap focus inside the sheet while it is open.', 'table' => ['category' => 'tediSheetContent', 'defaultValue' => ['summary' => 'true']]],
        'returnFocus' => ['control' => 'boolean', 'description' => 'Return focus to the element that had it before the sheet opened.', 'table' => ['category' => 'tediSheetContent', 'defaultValue' => ['summary' => 'true']]],
        'showOverlay' => ['control' => 'boolean', 'description' => 'Show the dimmed backdrop.', 'table' => ['category' => 'tediSheetContent', 'defaultValue' => ['summary' => 'true']]],
        'lockScroll' => ['control' => 'boolean', 'description' => 'Block page scrolling while the sheet is open.', 'table' => ['category' => 'tediSheetContent', 'defaultValue' => ['summary' => 'true']]],
        'keepMounted' => ['control' => 'boolean', 'description' => 'Keep the content rendered while the sheet is closed. This port always does, so it changes nothing.', 'table' => ['category' => 'tediSheetContent', 'defaultValue' => ['summary' => 'false']]],
        'visuallyHiddenDismiss' => ['control' => 'boolean', 'description' => 'Render visually hidden close buttons at the start and end of the sheet, so touch screen reader users can leave it without an Escape key. Only applies while trapFocus is true.', 'table' => ['category' => 'tediSheetContent', 'defaultValue' => ['summary' => 'true']]],
        'minHeight' => ['control' => 'text', 'description' => 'Minimum panel height (any CSS length, e.g. 60dvh). Not applied while collapsed.', 'table' => ['category' => 'tediSheetContent']],
        'maxHeight' => ['control' => 'text', 'description' => 'Maximum panel height (any CSS length). The body scrolls past it. Ignored while snap points are set.', 'table' => ['category' => 'tediSheetContent', 'defaultValue' => ['summary' => '90dvh']]],
        'title' => ['control' => 'text', 'description' => 'Title. Labels the sheet dialog.', 'table' => ['category' => 'tedi-sheet-header']],
        'headingLevel' => ['control' => 'select', 'options' => ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], 'description' => 'Heading level of the title. It always looks like an H6.', 'table' => ['category' => 'tedi-sheet-header', 'defaultValue' => ['summary' => 'h3']]],
        'variant' => ['control' => 'radio', 'options' => ['brand', 'default'], 'description' => '`brand` is a brand-blue header with white content.', 'table' => ['category' => 'tedi-sheet-header', 'defaultValue' => ['summary' => 'default']]],
        'titlePosition' => ['control' => 'radio', 'options' => ['start', 'center'], 'description' => 'Where the title sits in the header.', 'table' => ['category' => 'tedi-sheet-header', 'defaultValue' => ['summary' => 'start']]],
        'collapsible' => ['control' => 'boolean', 'description' => 'Show a button that collapses the sheet to its header.', 'table' => ['category' => 'tedi-sheet-header', 'defaultValue' => ['summary' => 'false']]],
        'closeButton' => ['control' => 'boolean', 'description' => 'Show the close button.', 'table' => ['category' => 'tedi-sheet-header', 'defaultValue' => ['summary' => 'false']]],
        'dockedCloseButton' => ['control' => 'boolean', 'description' => 'Keep the close button while the sheet is docked in a group.', 'table' => ['category' => 'tedi-sheet-header', 'defaultValue' => ['summary' => 'false']]],
        'toggle' => ['control' => 'boolean', 'description' => 'Let the trigger close the active sheet on a second click.', 'table' => ['category' => 'tediSheetTrigger', 'defaultValue' => ['summary' => 'true']]],
        'align' => ['control' => 'radio', 'options' => ['left', 'center', 'right'], 'description' => 'Placement of the footer actions.', 'table' => ['category' => 'tedi-sheet-footer', 'defaultValue' => ['summary' => 'left']]],
        'fullWidth' => ['control' => 'boolean', 'description' => 'Stretch the footer actions to share its width.', 'table' => ['category' => 'tedi-sheet-footer', 'defaultValue' => ['summary' => 'false']]],
    ],
])

<tedi:sheet :close-on-backdrop-click="(bool) $closeOnBackdropClick" :close-on-escape="(bool) $closeOnEscape" :role="$role">
    <tedi:sheet-trigger :toggle="(bool) $toggle"><tedi:button variant="neutral" icon-start="tune">Filtreeri</tedi:button></tedi:sheet-trigger>
    <tedi:sheet-content
        :show-handle="(bool) $showHandle"
        :padding="$padding"
        :radius="$radius"
        :trap-focus="(bool) $trapFocus"
        :return-focus="(bool) $returnFocus"
        :show-overlay="(bool) $showOverlay"
        :lock-scroll="(bool) $lockScroll"
        :keep-mounted="(bool) $keepMounted"
        :visually-hidden-dismiss="(bool) $visuallyHiddenDismiss"
        :min-height="$minHeight ?: null"
        :max-height="$maxHeight ?: null"
    >
        <tedi:sheet-header
            :title="$title"
            :heading-level="$headingLevel"
            :variant="$variant"
            :title-position="$titlePosition"
            :collapsible="(bool) $collapsible"
            :close-button="(bool) $closeButton"
            :docked-close-button="(bool) $dockedCloseButton"
        />
        <tedi:sheet-body>
            <tedi:radio-group name="sheet-default-status" direction="vertical" aria-label="Kirjade olek">
                <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-default-status-all" name="sheet-default-status" value="option-1" checked /> Kõik</tedi:form.label>
                <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-default-status-unread" name="sheet-default-status" value="option-2" /> Ainult lugemata</tedi:form.label>
            </tedi:radio-group>
            {{-- A divider that spans the whole sheet, past the body's padding, as in Figma. --}}
            <tedi:separator :spacing="1" size="calc(100% + 2 * var(--tedi-sheet-body-padding))" style="margin-inline: calc(-1 * var(--tedi-sheet-body-padding))" />
            <tedi:radio-group name="sheet-default-sort" direction="vertical" aria-label="Järjestus">
                <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-default-sort-unread" name="sheet-default-sort" value="option-1" checked /> Lugemata kõige üleval</tedi:form.label>
                <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-default-sort-date" name="sheet-default-sort" value="option-2" /> Kuupäeva järgi</tedi:form.label>
            </tedi:radio-group>
        </tedi:sheet-body>
        <tedi:sheet-footer :align="$align" :full-width="(bool) $fullWidth">
            <tedi:sheet-close><tedi:button variant="secondary">Tühista</tedi:button></tedi:sheet-close>
            <tedi:button>Rakenda</tedi:button>
            <tedi:button variant="secondary" icon-start="more_vert" icon-only aria-label="Rohkem valikuid" title="Rohkem valikuid" tedi-sheet-footer-end />
        </tedi:sheet-footer>
    </tedi:sheet-content>
</tedi:sheet>
