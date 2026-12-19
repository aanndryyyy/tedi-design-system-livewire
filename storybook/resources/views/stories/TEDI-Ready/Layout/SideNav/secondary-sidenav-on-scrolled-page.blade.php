@storybook([
    'name' => 'Secondary sidenav on a scrolled page',
    'order' => 19,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'layout' => 'fullscreen',
    'args' => [
        'divided' => true,
        'density' => 'default',
        'textSize' => 'default',
        'collapsible' => true,
        'defaultCollapsed' => true,
    ],
    'argTypes' => [
        'divided' => ['description' => 'Draw a divider line between items.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']]],
        'density' => ['description' => 'Density of the navigation items on desktop: `default` (72px), `medium` (56px) or `compact` (40px). The mobile menu has a density of its own.', 'control' => 'radio', 'options' => ['default', 'medium', 'compact'], 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'SideNavDensity'], 'defaultValue' => ['summary' => 'default']]],
        'textSize' => ['description' => 'Text size of the navigation items on desktop: `default` (16px) or `small` (14px). `small` applies to the `medium` and `compact` density only.', 'control' => 'radio', 'options' => ['default', 'small'], 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'SideNavTextSize'], 'defaultValue' => ['summary' => 'default']]],
        'collapsible' => ['description' => 'Allow collapsing the desktop nav to a narrow rail.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'defaultCollapsed' => ['description' => 'Start collapsed on desktop (requires `collapsible`).', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
    ],
])

@include('story-partials.sidenav.desktop-only', ['note' => 'The mobile nav has no secondary sidenav. Open this story on a screen at least 62rem wide (992px at a 16px base font size).', 'padded' => true])
<div class="tedi-sidenav-desktop-only">
    <style>
        .tedi-sidenav-scrolled-page__top,
        .tedi-sidenav-scrolled-page__main {
            padding: var(--layout-grid-gutters-24) var(--layout-grid-gutters-16);
        }

        .tedi-sidenav-scrolled-page__main {
            flex: 1;
            min-height: 150dvh;
        }
    </style>
    <div class="tedi-sidenav-scrolled-page__top">
        <tedi:text as="p">Page content above the nav. Scroll down and open "Minu seaded".</tedi:text>
    </div>
    @include('story-partials.sidenav.layout')
    <tedi:sidenav.toggle />
    <tedi:sidenav.overlay />
    <div class="tedi-sidenav-demo">
        <tedi:sidenav
            :divided="(bool) $divided"
            :density="$density"
            :text-size="$textSize"
            :collapsible="(bool) $collapsible"
            :default-collapsed="(bool) $defaultCollapsed"
        >
            <tedi:sidenav.list>
                @include('story-partials.sidenav.leading-items', ['firstShort' => true])
                @include('story-partials.sidenav.health-history', ['groups' => true])
                @include('story-partials.sidenav.trailing-items', ['settingsWithDropdown' => true])
            </tedi:sidenav.list>
        </tedi:sidenav>
        <main class="tedi-sidenav-scrolled-page__main">
            <tedi:text as="p">Page content</tedi:text>
        </main>
    </div>
</div>
