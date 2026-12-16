{{--
    TEDI Map Directions.
    Port of `Directions` in
    react/src/community/components/map-components/directions/directions.tsx
    (CONVENTIONS.md §13; React's community tree). Named `map-directions` per
    CONVENTIONS.md §13.8; its items are `tedi:map-directions-item`
    (upstream's `Directions.Item` / `DirectionItem`).

    A route's stops: a vertical list of items joined by the route line, each
    with a drag handle and a remove button, and a swap button beside the list
    while it holds exactly two. The behaviour is `tediMapDirections`
    (resources/js/src/map-directions.js): pointer and keyboard reordering
    without @dnd-kit, remove, swap and dnd-kit's screen reader text.

    API, upstream → Blade:
      children (DirectionItem)  the default slot: `tedi:map-directions-item`s
      `onChange(items)`         the `tedi:change` DOM event, detail `{ ids }`
                                (the item ids in their new order), on every
                                reorder, removal and swap. The list is
                                reordered in the DOM at once; store `ids` and
                                re-render in that order to keep it (give each
                                item a `wire:key`)
      the swap button's label   `swap-label` (upstream hard-codes
                                "Vaheta asukohad"; React's label map has no
                                key for it)

    MARKUP. Upstream renders dnd-kit's hidden instructions and live region as
    siblings after `.tedi-directions`. Here a `display: contents` div carries
    the Alpine scope and `data-tedi-map-directions` (the scope the vendored
    module loads under, see map-directions.composition.scss) and holds all
    three:
      - `.tedi-directions` (plus `class`): `.tedi-directions__items` around the
        slot, then, while there are exactly two items, an unclassed div (React's
        `tedi-directions__swap-container` has no rule, so CSS Modules drop it)
        around the swap button: React's neutral icon-only `Button`
        `swap_vert`, here `tedi:button variant="neutral"` icon-only, named by
        `aria-label`, its icon at React's 18px;
      - the instructions: `<div id=… style="display: none;">`, dnd-kit's
        English text, which every handle's `aria-describedby` names. The root
        writes that id into the slot's handles server-side;
      - the live region: dnd-kit's `role="status" aria-live="assertive"
        aria-atomic="true"` div, visually hidden by the same inline style.
    The item count that decides the swap button is read from the slot for
    the server render, then kept by the behaviour.

    Every attribute but `class` goes on the root (`x-on:tedi:change`, …).

    DIVERGENCES (README): keyboard sorting works (upstream describes it but
    registers only dnd-kit's PointerSensor); no drop animation; removing an
    item moves focus to the handle of its neighbour.
--}}
@props([
    /** The swap button's accessible name. Upstream hard-codes it. */
    'swapLabel' => 'Vaheta asukohad',
])

@php
    $instructionsId = \Tedi\Livewire\Tedi::id('tedi-map-directions-instructions');

    // The handles name the instructions (dnd-kit's aria-describedby); the
    // items are rendered before this view, so the id is written in here.
    $items = (string) $slot;
    $items = preg_replace('/(\s)data-tedi-map-directions-handle(?=[\s>])/', '$1data-tedi-map-directions-handle aria-describedby="'.e($instructionsId).'"', $items);
    $count = preg_match_all('/\sdata-tedi-map-directions-item="/', $items);
@endphp

<div
    {{ $attributes->except('class') }}
    data-tedi-map-directions
    style="display: contents"
    x-data="tediMapDirections"
    x-on:pointerdown="pointerdown($event)"
    x-on:keydown="keydown($event)"
    x-on:click="click($event)"
>
    <div {{ $attributes->only('class')->class(['tedi-directions']) }}>
        <div class="tedi-directions__items">{!! $items !!}</div>
        <div x-show="count === 2" @if ($count !== 2) style="display: none" @endif>
            <tedi:button
                variant="neutral"
                :icon-only="true"
                :aria-label="$swapLabel"
                x-on:click="swap()"
            ><tedi:icon name="swap_vert" :size="18" color="inherit" /></tedi:button>
        </div>
    </div>
    <div id="{{ $instructionsId }}" style="display: none;">
    To pick up a draggable item, press the space bar.
    While dragging, use the arrow keys to move the item.
    Press space again to drop the item in its new position, or press escape to cancel.
  </div>
    <div
        data-tedi-map-directions-live
        wire:ignore
        role="status"
        aria-live="assertive"
        aria-atomic="true"
        style="position: fixed; top: 0px; left: 0px; width: 1px; height: 1px; margin: -1px; border: 0px; padding: 0px; overflow: hidden; clip: rect(0px, 0px, 0px, 0px); clip-path: inset(100%); white-space: nowrap;"
    ></div>
</div>
