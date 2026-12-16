<?php

/*
 * Backs the Community/VerticalProgress stories: upstream's Template, whose
 * `activeItem` / `completedItems` React state becomes Livewire properties.
 * The items' edit buttons dispatch `tedi:item-open`, which calls `open()`
 * (upstream's `onItemOpen={(id) => setActiveItem(id)}`); each active step's
 * Save button calls `save()`. `getItemState()` is upstream's, unchanged.
 */

use Livewire\Component;

new class extends Component
{
    /** Upstream's `items(isToggableFirst)`: the first item's `isToggable`. */
    public bool $isToggableFirst = true;

    public int $activeItem = 0;

    public array $completedItems = [];

    public array $items = [
        'Step one',
        'Step two',
        'Step three is longer heading',
        'Step four',
    ];

    public function mount(bool $isToggableFirst = true, ?int $defaultActiveItem = null): void
    {
        $this->isToggableFirst = $isToggableFirst;
        $this->activeItem = $defaultActiveItem ?? 0;
        $this->completedItems = $defaultActiveItem ? [$defaultActiveItem - 1] : [];
    }

    public function open(int $index): void
    {
        $this->activeItem = $index;
    }

    public function save(int $index): void
    {
        $this->activeItem = $index + 1;

        if (! in_array($index, $this->completedItems, true)) {
            $this->completedItems[] = $index;
        }
    }

    public function itemState(int $index): ?string
    {
        if ($index === $this->activeItem) {
            return 'active';
        }

        if (in_array($index, $this->completedItems, true)) {
            return 'completed';
        }

        if ($this->activeItem < $index && ! in_array($index - 1, $this->completedItems, true)) {
            return 'disabled';
        }

        return null;
    }
};
?>

<div>
    <tedi:vertical-progress x-on:tedi:item-open="$wire.open($event.detail.index)">
        @foreach ($items as $index => $title)
            @php $state = $this->itemState($index); @endphp
            <tedi:vertical-progress-item
                wire:key="step-{{ $index }}"
                :index="$index"
                :state="$state"
                :is-toggable="$index === 0 ? $isToggableFirst : true"
            >
                <x-slot:title><h4>{{ $title }}</h4></x-slot:title>
                @if ($state === 'active')
                    {{-- Upstream's VerticalProgressContent: faker.lorem.paragraphs(4)
                         seeded with 123, as it first renders. --}}
                    <tedi:vertical-spacing :size="1">
                        <p>Circumvenio calamitas ipsa super curo vomer stillicidium denique. Conicio suspendo decens adulatio cubicularis taceo. Atque exercitationem exercitationem reiciendis.
Surculus perferendis suppono commodi conturbo calco claudeo quos aliquam. Curvo depulso cursim color cursim varietas. Desipio quia ancilla comes cuppedia usitas casso denuncio voro earum.
Animi trepide pax impedit conicio cognomen cur. Utique dolore sortitus occaecati quibusdam spero turbo agnosco. Careo autem mollitia allatus vae quis supra acceptus paens.
Articulus argumentum sub comis stultus iste creta. Turba contabesco adimpleo cogo cubicularis sufficio vulnero constans tempus optio. Arcus cubitum caput coniecto dolores sophismata amiculum aperte.</p>
                        <tedi:button wire:click="save({{ $index }})">Save</tedi:button>
                    </tedi:vertical-spacing>
                @endif
            </tedi:vertical-progress-item>
        @endforeach
    </tedi:vertical-progress>
</div>
