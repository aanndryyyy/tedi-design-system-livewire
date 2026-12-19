{{-- One of sidenav.stories.ts `footerExamples`, by $key; the collapsed rail item only with $collapsed (the desktop nav). --}}
<tedi:sidenav.footer>
    @switch ($key)
        @case ('log-in')
            <div><tedi:button variant="neutral-inverted" icon-start="login">Logi sisse</tedi:button></div>
            @if ($collapsed)<tedi:sidenav.footer-collapsed icon="login">Sisene</tedi:sidenav.footer-collapsed>@endif
            @break
        @case ('profile')
            <div><tedi:button variant="neutral-inverted" icon-end="expand_more">Mari Maasikas</tedi:button></div>
            @if ($collapsed)<tedi:sidenav.footer-collapsed icon="account_circle" :caret="true" aria-label="Mari Maasikas">Mari</tedi:sidenav.footer-collapsed>@endif
            @break
        @case ('user-settings')
            <div class="flex justify-content-between align-items-center">
                <tedi:button variant="neutral-inverted" icon-end="expand_more">Mari Maasikas</tedi:button>
                @include('story-partials.sidenav.icon-button', ['icon' => 'settings', 'label' => 'Seaded'])
            </div>
            @if ($collapsed)<tedi:sidenav.footer-collapsed icon="account_circle" :caret="true" aria-label="Mari Maasikas">Mari</tedi:sidenav.footer-collapsed>@endif
            @break
        @case ('language')
            <div><tedi:button variant="neutral-inverted" icon-end="expand_more" aria-label="EN, keel: English">EN</tedi:button></div>
            @if ($collapsed)<tedi:sidenav.footer-collapsed icon="language" :caret="true" aria-label="EN, keel: English">EN</tedi:sidenav.footer-collapsed>@endif
            @break
        @case ('admin')
            <div class="flex flex-column align-items-start">
                <tedi:sidenav.group-title as="div">Halda</tedi:sidenav.group-title>
                <tedi:button variant="neutral-inverted" icon-start="settings">Seaded</tedi:button>
                <tedi:button variant="neutral-inverted" icon-start="account_circle">Minu andmed</tedi:button>
            </div>
            @if ($collapsed)<tedi:sidenav.footer-collapsed icon="settings" :caret="true">Admin</tedi:sidenav.footer-collapsed>@endif
            @break
        @case ('user-logout')
            <div class="flex justify-content-between align-items-center">
                <tedi:button variant="neutral-inverted" icon-start="account_circle">Mari Maasikas</tedi:button>
                @include('story-partials.sidenav.icon-button', ['icon' => 'logout', 'label' => 'Logi välja'])
            </div>
            @if ($collapsed)<tedi:sidenav.footer-collapsed icon="account_circle" aria-label="Mari Maasikas">Mari</tedi:sidenav.footer-collapsed>@endif
            @break
        @case ('help-logout')
            <div class="flex flex-column align-items-start">
                <tedi:button variant="neutral-inverted" icon-start="help">Abi</tedi:button>
                <tedi:button variant="neutral-inverted" icon-start="logout">Logi välja</tedi:button>
            </div>
            @if ($collapsed)<tedi:sidenav.footer-collapsed icon="logout">Välju</tedi:sidenav.footer-collapsed>@endif
            @break
    @endswitch
</tedi:sidenav.footer>
