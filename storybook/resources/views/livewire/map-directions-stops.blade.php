<?php

/*
 * Backs the Community/Map components/Directions stories: upstream's
 * `useState` list of stops (each a hidden-label TextField), as a Livewire
 * property. `tedi:change` hands back the ids in their new order (after a
 * drag, a removal or the swap) and `reorder()` stores them; the "add" link
 * appends a stop, as upstream's `handleAddItem` does. `story` picks the
 * upstream story: default, with-initial-items or empty.
 */

use Livewire\Component;

new class extends Component
{
    public string $story = 'default';

    /** @var array<int, array{id: string, label: string}> */
    public array $items = [];

    public int $counter = 1;

    public function mount(string $story = 'default'): void
    {
        $this->story = $story;
        $this->items = match ($story) {
            'with-initial-items' => [
                ['id' => '1', 'label' => 'Teie asukoht'],
                ['id' => '2', 'label' => 'Sihtpunkt'],
                ['id' => '3', 'label' => 'Vahepunkt'],
            ],
            'empty' => [],
            default => [
                ['id' => '1', 'label' => 'Teie asukoht'],
                ['id' => '2', 'label' => 'Sihtpunkt'],
            ],
        };
    }

    /** Upstream's `onChange={setItems}`: keep the stops in the order given. */
    public function reorder(array $ids): void
    {
        $byId = array_column($this->items, null, 'id');

        $this->items = array_values(array_filter(array_map(fn ($id) => $byId[(string) $id] ?? null, $ids)));
    }

    /** Upstream's `handleAddItem` (`String(Date.now())` ids). */
    public function add(): void
    {
        $label = $this->story === 'empty' ? 'Punkt '.$this->counter : 'Lisa punkt';
        $this->items[] = ['id' => (string) (int) floor(microtime(true) * 1000), 'label' => $label];
        $this->counter++;
    }
};
?>

<div>
    @if ($story === 'empty')
        {{-- React's VerticalSpacing defaults to 1em (Angular's to 0). The directions root is `display: contents`: a plain div takes the spacing. --}}
        <tedi:vertical-spacing :size="1">
            <div><tedi:map-directions x-on:tedi:change="$wire.reorder($event.detail.ids)">
                @foreach ($items as $item)
                    <tedi:map-directions-item :id="$item['id']" wire:key="stop-{{ $item['id'] }}">
                        <tedi:form-field><x-slot:label><tedi:form.label :for="'stop-'.$item['id']" :visually-hidden="true">{{ $item['label'] }}</tedi:form.label></x-slot:label><tedi:text-field :id="'stop-'.$item['id']" :placeholder="$item['label']" /></tedi:form-field>
                    </tedi:map-directions-item>
                @endforeach
            </tedi:map-directions></div>
            <div><tedi:link wire:click="add" icon-start="add">{{ $items === [] ? 'Lisa esimene punkt' : 'Lisa veel üks punkt' }}</tedi:link></div>
        </tedi:vertical-spacing>
    @else
        <tedi:map-directions x-on:tedi:change="$wire.reorder($event.detail.ids)">
            @foreach ($items as $item)
                <tedi:map-directions-item :id="$item['id']" wire:key="stop-{{ $item['id'] }}">
                    <tedi:form-field><x-slot:label><tedi:form.label :for="'stop-'.$item['id']" :visually-hidden="true">{{ $item['label'] }}</tedi:form.label></x-slot:label><tedi:text-field :id="'stop-'.$item['id']" :placeholder="$item['label']" /></tedi:form-field>
                </tedi:map-directions-item>
            @endforeach
        </tedi:map-directions>
        @if ($story === 'default')
            <tedi:link wire:click="add" icon-start="add">Lisa veel üks punkt</tedi:link>
        @endif
    @endif
</div>
