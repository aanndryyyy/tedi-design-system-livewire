@storybook([
    'name' => 'Has groups',
    'order' => 14,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'args' => [],
])

@include('story-partials.sidenav.variation-styles')
@include('story-partials.sidenav.desktop-only')
<div class="tedi-sidenav-desktop-only">
    <div class="tedi-sidenav-variations">
        @foreach (['Expanded' => false, 'Collapsed' => true] as $label => $collapsed)
            <div class="tedi-sidenav-variations__cell">
                <div class="tedi-sidenav-variations__label">{{ $label }}</div>
                <div class="tedi-sidenav-variations__body">
                    <tedi:sidenav
                        :aria-label="'Main navigation, '.$label"
                        :collapsible="true"
                        :default-collapsed="$collapsed"
                        :divided="$collapsed"
                        density="compact"
                        text-size="small"
                    >
                        <tedi:sidenav.list>
                            <tedi:sidenav.group-title>Tervis</tedi:sidenav.group-title>
                            <tedi:sidenav.item icon="dashboard" href="#">Minu töölaud</tedi:sidenav.item>
                            <tedi:sidenav.item icon="account_circle" href="#">Minu andmed</tedi:sidenav.item>
                            <tedi:sidenav.item icon="event" href="#">Saatekirjad</tedi:sidenav.item>
                            <tedi:sidenav.item icon="medication" href="#">Retseptid</tedi:sidenav.item>
                            <tedi:sidenav.item icon="dentistry" href="#">Hammaste tervis</tedi:sidenav.item>
                            <tedi:sidenav.item icon="vaccines" href="#">Vaktsineerimine</tedi:sidenav.item>
                            <tedi:sidenav.item icon="content_paste" href="#">Tervisetõendid</tedi:sidenav.item>
                            <tedi:sidenav.item icon="business_center" href="#">Töövõime</tedi:sidenav.item>
                            <tedi:sidenav.group-title>Üldine</tedi:sidenav.group-title>
                            <tedi:sidenav.item icon="credit_card" href="#">Raviarved</tedi:sidenav.item>
                            <tedi:sidenav.item icon="settings" href="#">Minu seaded</tedi:sidenav.item>
                        </tedi:sidenav.list>
                    </tedi:sidenav>
                </div>
            </div>
        @endforeach
    </div>
</div>
