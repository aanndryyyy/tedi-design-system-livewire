@storybook([
    'name' => 'Controlled Externally',
    'order' => 6,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/TEDI-Map-Components-1.1.1?node-id=830-141920&m=dev',
])

{{-- Upstream's controlled `open` + `onOpenChange`: the panel's open state is
     bound to a parent Alpine scope with x-model, and the button flips it. --}}
<div style="display: flex; align-items: flex-start; gap: 1rem; padding: 1rem;" x-data="{ open: true }">
    <tedi:map-left-panel x-model="open" hide-close-button hide-open-button>
        <x-slot:icon>@include('story-partials.map-components.left-panel-logo')</x-slot:icon>
        <x-slot:header>@include('story-partials.map-components.left-panel-header')</x-slot:header>
        @include('story-partials.map-components.left-panel-content')
        <x-slot:footer>@include('story-partials.map-components.left-panel-footer')</x-slot:footer>
    </tedi:map-left-panel>
    <tedi:button x-on:click="open = ! open"><span x-text="open ? 'Peida paneel' : 'Näita paneeli'">Peida paneel</span></tedi:button>
</div>
