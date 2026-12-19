@storybook([
    'name' => 'Usage example: slot end with tags and counter',
    'order' => 16,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [],
    'argTypes' => [],
])

{{-- A page with a header above the navigation. Upstream's mobile menu (opened
     from the header's sidenav toggle below md) is not ported. --}}
@include('story-partials.top-nav.page-header')
<tedi:top-nav aria-label="Peamenüü">
    <tedi:top-nav-item href="#">Töölaud</tedi:top-nav-item>
    <tedi:top-nav-item href="#">
        Isikuandmed
        <x-slot:end><tedi:status-badge color="success" icon="check" text="Kinnitatud" /></x-slot:end>
    </tedi:top-nav-item>
    <tedi:top-nav-item href="#">Dokumendid</tedi:top-nav-item>
    <tedi:top-nav-item href="#">
        Sõnumid
        <x-slot:end><tedi:tag>3</tedi:tag></x-slot:end>
    </tedi:top-nav-item>
</tedi:top-nav>
