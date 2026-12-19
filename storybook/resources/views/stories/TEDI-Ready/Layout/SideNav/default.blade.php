@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'layout' => 'fullscreen',
    'args' => [
        'ariaLabel' => '',
        'divided' => true,
        'density' => 'default',
        'textSize' => 'default',
        'collapsible' => false,
        'defaultCollapsed' => false,
        'collapsedIconsOnly' => false,
        'showMobileHeadingIcon' => false,
        'tooltipDelay' => 300,
        'showSecondaryOverlay' => true,
        'backToMainMenuLabel' => '',
        'backToParentMenuLabel' => '',
        'mobile' => false,
        'itemSelected' => false,
        'itemIcon' => 'account_circle',
        'itemHref' => '',
        'itemRoute' => '',
        'itemTarget' => '',
        'itemRel' => '',
        'itemCollapsedLabel' => 'Ajalugu',
        'itemDefaultOpen' => 'unset',
        'dropdownItemSelected' => false,
        'dropdownItemHref' => '#',
        'dropdownItemRoute' => '',
        'dropdownItemTarget' => '',
        'dropdownItemRel' => '',
        'dropdownTextSize' => 'default',
        'dropdownDivided' => false,
        'dropdownShowTitle' => true,
        'showHeader' => false,
        'headerSeparator' => true,
        'showFooter' => false,
        'footerSticky' => true,
        'footerCollapsedIcon' => 'account_circle',
        'footerCollapsedCaret' => true,
        'toggleShowLabel' => false,
        'toggleLabel' => '',
    ],
    'argTypes' => [
        'ariaLabel' => ['description' => 'Accessible name for the `<nav>` landmark (the `aria-label` attribute).', 'control' => 'text', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'string']]],
        'divided' => ['description' => 'Draw a divider line between items.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']]],
        'density' => ['description' => 'Density of the navigation items on desktop: `default` (72px), `medium` (56px) or `compact` (40px). The mobile menu has a density of its own.', 'control' => 'radio', 'options' => ['default', 'medium', 'compact'], 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'SideNavDensity'], 'defaultValue' => ['summary' => 'default']]],
        'textSize' => ['description' => 'Text size of the navigation items on desktop: `default` (16px) or `small` (14px). `small` applies to the `medium` and `compact` density only.', 'control' => 'radio', 'options' => ['default', 'small'], 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'SideNavTextSize'], 'defaultValue' => ['summary' => 'default']]],
        'collapsible' => ['description' => 'Allow collapsing the desktop nav to a narrow rail.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'defaultCollapsed' => ['description' => 'Start collapsed on desktop (requires `collapsible`).', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'collapsedIconsOnly' => ['description' => 'Show icons only while collapsed, without the item labels.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'showMobileHeadingIcon' => ['description' => 'In the mobile menu, show an item\'s icon before its name in the heading of the view its subitems open in.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'tooltipDelay' => ['description' => 'Time in ms the pointer has to stay on an item of the collapsed rail before its tooltip opens. Keyboard focus opens it right away.', 'control' => 'radio', 'options' => [0, 100, 200, 300], 'table' => ['category' => 'sidenav', 'type' => ['summary' => '0 | 100 | 200 | 300'], 'defaultValue' => ['summary' => '300']]],
        'showSecondaryOverlay' => ['description' => 'Dims the page behind an open secondary sidenav; without it, a click on the page closes the secondary sidenav only if it moves focus there.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']]],
        'backToMainMenuLabel' => ['description' => 'Text of the mobile \'back to main menu\' button; defaults to the translated label.', 'control' => 'text', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'string']]],
        'backToParentMenuLabel' => ['description' => 'Text of the mobile \'back to parent menu\' button; defaults to the parent item\'s text.', 'control' => 'text', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'string']]],
        'mobile' => ['description' => 'Port-only: renders the mobile layout. Angular switches to it below `desktopBreakpoint` at runtime; a server render cannot (CONVENTIONS.md §7), so `mobile` is a prop. Open the drawer with the toggle.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'itemSelected' => ['name' => 'selected', 'description' => 'Is navigation item selected', 'control' => 'boolean', 'table' => ['category' => 'sidenav-item', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'itemIcon' => ['name' => 'icon', 'description' => 'Name of the item icon', 'control' => 'text', 'table' => ['category' => 'sidenav-item', 'type' => ['summary' => 'string']]],
        'itemHref' => ['name' => 'href', 'description' => 'URL of a plain `<a href>` link.', 'control' => 'text', 'table' => ['category' => 'sidenav-item', 'type' => ['summary' => 'string']]],
        'itemRoute' => ['name' => 'route', 'description' => 'Router link upstream; rendered as a plain href here, taking precedence over `href`.', 'control' => 'text', 'table' => ['category' => 'sidenav-item', 'type' => ['summary' => 'string']]],
        'itemTarget' => ['name' => 'target', 'description' => 'Where the link opens, e.g. `_blank` for a new tab. Applies when the item is a link.', 'control' => 'text', 'table' => ['category' => 'sidenav-item', 'type' => ['summary' => 'string']]],
        'itemRel' => ['name' => 'rel', 'description' => 'The `rel` attribute of the link. With `target="_blank"` it defaults to `noopener noreferrer`.', 'control' => 'text', 'table' => ['category' => 'sidenav-item', 'type' => ['summary' => 'string']]],
        'itemCollapsedLabel' => ['name' => 'collapsedLabel', 'description' => 'Shorter label shown on the collapsed rail.', 'control' => 'text', 'table' => ['category' => 'sidenav-item', 'type' => ['summary' => 'string']]],
        'itemDefaultOpen' => ['name' => 'defaultOpen', 'description' => 'Whether the dropdown starts expanded on the expanded desktop nav; unset, it follows `selected`.', 'control' => 'radio', 'options' => ['unset', 'true', 'false'], 'table' => ['category' => 'sidenav-item', 'type' => ['summary' => 'boolean']]],
        'dropdownItemSelected' => ['name' => 'selected', 'description' => 'Is navigation item selected', 'control' => 'boolean', 'table' => ['category' => 'sidenav-dropdown-item', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'dropdownItemHref' => ['name' => 'href', 'description' => 'URL of a plain `<a href>` link.', 'control' => 'text', 'table' => ['category' => 'sidenav-dropdown-item', 'type' => ['summary' => 'string']]],
        'dropdownItemRoute' => ['name' => 'route', 'description' => 'Router link upstream; rendered as a plain href here, taking precedence over `href`.', 'control' => 'text', 'table' => ['category' => 'sidenav-dropdown-item', 'type' => ['summary' => 'string']]],
        'dropdownItemTarget' => ['name' => 'target', 'description' => 'Where the link opens, e.g. `_blank` for a new tab. Applies when the item is a link.', 'control' => 'text', 'table' => ['category' => 'sidenav-dropdown-item', 'type' => ['summary' => 'string']]],
        'dropdownItemRel' => ['name' => 'rel', 'description' => 'The `rel` attribute of the link. With `target="_blank"` it defaults to `noopener noreferrer`.', 'control' => 'text', 'table' => ['category' => 'sidenav-dropdown-item', 'type' => ['summary' => 'string']]],
        'dropdownTextSize' => ['name' => 'textSize', 'description' => 'Text size of the items when they show in a secondary sidenav: `default` (16px) or `small` (14px).', 'control' => 'radio', 'options' => ['default', 'small'], 'table' => ['category' => 'sidenav-dropdown', 'type' => ['summary' => 'SideNavSecondaryTextSize'], 'defaultValue' => ['summary' => 'default']]],
        'dropdownDivided' => ['name' => 'divided', 'description' => 'Draw a line between the items when they show in a secondary sidenav.', 'control' => 'boolean', 'table' => ['category' => 'sidenav-dropdown', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'dropdownShowTitle' => ['name' => 'showTitle', 'description' => 'Show the name of the parent as the title of the secondary sidenav, whether or not the parent has its own page.', 'control' => 'boolean', 'table' => ['category' => 'sidenav-dropdown', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']]],
        'showHeader' => ['description' => 'Story-only: show a `tedi:sidenav.header`.', 'control' => 'boolean', 'table' => ['category' => 'sidenav-header', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'headerSeparator' => ['name' => 'separator', 'description' => 'Draws a line below the header.', 'control' => 'boolean', 'table' => ['category' => 'sidenav-header', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']]],
        'showFooter' => ['description' => 'Story-only: show a `tedi:sidenav.footer`.', 'control' => 'boolean', 'table' => ['category' => 'sidenav-footer', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'footerSticky' => ['name' => 'sticky', 'description' => 'Keeps the footer in view at the bottom while a long menu scrolls (a boolean here; breakpoint inputs are not ported).', 'control' => 'boolean', 'table' => ['category' => 'sidenav-footer', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']]],
        'footerCollapsedIcon' => ['name' => 'icon', 'description' => 'Name of the icon above the label.', 'control' => 'text', 'table' => ['category' => 'sidenav-footer-collapsed', 'type' => ['summary' => 'string']]],
        'footerCollapsedCaret' => ['name' => 'caret', 'description' => 'Shows a › next to the icon (visual only).', 'control' => 'boolean', 'table' => ['category' => 'sidenav-footer-collapsed', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'toggleShowLabel' => ['name' => 'showLabel', 'description' => 'Shows the label below the icon.', 'control' => 'boolean', 'table' => ['category' => 'sidenav-toggle', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'toggleLabel' => ['name' => 'label', 'description' => 'Label text; defaults to the `sidenav.toggle` translation.', 'control' => 'text', 'table' => ['category' => 'sidenav-toggle', 'type' => ['summary' => 'string']]],
    ],
])

@include('story-partials.sidenav.layout')
<tedi:sidenav.toggle :mobile="(bool) $mobile" :show-label="(bool) $toggleShowLabel" :label="$toggleLabel ?: null" />
<tedi:sidenav.overlay :mobile="(bool) $mobile" />
<div class="tedi-sidenav-demo">
    <tedi:sidenav
        :aria-label="$ariaLabel ?: null"
        :divided="(bool) $divided"
        :density="$density"
        :text-size="$textSize"
        :collapsible="(bool) $collapsible"
        :default-collapsed="(bool) $defaultCollapsed"
        :collapsed-icons-only="(bool) $collapsedIconsOnly"
        :show-mobile-heading-icon="(bool) $showMobileHeadingIcon"
        :tooltip-delay="(int) $tooltipDelay"
        :show-secondary-overlay="(bool) $showSecondaryOverlay"
        :back-to-main-menu-label="$backToMainMenuLabel ?: null"
        :back-to-parent-menu-label="$backToParentMenuLabel ?: null"
        :mobile="(bool) $mobile"
    >
        @if ($showHeader)
            <tedi:sidenav.header :separator="(bool) $headerSeparator">
                <x-slot:logo>
                    <tedi:sidenav.header-logo src="/header-logo-white.svg" alt="Süsteeminimetus" />
                </x-slot:logo>
            </tedi:sidenav.header>
        @endif
        <tedi:sidenav.list>
            <tedi:sidenav.item icon="dashboard" href="#">Minu töölaud</tedi:sidenav.item>
            <tedi:sidenav.item icon="event" href="#">Saatekirjad</tedi:sidenav.item>
            <tedi:sidenav.item icon="medication" href="#">Retseptid</tedi:sidenav.item>
            <tedi:sidenav.item
                :icon="$itemIcon ?: null"
                :href="$itemHref ?: null"
                :route="$itemRoute ?: null"
                :target="$itemTarget ?: null"
                :rel="$itemRel ?: null"
                :selected="(bool) $itemSelected"
                :collapsed-label="$itemCollapsedLabel ?: null"
                :default-open="$itemDefaultOpen === 'unset' ? null : $itemDefaultOpen === 'true'"
            >
                Tervise ajalugu
                <x-slot:dropdown>
                    <tedi:sidenav.dropdown :text-size="$dropdownTextSize" :divided="(bool) $dropdownDivided" :show-title="(bool) $dropdownShowTitle">
                        <tedi:sidenav.dropdown-item
                            :href="$dropdownItemHref ?: null"
                            :route="$dropdownItemRoute ?: null"
                            :target="$dropdownItemTarget ?: null"
                            :rel="$dropdownItemRel ?: null"
                            :selected="(bool) $dropdownItemSelected"
                        >
                            Eelmised retseptid
                        </tedi:sidenav.dropdown-item>
                        <tedi:sidenav.dropdown-item>
                            Haiguslugu
                            <x-slot:children>
                                <tedi:sidenav.dropdown-list :text-size="$dropdownTextSize" :divided="(bool) $dropdownDivided" :show-title="(bool) $dropdownShowTitle">
                                    <tedi:sidenav.dropdown-item href="#">2026</tedi:sidenav.dropdown-item>
                                    <tedi:sidenav.dropdown-item href="#">2025</tedi:sidenav.dropdown-item>
                                </tedi:sidenav.dropdown-list>
                            </x-slot:children>
                        </tedi:sidenav.dropdown-item>
                    </tedi:sidenav.dropdown>
                </x-slot:dropdown>
            </tedi:sidenav.item>
            @include('story-partials.sidenav.trailing-items')
        </tedi:sidenav.list>
        @if ($showFooter)
            <tedi:sidenav.footer :sticky="(bool) $footerSticky">
                <div>
                    <tedi:button variant="neutral-inverted" icon-end="expand_more">Mari Maasikas</tedi:button>
                </div>
                <tedi:sidenav.footer-collapsed :icon="$footerCollapsedIcon ?: 'account_circle'" :caret="(bool) $footerCollapsedCaret" aria-label="Mari Maasikas">
                    Mari
                </tedi:sidenav.footer-collapsed>
            </tedi:sidenav.footer>
        @endif
    </tedi:sidenav>
</div>
