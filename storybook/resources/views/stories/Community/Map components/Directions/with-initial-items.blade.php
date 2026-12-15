@storybook([
    'name' => 'With Initial Items',
    'order' => 2,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Map-Design-System?node-id=868-96921&m=dev',
])

{{--
    Upstream's story keeps the stops in React state: see
    storybook/resources/views/livewire/map-directions-stops.blade.php.
--}}
<livewire:map-directions-stops story="with-initial-items" />
