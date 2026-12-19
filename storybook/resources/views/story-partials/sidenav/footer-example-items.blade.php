{{-- sidenav.stories.ts `standardItems`, `logInItems` or `slotItems`, by $items. --}}
@if ($items === 'log-in')
    <tedi:sidenav.item icon="event" href="#">Broneeringud</tedi:sidenav.item>
    <tedi:sidenav.item icon="medication" href="#">Kõik teenused</tedi:sidenav.item>
    <tedi:sidenav.item icon="business_center" href="#">Töövõime</tedi:sidenav.item>
@elseif ($items === 'slot')
    <tedi:sidenav.group-title>Analüüs</tedi:sidenav.group-title>
    <tedi:sidenav.item icon="dashboard" href="#">Raportid</tedi:sidenav.item>
    <tedi:sidenav.item icon="event" href="#">Kokkuvõte</tedi:sidenav.item>
    <tedi:sidenav.group-title>Halda</tedi:sidenav.group-title>
    <tedi:sidenav.item icon="medication" href="#">Projektid</tedi:sidenav.item>
    <tedi:sidenav.item icon="account_circle" href="#">Kliendid</tedi:sidenav.item>
    <tedi:sidenav.item icon="dentistry" href="#">Kasutajad</tedi:sidenav.item>
    <tedi:sidenav.item icon="vaccines" href="#">Arved</tedi:sidenav.item>
    <tedi:sidenav.item icon="content_paste" href="#">Integratsioonid</tedi:sidenav.item>
@else
    @include('story-partials.sidenav.standard-items')
@endif
