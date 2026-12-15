@storybook([
    'name' => 'Overflow Behavior',
    'order' => 8,
    'status' => 'subset',
])

@php
    $content = [
        'healthTimeline' => 'Kronoloogiline ülevaade teie tervisesündmustest – visiidid, analüüsid ja diagnoosid on koondatud ühele ajateljele.',
        'diseaseCourse' => 'Diagnoositud haiguste ülevaade ja nende areng ajas koos ravi- ning jälgimismärkmetega.',
        'medication' => 'Teile välja kirjutatud ja väljastatud ravimite loetelu koos annuste ning manustamisperioodidega.',
        'declarations' => 'Teie tahteavaldused, näiteks elundidoonorluse ja ravisoovide kohta.',
    ];
    $tabs = [
        1 => ['Terviseteekond', 'healthTimeline'],
        2 => ['Haiguste kulg', 'diseaseCourse'],
        3 => ['Ravimite ajalugu', 'medication'],
        4 => ['Tahteavaldused', 'declarations'],
    ];
@endphp

<div class="flex flex-column gap-3">
    <tedi:text as="p" modifiers="bold">Dropdown (default)</tedi:text>
    <div style="max-width: 400px;">
        <tedi:tabs default-value="more-1">
            <tedi:tabs.list aria-label="Terviseandmed">
                @foreach ($tabs as $n => [$label])
                    <tedi:tabs.trigger :id="'more-'.$n">{{ $label }}</tedi:tabs.trigger>
                @endforeach
            </tedi:tabs.list>
            @foreach ($tabs as $n => [, $key])
                <tedi:tabs.content :id="'more-'.$n">
                    <tedi:card-content><p>{{ $content[$key] }}</p></tedi:card-content>
                </tedi:tabs.content>
            @endforeach
        </tedi:tabs>
    </div>
    <tedi:text as="p" modifiers="bold">Horizontal scroll</tedi:text>
    <div style="max-width: 400px;">
        <tedi:tabs default-value="scroll-1">
            <tedi:tabs.list aria-label="Terviseandmed" overflow-mode="scroll">
                @foreach ($tabs as $n => [$label])
                    <tedi:tabs.trigger :id="'scroll-'.$n">{{ $label }}</tedi:tabs.trigger>
                @endforeach
            </tedi:tabs.list>
            @foreach ($tabs as $n => [, $key])
                <tedi:tabs.content :id="'scroll-'.$n">
                    <tedi:card-content><p>{{ $content[$key] }}</p></tedi:card-content>
                </tedi:tabs.content>
            @endforeach
        </tedi:tabs>
    </div>
</div>
