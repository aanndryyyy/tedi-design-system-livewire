@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=427-91631&m=dev',
    'args' => [
        'selectAllLabel' => 'Kõik kihid',
    ],
    'argTypes' => [
        'selectAllLabel' => ['control' => 'text', 'description' => 'Optional label text for the "Select All" master checkbox.', 'table' => ['defaultValue' => ['summary' => 'Kõik kihid']]],
    ],
])

@php
    $layers = [
        ['id' => 'boundary', 'label' => 'KÜ piiripunktid', 'type' => 'checkbox', 'defaultChecked' => true, 'value' => 'boundary', 'name' => 'boundary'],
        [
            'id' => 'show-on-map', 'label' => 'Kuva kaardil', 'type' => 'checkbox', 'value' => 'show-on-map', 'name' => 'show-on-map',
            'children' => [[
                'id' => 'select-tunnus', 'label' => '', 'type' => 'select', 'placeholder' => 'Tunnus',
                'defaultValue' => ['label' => 'Tunnus', 'value' => 'tunnus'],
                'options' => [['label' => 'Tunnus', 'value' => 'tunnus'], ['label' => 'Koordinaat', 'value' => 'koordinaat'], ['label' => 'Piir', 'value' => 'piir']],
            ]],
        ],
        ['id' => 'ownership', 'label' => 'KÜ omandivorm', 'type' => 'checkbox', 'defaultChecked' => true, 'value' => 'ownership', 'name' => 'ownership'],
        ['id' => 'purpose', 'label' => 'KÜ sihtotstarbe järgi', 'type' => 'checkbox', 'value' => 'purpose', 'name' => 'purpose'],
    ];
@endphp

<tedi:map-layer :items="$layers" :select-all-label="$selectAllLabel" />
