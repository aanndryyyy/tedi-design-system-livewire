{{-- Shared body of the LeftPanel stories: upstream's LayersContent (a topic
     select and a "Kihid" map accordion of layer checkboxes). Not a story:
     Blast only scans resources/views/stories. --}}
@php
    $layers = ($many ?? false)
        ? array_map(fn ($i) => ['id' => 'Kaardikiht '.($i + 1), 'visible' => $i % 3 === 0], range(0, 49))
        : [['id' => 'Katastripiirid', 'visible' => true], ['id' => 'Aadressandmed', 'visible' => false], ['id' => 'Ortofoto', 'visible' => true]];
@endphp
<tedi:card borderless>
    <tedi:card-content :padding="0.5">
        <tedi:select
            input-id="topic-list-input"
            label="Teemakaart"
            value="yldkaart"
            :options="[['value' => 'yldkaart', 'label' => 'Üldkaart'], ['value' => 'kataster', 'label' => 'Kataster'], ['value' => 'planeeringud', 'label' => 'Planeeringud']]"
        />
    </tedi:card-content>
</tedi:card>
<tedi:map-accordion :default-open-item="['kihid']">
    <tedi:map-accordion-item id="kihid">
        <tedi:map-accordion-item-header title="Kihid" />
        <tedi:map-accordion-item-content>
            @foreach ($layers as $layer)
                <div data-layer-id="{{ $layer['id'] }}">
                    <tedi:form.label color="primary" class="flex align-items-center gap-2">
                        <tedi:checkbox :id="$layer['id']" :name="$layer['id']" :value="$layer['id']" :checked="$layer['visible']" />
                        {{ $layer['id'] }}
                    </tedi:form.label>
                </div>
            @endforeach
        </tedi:map-accordion-item-content>
    </tedi:map-accordion-item>
</tedi:map-accordion>
