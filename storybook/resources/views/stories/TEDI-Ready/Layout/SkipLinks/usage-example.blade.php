@storybook([
    'name' => 'Usage Example',
    'order' => 3,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.109.105?node-id=65487-242481&m=dev',
    'layout' => 'fullscreen',
    'args' => [],
])

@php
    $representatives = [
        ['id' => '1', 'icon' => 'person', 'name' => 'Mari Maasikas', 'description' => '49504080934'],
    ];
@endphp

{{-- Upstream shows the header role only from lg (`*showAt`); breakpoint
     gating is not ported (CONVENTIONS.md §7), so it always renders. --}}
<div class="flex flex-column" style="min-height: 100dvh">
    <tedi:skip-links>
        <tedi:skip-link href="#usage-example-main">Liigu edasi põhisisu juurde</tedi:skip-link>
    </tedi:skip-links>
    <tedi:header>
        <tedi:sidenav.toggle />
        <tedi:header.logo href="/">
            <img src="/header-logo.svg" alt="Logo">
            <x-slot:darkLogo>
                <img src="/header-logo-white.svg" alt="Logo">
            </x-slot:darkLogo>
        </tedi:header.logo>
        <tedi:header.actions>
            <tedi:header.role
                label="Isikukood:"
                description="49504080934"
                :representatives="$representatives"
                :current-representative="$representatives[0]"
            />
            <tedi:separator axis="vertical" />
            <tedi:header.language :languages="['et' => 'EST', 'en' => 'ENG', 'ru' => 'RUS']" />
            <tedi:separator axis="vertical" />
            <tedi:header.profile>
                <tedi:link href="#" :underline="false">Minu andmed</tedi:link>
                <tedi:header.logout href="#" />
            </tedi:header.profile>
        </tedi:header.actions>
    </tedi:header>
    <tedi:sidenav.overlay />
    <div class="flex flex-fill">
        <tedi:sidenav aria-label="Peamenüü">
            <tedi:sidenav.item icon="dashboard" href="#" label="Minu töölaud">Minu töölaud</tedi:sidenav.item>
            <tedi:sidenav.item icon="calendar_today" href="#" label="Vastuvõtud ja saatekirjad">Vastuvõtud ja saatekirjad</tedi:sidenav.item>
            <tedi:sidenav.item icon="medication" href="#" label="Retseptid ja meditsiiniseadmed">Retseptid ja meditsiiniseadmed</tedi:sidenav.item>
            <tedi:sidenav.item icon="history" label="Minu tervise ajalugu" :has-dropdown="true">
                Minu tervise ajalugu
                <x-slot:dropdown>
                    <tedi:sidenav.dropdown parent-label="Minu tervise ajalugu">
                        <tedi:sidenav.dropdown-item href="#">Eelmised retseptid</tedi:sidenav.dropdown-item>
                        <tedi:sidenav.dropdown-item href="#">Haiguslugu</tedi:sidenav.dropdown-item>
                    </tedi:sidenav.dropdown>
                </x-slot:dropdown>
            </tedi:sidenav.item>
            <tedi:sidenav.item icon="dentistry" href="#" label="Hammaste tervis">Hammaste tervis</tedi:sidenav.item>
            <tedi:sidenav.item icon="vaccines" href="#" label="Vaktsineerimine">Vaktsineerimine</tedi:sidenav.item>
            <tedi:sidenav.item icon="assignment" href="#" label="Tervisetõendid ja -deklaratsioonid">Tervisetõendid ja -&#8288;deklaratsioonid</tedi:sidenav.item>
            <tedi:sidenav.item icon="business_center" href="#" label="Töövõime">Töövõime</tedi:sidenav.item>
            <tedi:sidenav.item icon="credit_card" href="#" label="Raviarved">Raviarved</tedi:sidenav.item>
            <tedi:sidenav.item icon="settings" href="#" label="Minu seaded">Minu seaded</tedi:sidenav.item>
        </tedi:sidenav>
        <main id="usage-example-main" class="flex flex-column flex-fill" style="padding: var(--layout-grid-gutters-24) var(--layout-grid-gutters-32); background-color: var(--general-surface-tertiary)">
            <tedi:vertical-spacing :size="1" class="flex flex-column flex-fill">
                <tedi:breadcrumbs :items="[['label' => 'Link', 'href' => '#'], ['label' => 'Link', 'href' => '#'], ['label' => 'Aktiivne link']]" />
                <tedi:text as="h1" modifiers="h1">Pealkiri</tedi:text>
                <tedi:text as="p">Kirjeldus</tedi:text>
                <tedi:card class="flex-fill">
                    <tedi:card-content>
                        <tedi:text as="p">On a real page, the first Tab after load shows the skip link. Here, open the story in isolation mode and press Tab, or click an empty part of the header and press Shift+Tab.</tedi:text>
                    </tedi:card-content>
                </tedi:card>
            </tedi:vertical-spacing>
        </main>
    </div>
</div>
