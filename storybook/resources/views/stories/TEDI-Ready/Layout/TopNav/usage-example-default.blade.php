@storybook([
    'name' => 'Usage example: default',
    'order' => 11,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [],
    'argTypes' => [],
])

{{-- A page with a header above the navigation. Upstream's mobile menu (opened
     from the header's sidenav toggle below md) is not ported. --}}
@include('story-partials.top-nav.page-header')
<tedi:top-nav aria-label="Peamenüü">
    @include('story-partials.top-nav.family-items')
</tedi:top-nav>
