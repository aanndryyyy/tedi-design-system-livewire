@storybook([
    'name' => 'Sticky',
    'order' => 17,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [],
    'argTypes' => [],
])

<style>
    .story-top-nav-content { padding: var(--layout-grid-gutters-16); }
    .story-top-nav-sticky { position: sticky; top: 0; z-index: var(--z-index-sticky); }
</style>

<div class="story-top-nav-sticky">
    @include('story-partials.top-nav.page-header')
    <tedi:top-nav aria-label="Peamenüü">
        @include('story-partials.top-nav.family-items')
    </tedi:top-nav>
</div>
<div class="story-top-nav-content">
    @for ($row = 1; $row <= 80; $row++)
        <tedi:text>Sisu rida {{ $row }}</tedi:text>
    @endfor
</div>
