{{-- A tedi:sidenav.header with sidenav.stories.ts `headerLogo`, and `headerSlot` with $withSlot. --}}
<tedi:sidenav.header :separator="$separator ?? true">
    <x-slot:logo>
        <tedi:sidenav.header-logo src="/header-logo-white.svg" alt="Süsteeminimetus" />
    </x-slot:logo>
    @if ($withSlot ?? false)
        <tedi:button variant="secondary-inverted" class="w-100" icon-end="expand_more">Metsavedu OÜ</tedi:button>
    @endif
</tedi:sidenav.header>
