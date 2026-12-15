@storybook([
    'name' => 'States',
    'order' => 8,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=2-214&m=dev',
    'args' => [
        'pseudoStates' => true,
    ],
    'argTypes' => [
        'pseudoStates' => ['table' => ['disable' => true]],
    ],
])

{{-- Upstream's TemplateColumn: one row per state, default and small sizes.
     Hover / Active / Focus come from the pseudo-states addon (`#Hover`,
     `#Active`, `#Focus`, upstream's selectors); Selected is the `selected`
     prop. Upstream gives every button in a row the same id; so does this.
     Upstream's bootstrap Row / Col (`md={1}` and two auto columns, 12px
     gutters) are flex divs: the Angular grid (`tedi:row`) has no auto-width
     column. --}}
@php
    $states = ['Default', 'Hover', 'Active', 'Focus', 'Selected'];
@endphp

<tedi:vertical-spacing :size="0.5">
    <div style="display: flex; margin-right: -12px; margin-left: -12px">
        <div style="flex: 0 0 auto; width: 8.333%; padding: 0 12px"></div>
        <div style="flex: 1 0 0%; padding: 0 12px"><tedi:text modifiers="bold">Default</tedi:text></div>
        <div style="flex: 1 0 0%; padding: 0 12px" class="text-bold"><tedi:text modifiers="bold">Small</tedi:text></div>
    </div>
    @foreach ($states as $state)
        @php $selected = $state === 'Selected'; @endphp
        <div style="display: flex; margin-right: -12px; margin-left: -12px">
            <div style="flex: 0 0 auto; width: 8.333%; padding: 0 12px" class="flex align-items-center"><tedi:text modifiers="bold">{{ $state }}</tedi:text></div>
            <div style="flex: 1 0 0%; padding: 0 12px" class="flex align-items-center gap-3">
                <tedi:map-button :id="$state" :selected="$selected">Text</tedi:map-button>
                <tedi:map-button :id="$state" icon="straighten" :selected="$selected">Text</tedi:map-button>
                <tedi:map-button :id="$state" :selected="$selected">Text</tedi:map-button>
                <tedi:map-button :id="$state" icon="straighten" :selected="$selected" hide-label>Text</tedi:map-button>
            </div>
            <div style="flex: 1 0 0%; padding: 0 12px" class="flex align-items-center gap-3">
                <tedi:map-button :id="$state" size="small" :selected="$selected">Text</tedi:map-button>
                <tedi:map-button :id="$state" size="small" icon="straighten" :selected="$selected">Text</tedi:map-button>
                <tedi:map-button :id="$state" size="small" icon="edit" :selected="$selected">Text</tedi:map-button>
                <tedi:map-button :id="$state" size="small" icon="straighten" :selected="$selected" hide-label>Text</tedi:map-button>
            </div>
        </div>
    @endforeach
</tedi:vertical-spacing>
