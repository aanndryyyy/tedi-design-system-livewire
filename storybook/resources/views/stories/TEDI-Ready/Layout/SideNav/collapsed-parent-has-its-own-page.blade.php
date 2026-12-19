@storybook([
    'name' => 'Collapsed: parent has its own page',
    'order' => 9,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'layout' => 'fullscreen',
    'args' => [
        'divided' => true,
        'density' => 'default',
        'textSize' => 'default',
        'collapsible' => true,
        'defaultCollapsed' => true,
        'mobile' => false,
    ],
    'argTypes' => [
        'divided' => ['description' => 'Draw a divider line between items.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'true']]],
        'density' => ['description' => 'Density of the navigation items on desktop: `default` (72px), `medium` (56px) or `compact` (40px). The mobile menu has a density of its own.', 'control' => 'radio', 'options' => ['default', 'medium', 'compact'], 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'SideNavDensity'], 'defaultValue' => ['summary' => 'default']]],
        'textSize' => ['description' => 'Text size of the navigation items on desktop: `default` (16px) or `small` (14px). `small` applies to the `medium` and `compact` density only.', 'control' => 'radio', 'options' => ['default', 'small'], 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'SideNavTextSize'], 'defaultValue' => ['summary' => 'default']]],
        'collapsible' => ['description' => 'Allow collapsing the desktop nav to a narrow rail.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'defaultCollapsed' => ['description' => 'Start collapsed on desktop (requires `collapsible`).', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
        'mobile' => ['description' => 'Port-only: renders the mobile layout. Angular switches to it below `desktopBreakpoint` at runtime; a server render cannot (CONVENTIONS.md §7), so `mobile` is a prop. Open the drawer with the toggle.', 'control' => 'boolean', 'table' => ['category' => 'sidenav', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']]],
    ],
])

@include('story-partials.sidenav.layout')
<tedi:sidenav.toggle :mobile="(bool) $mobile" />
<tedi:sidenav.overlay :mobile="(bool) $mobile" />
<div class="tedi-sidenav-demo">
    <tedi:sidenav
        :divided="(bool) $divided"
        :density="$density"
        :text-size="$textSize"
        :collapsible="(bool) $collapsible" :default-collapsed="(bool) $defaultCollapsed"
        :mobile="(bool) $mobile"
    >
        <tedi:sidenav.list>
            {{-- sidenav.stories.ts `collapsedItems(true)`. --}}
            @include('story-partials.sidenav.leading-items', ['shortLabels' => false, 'firstShort' => true])
            @include('story-partials.sidenav.health-history', ['groups' => true, 'parentLink' => true])
            @include('story-partials.sidenav.trailing-items')
        </tedi:sidenav.list>
    </tedi:sidenav>
</div>
