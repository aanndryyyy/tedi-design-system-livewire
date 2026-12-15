@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Map-Design-System?node-id=251-42756&m=dev',
    'args' => [
        'title' => 'Default Sheet',
        'side' => 'bottom',
    ],
    'argTypes' => [
        'title' => ['control' => 'text', 'description' => 'Optional title displayed in the sheet header, rendered as an H6 heading.'],
        'side' => ['control' => 'radio', 'options' => ['bottom', 'top'], 'description' => 'Determines which edge of the screen the sheet attaches to.', 'table' => ['defaultValue' => ['summary' => 'bottom']]],
    ],
])

{{-- Upstream's controlled `open`: the sheet is bound to the story's Alpine
     scope with x-model; the button opens it, the sheet's close and overlay
     click close it. Upstream's viewport is "mobile1"; view it narrow. --}}
<div x-data="{ isOpen: false }">
    <tedi:button x-on:click="isOpen = true">Open Sheet</tedi:button>
    <tedi:map-sheet x-model="isOpen" :title="$title" :side="$side">
        <tedi:card borderless>
            <tedi:card-content>
                <tedi:vertical-spacing :size="1">
                <tedi:form-field><x-slot:label><tedi:form.label for="sheet-name">Name</tedi:form.label></x-slot:label> <tedi:text-field id="sheet-name" placeholder="Enter your name" /></tedi:form-field>
                <tedi:form-field><x-slot:label><tedi:form.label for="sheet-email">Email</tedi:form.label></x-slot:label> <tedi:text-field id="sheet-email" placeholder="Enter your email" /></tedi:form-field>
                    <div><tedi:link>Additional options</tedi:link></div>
                </tedi:vertical-spacing>
            </tedi:card-content>
        </tedi:card>
    </tedi:map-sheet>
</div>
