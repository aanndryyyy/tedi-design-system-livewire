{{--
    Upstream's `pageHeader()`, without its `button[tedi-sidenav-toggle]`: the
    top nav's mobile menu is not ported, so there is nothing for it to open.
--}}
@php
    $representatives = [
        ['id' => '1', 'icon' => 'person', 'name' => 'Mari Maasikas', 'description' => '49504080934'],
        ['id' => '2', 'icon' => 'supervised_user_circle', 'name' => 'Juulia Sarapuu', 'description' => '62004122984'],
    ];
@endphp
<tedi:header>
    <tedi:header.logo href="#">
        <img src="/header-logo.svg" alt="Logo">
        <x-slot:darkLogo>
            <img src="/header-logo-white.svg" alt="Logo">
        </x-slot:darkLogo>
    </tedi:header.logo>
    <tedi:header.actions>
        <tedi:show-at breakpoint="lg" style="display: flex; gap: inherit; align-items: center; align-self: stretch">
            <tedi:header.role
                label="Isikukood:"
                description="49504080934"
                :representatives="$representatives"
                :current-representative="$representatives[0]"
            />
            <tedi:separator axis="vertical" />
        </tedi:show-at>
        <tedi:header.language :languages="['et' => 'EST', 'en' => 'ENG', 'ru' => 'RUS']" />
        <tedi:separator axis="vertical" />
        <tedi:header.profile label="Profiil">
            <tedi:text>Mari Maasikas</tedi:text>
        </tedi:header.profile>
    </tedi:header.actions>
</tedi:header>
