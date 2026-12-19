@storybook([
    'name' => 'Usage example: slot end with tag',
    'order' => 15,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [],
    'argTypes' => [],
])

{{-- A page with a header above the navigation. Upstream's mobile menu (opened
     from the header's sidenav toggle below md) is not ported. --}}
@include('story-partials.top-nav.page-header')
<tedi:top-nav aria-label="Peamenüü">
    <tedi:top-nav-item href="#">
        Töölaud
        <x-slot:end><tedi:tag>Uus</tedi:tag></x-slot:end>
    </tedi:top-nav-item>
    <tedi:top-nav-item href="#">Taotlused</tedi:top-nav-item>
    <tedi:top-nav-item href="#">Dokumendid</tedi:top-nav-item>
    <tedi:top-nav-item href="https://www.tedi.ee" target="_blank" icon-right="arrow_outward">Haridus</tedi:top-nav-item>
</tedi:top-nav>
