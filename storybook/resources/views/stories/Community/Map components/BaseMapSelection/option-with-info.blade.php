@storybook([
    'name' => 'Option With Info',
    'order' => 8,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=179-24836&m=dev',
    'args' => [
        'type' => 'selection',
        'title' => 'Aluskaart',
    ],
    'argTypes' => [
        'type' => ['control' => 'select', 'options' => ['selection', 'button', 'historical'], 'description' => 'The type of the option, which controls styling.', 'table' => ['defaultValue' => ['summary' => 'selection']]],
        'title' => ['control' => 'text', 'description' => 'The title displayed within the option.', 'table' => ['category' => 'Required props']],
    ],
])

{{-- Upstream's inline render: an info option and a disabled error option,
     each in a row with a bold label (Row / Col as flex divs). --}}
@php
    $rows = [
        ['label' => 'Info', 'id' => 'info', 'title' => $title, 'disabled' => false, 'tooltipText' => 'See kaart uueneb igal aastal.', 'tooltipType' => 'info'],
        ['label' => 'Error', 'id' => 'error', 'title' => 'Pikk nimi koos infoga', 'disabled' => true, 'tooltipText' => 'Kaardikiht ei ole hetkel saadaval.', 'tooltipType' => 'error'],
    ];
@endphp

<tedi:vertical-spacing :size="0.5">
    @foreach ($rows as $row)
        <div style="display: flex; flex-wrap: wrap; margin-right: -12px; margin-left: -12px">
            <div style="flex: 0 0 auto; width: 16.667%; padding: 0 12px" class="flex align-items-center"><tedi:text as="p" modifiers="bold">{{ $row['label'] }}</tedi:text></div>
            <div style="flex: 1 0 0%; padding: 0 12px" class="flex align-items-center gap-3">
                <tedi:base-map-selection-option
                    :id="$row['id']"
                    :type="$type"
                    :title="$row['title']"
                    :disabled="$row['disabled']"
                    :tooltip-text="$row['tooltipText']"
                    :tooltip-type="$row['tooltipType']"
                ><img src="https://snazzy-maps-cdn.azureedge.net/assets/72543-assassins-creed-iv.png" alt="Base map"></tedi:base-map-selection-option>
            </div>
        </div>
    @endforeach
</tedi:vertical-spacing>
