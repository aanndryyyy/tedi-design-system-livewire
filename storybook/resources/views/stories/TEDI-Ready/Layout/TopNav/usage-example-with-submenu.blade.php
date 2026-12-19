@storybook([
    'name' => 'Usage example: with submenu',
    'order' => 12,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [],
    'argTypes' => [],
])

{{-- A page with a header above the navigation. Upstream's mobile menu (opened
     from the header's sidenav toggle below md) is not ported. --}}
@include('story-partials.top-nav.page-header')
@php $data = require resource_path('views/story-partials/top-nav/data.php'); @endphp
<tedi:top-nav aria-label="Peamenüü">
    @include('story-partials.top-nav.family-items', ['groups' => $data['familyGroups'], 'selected' => 'Kooselu registreerimine'])
    <x-slot:submenu>
        <tedi:top-nav-submenu for="perekond">
            @include('story-partials.top-nav.groups', ['groups' => $data['familyGroups'], 'selected' => 'Kooselu registreerimine'])
        </tedi:top-nav-submenu>
    </x-slot:submenu>
</tedi:top-nav>
