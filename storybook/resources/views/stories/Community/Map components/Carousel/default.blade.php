@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=1137-88336&m=dev',
    'args' => [
        'itemCountShown' => 6,
    ],
    'argTypes' => [
        'itemCountShown' => ['control' => 'number', 'description' => 'Number of items visible at once in the carousel viewport. Determines the width of each item and how many are shown side by side.', 'table' => ['category' => 'Required props']],
    ],
])

{{-- Upstream's mockChildren: ten historical base map options. --}}
<tedi:map-carousel :item-count-shown="(int) $itemCountShown">
    @foreach (range(0, 9) as $i)
        <tedi:map-carousel-item>
            <tedi:base-map-selection-option :id="'map-'.$i" type="historical" title="Ajalooline kaart"><img src="https://snazzy-maps-cdn.azureedge.net/assets/72543-assassins-creed-iv.png" alt=""></tedi:base-map-selection-option>
        </tedi:map-carousel-item>
    @endforeach
</tedi:map-carousel>
