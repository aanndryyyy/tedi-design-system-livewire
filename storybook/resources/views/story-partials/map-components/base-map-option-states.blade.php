{{-- Upstream's OptionStatesTemplate (base-map-selection.stories.tsx): one row
     per state, the state's name in a bold `md={2}` column and the option, with
     the state as its id, beside it. Hover / Focus come from the pseudo-states
     addon (`#Hover`, `#Focus`); Selected and Disabled are props. Upstream's
     bootstrap Row / Col are flex divs here (the Angular grid has no
     `col-md-2`). Expects: $states, $type, $title, $src, $alt, $multiple. --}}
<tedi:vertical-spacing :size="0.5">
    @foreach ($states as $state)
        <div style="display: flex; flex-wrap: wrap; margin-right: -12px; margin-left: -12px">
            <div style="flex: 0 0 auto; width: 16.667%; padding: 0 12px" class="flex align-items-center"><tedi:text as="p" modifiers="bold">{{ $state }}</tedi:text></div>
            <div style="flex: 1 0 0%; padding: 0 12px" class="flex align-items-center gap-3">
                <tedi:base-map-selection-option
                    :id="$state"
                    :type="$type"
                    :title="$title"
                    :multiple="(bool) ($multiple ?? false)"
                    :selected="$state === 'Selected'"
                    :disabled="$state === 'Disabled'"
                ><img src="{{ $src }}" alt="{{ $alt }}"></tedi:base-map-selection-option>
            </div>
        </div>
    @endforeach
</tedi:vertical-spacing>
