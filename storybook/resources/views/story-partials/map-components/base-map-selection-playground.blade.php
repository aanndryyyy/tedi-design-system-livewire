{{-- Upstream's PlaygroundTemplate / ManyOptionsTemplate
     (base-map-selection.stories.tsx): the active map is story state, so here
     it is an Alpine `active` in a `display: contents` wrapper. Each option's
     click sets it (upstream's onSelect) and its `selected` class and
     `aria-pressed` follow it; so does the trigger thumbnail. The
     transparency is the component's own (upstream's story state).
     Expects: $id, $title, $multiple, $showTransparency, and optionally $maps
     (each `id`, `title`, `src`, and optionally `multiple`, `disabled`,
     `tooltipText`, `tooltipType`); without it, upstream's MAPS. --}}
@php
    $mapImg = 'https://snazzy-maps-cdn.azureedge.net/assets/72543-assassins-creed-iv.png';
    $historicalImg = 'https://snazzy-maps-cdn.azureedge.net/assets/8097-wy.png';
    $maps ??= [
        ['id' => 'streets', 'title' => 'Kaart', 'src' => $mapImg],
        ['id' => 'satellite', 'title' => 'Satelliit', 'src' => $historicalImg, 'multiple' => true],
        ['id' => 'hybrid', 'title' => 'Hübriid', 'src' => $mapImg, 'disabled' => true, 'tooltipText' => 'Error test', 'tooltipType' => 'error'],
        ['id' => 'test2', 'title' => 'Test 2 test', 'src' => $mapImg],
        ['id' => 'test3', 'title' => 'Test 3', 'src' => $mapImg, 'tooltipText' => 'Info test', 'tooltipType' => 'info'],
    ];
    $first = $maps[0];
    $sources = collect($maps)->mapWithKeys(fn ($map) => [$map['id'] => ['src' => $map['src'], 'title' => $map['title']]])->all();
@endphp
<div style="display: contents" x-data="{ active: @js($first['id']), maps: @js($sources) }">
    <tedi:base-map-selection :id="$id" :title="$title" :multiple="(bool) $multiple" :show-transparency="(bool) $showTransparency">
        <x-slot:content><img src="{{ $first['src'] }}" alt="{{ $first['title'] }}" x-bind:src="maps[active].src" x-bind:alt="maps[active].title"></x-slot:content>
        @foreach ($maps as $map)
            <tedi:base-map-selection-option
                :id="$map['id']"
                type="selection"
                :title="$map['title']"
                :multiple="$map['multiple'] ?? false"
                :disabled="$map['disabled'] ?? false"
                :selected="$loop->first"
                :tooltip-text="$map['tooltipText'] ?? null"
                :tooltip-type="$map['tooltipType'] ?? 'info'"
                x-on:click="active = '{{ $map['id'] }}'"
                x-bind:class="{ 'tedi-base-map-selection--selected': active === '{{ $map['id'] }}' }"
                x-bind:aria-pressed="active === '{{ $map['id'] }}' ? 'true' : 'false'"
            ><img src="{{ $map['src'] }}" alt="{{ $map['title'] }}"></tedi:base-map-selection-option>
        @endforeach
    </tedi:base-map-selection>
</div>
