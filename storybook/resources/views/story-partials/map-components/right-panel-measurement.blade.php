{{-- Upstream's `measurementContent` (right-panel/examples.tsx), shared by the
     RightPanel stories. React's ChoiceGroup (separated radio cards) is
     `tedi:radio-card-group`, its Checkbox `tedi:checkbox` in a label, and
     its checkbox `tooltip` a `tedi:info-button` tooltip beside it. --}}
<tedi:card borderless :border-radius="false">
    <tedi:card-content>
        <fieldset class="tedi-choice-group" style="border: 0; margin: 0; padding: 0;">
            <legend class="sr-only">Filter</legend>
            <tedi:radio-card-group class="flex flex-column align-items-start gap-2">
                @foreach (['radio-card-1' => 'Mõõda joone pikkust', 'radio-card-2' => 'Mõõda pindala', 'radio-card-3' => 'Mõõda ringina'] as $radioId => $radioLabel)
                    <tedi:radio-card variant="secondary">
                        <tedi:radio :id="$radioId" name="Map actions" :value="'value-'.$loop->iteration" :checked="$loop->first" />
                        {{ $radioLabel }}
                    </tedi:radio-card>
                @endforeach
            </tedi:radio-card-group>
        </fieldset>
        <tedi:separator color="primary" :spacing="1" />
        <tedi:vertical-spacing :size="0.5">
            <div class="flex align-items-center gap-1">
                <tedi:form.label color="primary" class="flex align-items-center gap-2">
                    <tedi:checkbox id="show-lengths" name="show-lengths" value="checkbox" />
                    Näita pikkusi
                </tedi:form.label>
                <tedi:tooltip>
                    <tedi:tooltip-trigger>
                        <tedi:info-button />
                    </tedi:tooltip-trigger>
                    <tedi:tooltip-content>This is a tooltip</tedi:tooltip-content>
                </tedi:tooltip>
            </div>
            <tedi:form.label color="primary" class="flex align-items-center gap-2">
                <tedi:checkbox id="show-angles" name="show-angles" value="checkbox" />
                Näita nurki
            </tedi:form.label>
        </tedi:vertical-spacing>
        <tedi:separator color="primary" :spacing="1" />
        <tedi:vertical-spacing :size="1">
            <div>
                <tedi:text as="p" color="secondary">Joone kogupikkus</tedi:text>
                <tedi:text as="p" modifiers="bold">345,234 km</tedi:text>
            </div>
            <div>
                <tedi:text as="p" color="secondary">Viimane jooksev lõik</tedi:text>
                <tedi:text as="p" modifiers="bold">34,23 km</tedi:text>
            </div>
        </tedi:vertical-spacing>
        <tedi:separator color="primary" :spacing="1" />
        <div class="flex" style="gap: 1.5rem">
            <tedi:button variant="secondary" icon-start="edit">Muuda</tedi:button>
            <tedi:button variant="secondary" icon-start="delete">Kustuta</tedi:button>
        </div>
    </tedi:card-content>
</tedi:card>
