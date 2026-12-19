{{-- sidenav.stories.ts `trailingItems`; `$settings` replaces the last item (`collapsedItems`). --}}
@php $short = $shortLabels ?? false; @endphp
<tedi:sidenav.item icon="dentistry" href="#" :collapsed-label="$short ? 'Hambad' : null">Hammaste tervis</tedi:sidenav.item>
<tedi:sidenav.item icon="vaccines" href="#" :collapsed-label="$short ? 'Vaktsiinid' : null">Vaktsineerimine</tedi:sidenav.item>
<tedi:sidenav.item icon="content_paste" href="#" :collapsed-label="$short ? 'Tõendid' : null">Tervisetõendid</tedi:sidenav.item>
<tedi:sidenav.item icon="business_center" href="#">Töövõime</tedi:sidenav.item>
<tedi:sidenav.item icon="credit_card" href="#">Raviarved</tedi:sidenav.item>
@if ($settingsWithDropdown ?? false)
    <tedi:sidenav.item icon="settings">
        Minu seaded
        <x-slot:dropdown>
            <tedi:sidenav.dropdown>
                <tedi:sidenav.dropdown-item href="#">Profiil</tedi:sidenav.dropdown-item>
                <tedi:sidenav.dropdown-item href="#">Teavitused</tedi:sidenav.dropdown-item>
                <tedi:sidenav.dropdown-item href="#">Volitused</tedi:sidenav.dropdown-item>
            </tedi:sidenav.dropdown>
        </x-slot:dropdown>
    </tedi:sidenav.item>
@else
    <tedi:sidenav.item icon="settings" href="#" :collapsed-label="$short ? 'Seaded' : null">Minu seaded</tedi:sidenav.item>
@endif
