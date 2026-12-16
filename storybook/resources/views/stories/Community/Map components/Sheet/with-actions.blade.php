@storybook([
    'name' => 'With Actions',
    'order' => 3,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Map-Design-System?node-id=251-42756&m=dev',
    'args' => [
        'title' => 'Sheet with Actions',
        'side' => 'bottom',
    ],
    'argTypes' => [
        'title' => ['control' => 'text', 'description' => 'Optional title displayed in the sheet header, rendered as an H6 heading.'],
        'side' => ['control' => 'radio', 'options' => ['bottom', 'top'], 'description' => 'Determines which edge of the screen the sheet attaches to.', 'table' => ['defaultValue' => ['summary' => 'bottom']]],
    ],
])

{{-- Upstream's story state `hasActiveActions` is the sheet scope's
     `activeActions`, which the action button flips. --}}
<div style="height: 500px; position: relative;" x-data="{ isOpen: false }">
    <tedi:button x-on:click="isOpen = true">Open Sheet with Actions</tedi:button>
    <tedi:map-sheet x-model="isOpen" :title="$title" :side="$side" has-active-actions>
        <x-slot:actions>
            <tedi:button
                size="small"
                variant="primary"
                icon-start="edit"
                icon-only
                aria-label="Actions"
                x-bind:class="{ 'tedi-button--primary': activeActions, 'tedi-button--neutral': ! activeActions }"
                x-on:click="activeActions = ! activeActions"
                x-effect="$el.querySelector('tedi-icon').textContent = activeActions ? 'edit' : 'warning'"
            />
        </x-slot:actions>
        <tedi:card borderless>
            <tedi:card-content>
                <tedi:vertical-spacing :size="1">
                    <tedi:text as="p">This sheet has additional actions in the header.</tedi:text>
                    <tedi:text as="p">Current state: <span x-text="activeActions ? 'Active' : 'Inactive'">Active</span></tedi:text>
                </tedi:vertical-spacing>
            </tedi:card-content>
        </tedi:card>
    </tedi:map-sheet>
</div>
