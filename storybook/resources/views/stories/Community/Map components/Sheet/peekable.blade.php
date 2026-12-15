@storybook([
    'name' => 'Peekable',
    'order' => 4,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Map-Design-System?node-id=251-42756&m=dev',
    'args' => [
        'title' => 'Peekable Sheet',
        'side' => 'bottom',
    ],
    'argTypes' => [
        'title' => ['control' => 'text', 'description' => 'Optional title displayed in the sheet header, rendered as an H6 heading.'],
        'side' => ['control' => 'radio', 'options' => ['bottom', 'top'], 'description' => 'Determines which edge of the screen the sheet attaches to.', 'table' => ['defaultValue' => ['summary' => 'bottom']]],
    ],
])

<div style="height: 500px; position: relative;" x-data="{ isOpen: false }">
    <tedi:map-sheet x-model="isOpen" :title="$title" :side="$side" peek has-active-actions>
        <tedi:card borderless>
            <tedi:card-content>
                <tedi:search input-id="sheet-search" label="Search" hide-label placeholder="Search..." />
                <tedi:vertical-spacing :size="1">
                    <tedi:text as="p">Recent searches:</tedi:text>
                    <tedi:list>
                        <li>Search item 1</li>
                        <li>Search item 2</li>
                        <li>Search item 3</li>
                    </tedi:list>
                </tedi:vertical-spacing>
            </tedi:card-content>
        </tedi:card>
    </tedi:map-sheet>
    <tedi:card borderless>
        <tedi:card-content>
            <tedi:vertical-spacing :size="1">
                <tedi:text as="p">Scroll down to see the peekable sheet at the bottom.</tedi:text>
                <div><tedi:button x-on:click="isOpen = true">Open Sheet</tedi:button></div>
            </tedi:vertical-spacing>
        </tedi:card-content>
    </tedi:card>
</div>
