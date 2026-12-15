@storybook([
    'name' => 'Vertical',
    'order' => 2,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=135-19015&m=dev',
    'args' => [
        'initialDate' => '2025-05-06T07:51:00',
        'minDate' => '2025-05-06T07:51:00',
        'maxDate' => '2025-12-30T01:39:00',
        'interval' => 'week',
        'vertical' => true,
    ],
    'argTypes' => [
        'initialDate' => ['control' => 'text', 'description' => 'The initial date where the timeline needle should be positioned. This determines the starting point of the interactive timeline cursor.', 'table' => ['category' => 'Required props']],
        'minDate' => ['control' => 'text', 'description' => 'The minimum date (start) of the timeline range. This defines the leftmost (or topmost in vertical mode) boundary of the timeline. The timeline cannot scroll or select dates before this date.', 'table' => ['category' => 'Required props']],
        'maxDate' => ['control' => 'text', 'description' => 'The maximum date (end) of the timeline range. This defines the rightmost (or bottommost in vertical mode) boundary of the timeline. The timeline cannot scroll or select dates after this date.', 'table' => ['category' => 'Required props']],
        'interval' => ['control' => 'select', 'options' => ['day', 'week', 'year'], 'description' => 'The time interval between ticks on the timeline. This affects both the density of minor ticks and the frequency of major labeled ticks.', 'table' => ['category' => 'Required props']],
        'vertical' => ['control' => 'boolean', 'description' => 'Controls the orientation of the timeline: horizontal (ticks on bottom, time flowing left-to-right) or vertical (ticks on left side, time flowing top-to-bottom, needle on right side).', 'table' => ['defaultValue' => ['summary' => 'false']]],
    ],
])

{{-- Upstream's decorator: an 800px-tall box. --}}
<div style="height: 800px">
    <tedi:map-timeline :initial-date="$initialDate" :min-date="$minDate" :max-date="$maxDate" :interval="$interval" :vertical="(bool) $vertical">
        <x-slot:popover>
            <tedi:vertical-spacing :size="1">
                <tedi:link>Autoriõiguste tekst 1</tedi:link>
                <tedi:link>Autoriõiguste tekst 2</tedi:link>
                <tedi:link>Autoriõiguste tekst 3</tedi:link>
            </tedi:vertical-spacing>
        </x-slot:popover>
    </tedi:map-timeline>
</div>
