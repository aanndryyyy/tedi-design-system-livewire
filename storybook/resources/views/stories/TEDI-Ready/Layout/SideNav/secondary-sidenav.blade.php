@storybook([
    'name' => 'Secondary sidenav',
    'order' => 17,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'args' => [],
])

@include('story-partials.sidenav.variation-styles')
<style>
    .tedi-sidenav.tedi-sidenav-secondary-example {
        width: var(--navigation-vertical-item-width-default);
        min-height: auto;
        background: transparent;
    }

    /* The rail: its collapse button and the item's own button. */
    .tedi-sidenav-secondary-example .tedi-sidenav__collapse,
    .tedi-sidenav-secondary-example .tedi-sidenav-item > :not(.tedi-sidenav-dropdown-wrapper) {
        display: none;
    }

    .tedi-sidenav-secondary-example .tedi-sidenav-dropdown-wrapper--secondary.tedi-sidenav-dropdown-wrapper--open {
        position: static;
        width: 100%;
        min-height: 22.5rem;
    }
</style>
@include('story-partials.sidenav.desktop-only')
<div class="tedi-sidenav-desktop-only">
    <tedi:text as="h3" modifiers="h4">Subitems</tedi:text>
    <div class="tedi-sidenav-variations">
        @include('story-partials.sidenav.secondary-panel', ['label' => 'Without subitems', 'rows' => 'plain'])
        @include('story-partials.sidenav.secondary-panel', ['label' => 'With subitems', 'rows' => 'nested'])
        @include('story-partials.sidenav.secondary-panel', ['label' => 'Parent is clickable', 'rows' => 'nested-link', 'parentLink' => true])
    </div>
    <tedi:text as="h3" modifiers="h4" class="tedi-sidenav-variations--next">Show title</tedi:text>
    <div class="tedi-sidenav-variations">
        @include('story-partials.sidenav.secondary-panel', ['label' => 'True', 'rows' => 'plain'])
        @include('story-partials.sidenav.secondary-panel', ['label' => 'False', 'rows' => 'plain', 'showTitle' => false])
    </div>
</div>
