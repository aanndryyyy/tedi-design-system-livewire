{{-- sidenav.stories.ts `standardItems`; with $shortLabels, `shortLabelItems`. --}}
@include('story-partials.sidenav.leading-items')
<tedi:sidenav.item icon="account_circle" href="#" :collapsed-label="($shortLabels ?? false) ? 'Ajalugu' : null">Tervise ajalugu</tedi:sidenav.item>
@include('story-partials.sidenav.trailing-items')
