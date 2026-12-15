@storybook([
    'name' => 'With Footer',
    'order' => 2,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Map-Design-System?node-id=251-42756&m=dev',
    'args' => [
        'title' => 'Sheet with Footer',
        'side' => 'bottom',
    ],
    'argTypes' => [
        'title' => ['control' => 'text', 'description' => 'Optional title displayed in the sheet header, rendered as an H6 heading.'],
        'side' => ['control' => 'radio', 'options' => ['bottom', 'top'], 'description' => 'Determines which edge of the screen the sheet attaches to.', 'table' => ['defaultValue' => ['summary' => 'bottom']]],
    ],
])

<div style="height: 500px; position: relative;" x-data="{ isOpen: false }">
    <tedi:button x-on:click="isOpen = true">Open Sheet with Footer</tedi:button>
    <tedi:map-sheet x-model="isOpen" :title="$title" :side="$side">
        <tedi:card borderless>
            <tedi:card-content>
                <tedi:vertical-spacing :size="1">
                <tedi:form-field><x-slot:label><tedi:form.label for="sheet-first-name">First name</tedi:form.label></x-slot:label> <tedi:text-field id="sheet-first-name" placeholder="Enter first name" /></tedi:form-field>
                <tedi:form-field><x-slot:label><tedi:form.label for="sheet-last-name">Last name</tedi:form.label></x-slot:label> <tedi:text-field id="sheet-last-name" placeholder="Enter last name" /></tedi:form-field>
                </tedi:vertical-spacing>
            </tedi:card-content>
        </tedi:card>
        <x-slot:footer>
            <tedi:card borderless>
                <tedi:card-content>
                    <div class="flex justify-content-end" style="gap: 1rem">
                        <tedi:button variant="neutral" x-on:click="isOpen = false">Cancel</tedi:button>
                        <tedi:button x-on:click="isOpen = false">Save</tedi:button>
                    </div>
                </tedi:card-content>
            </tedi:card>
        </x-slot:footer>
    </tedi:map-sheet>
</div>
