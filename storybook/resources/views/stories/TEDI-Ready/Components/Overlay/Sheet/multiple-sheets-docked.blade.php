@storybook([
    'name' => 'Multiple Sheets Docked',
    'order' => 8,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.102.102?node-id=65376-125297&m=dev',
    'args' => [],
])

{{-- Upstream's multiSheetExample(true): the sheets open collapsed, docked in the group. --}}
<div class="flex flex-column gap-4">
    @foreach ([
        ['Default, heading left', 'default', 'start'],
        ['Default, heading center', 'default', 'center'],
        ['Brand, heading left', 'brand', 'start'],
        ['Brand, heading center', 'brand', 'center'],
    ] as $index => [$caption, $variant, $titlePosition])
        @include('story-partials.sheet.multi-sheet-group', ['n' => $index + 5, 'caption' => $caption, 'variant' => $variant, 'titlePosition' => $titlePosition, 'docked' => true, 'initiallyOpen' => false])
    @endforeach
</div>
