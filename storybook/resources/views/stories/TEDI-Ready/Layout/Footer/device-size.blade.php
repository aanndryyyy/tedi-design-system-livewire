@storybook([
    'name' => 'Device Size',
    'order' => 2,
    'status' => 'stable',
    'args' => [],
])

{{--
    Upstream's static (non-live-reload) branch: each frame loads one of the
    Device Frame Source stories in an iframe of that width, so the footer
    inside resolves its own mobileBreakpoint (see the device-frame partial).
--}}
<div style="display: grid; gap: 1.5rem">
    <tedi:text as="h4">Desktop</tedi:text>
    @include('story-partials.footer.device-frame', ['story' => 'device-frame-source', 'width' => 1138, 'height' => 232])
    <tedi:text as="h4">Tablet</tedi:text>
    @include('story-partials.footer.device-frame', ['story' => 'device-frame-source', 'width' => 871, 'height' => 256])
    <tedi:text as="h4">Mobile</tedi:text>
    <div class="flex flex-wrap align-items-start gap-3">
        @include('story-partials.footer.device-frame', ['story' => 'device-frame-source', 'label' => 'Default', 'width' => 360, 'height' => 611])
        @include('story-partials.footer.device-frame', ['story' => 'device-frame-source-accordions', 'label' => 'Compact view, accordions', 'width' => 360, 'height' => 254])
        @include('story-partials.footer.device-frame', ['story' => 'device-frame-source-accordions-open', 'label' => 'Compact view, accordions (open)', 'width' => 360, 'height' => 382])
    </div>
</div>
