{{--
    TEDI Map Right Panel.
    Port of `RightPanel` in
    react/src/community/components/map-components/right-panel/right-panel.tsx
    (CONVENTIONS.md §13; React's community tree). Named `map-right-panel`
    (CONVENTIONS.md §13.8).

    The map's floating stack of tool windows ("Infopäring", "Mõõtmine"): a
    `tedi:map-accordion` in expander mode, each item closable.

    API, upstream → Blade:
      `items`               `:items`, a list of `['id' => …, 'title' => …,
                            'content' => …]`; `title` and `content` are
                            strings or Htmlable (an HtmlString, a rendered
                            view), upstream's ReactNodes
      `defaultOpenItem`     `default-open-item`
      `expanderTitle`       `expander-title` (default "Toimingu aknad", as
                            upstream: untranslated)
      `renderToggleButton`  `render-toggle-button`, passed to every header
      `showCloseButton`     `show-close-button`
      `onCloseItem`         the `tedi:close-item` event, detail `{ id }`,
                            dispatched from the root after the item is gone
      `renderCloseButton`   not ported (a function); the default button is
                            always used

    MARKUP is upstream's: `<div class="tedi-right-panel">` plus
    `tedi-right-panel--single` while one item is left (upstream's
    `--multi` has no rule and is dropped by CSS Modules, and so is the
    accordion's `tedi-right-panel__accordion`), holding the accordion; each
    header carries `tedi-right-panel__accordion-header`.

    THE CLOSE BUTTON is upstream's DefaultCloseButton: `tedi:closing-button`
    with `tedi-right-panel__closer`, `small` while more than one item is
    left and default-sized for the last one, titled "Sulge aken" (hardcoded
    Estonian upstream, kept). A click removes the item from the panel and
    toggles it, as upstream, and dispatches `tedi:close-item`. Removed items
    are client state: they come back when the server re-renders the panel.
    React's `tedi-closing-button--color-primary` is the Angular closing
    button's default look.
--}}
@props([
    /** [['id' => string, 'title' => string|Htmlable, 'content' => string|Htmlable], …] */
    'items' => [],
    /** Ids of the items open at first. */
    'defaultOpenItem' => [],
    /** The collapsed bar's title. */
    'expanderTitle' => 'Toimingu aknad',
    /** Render each item's toggle button. */
    'renderToggleButton' => true,
    /** Render each item's close button. */
    'showCloseButton' => true,
])

@php
    $items = array_values((array) $items);
    $isSingle = count($items) === 1;
@endphp

<div
    {{ $attributes->class(['tedi-right-panel', 'tedi-right-panel--single' => $isSingle]) }}
    x-data="{ itemsLeft: {{ count($items) }} }"
    x-bind:class="{ 'tedi-right-panel--single': itemsLeft === 1 }"
>
    <tedi:map-accordion :default-open-item="$defaultOpenItem" expander-mode :expander-title="$expanderTitle">
        @foreach ($items as $item)
            @php $itemId = (string) $item['id']; @endphp
            <tedi:map-accordion-item :id="$itemId">
                <tedi:map-accordion-item-header class="tedi-right-panel__accordion-header" :render-toggle-button="(bool) $renderToggleButton" :title="$item['title'] ?? null">
                    @if ($showCloseButton)
                        <x-slot:close>
                            <tedi:closing-button
                                :size="$isSingle ? 'default' : 'small'"
                                class="tedi-right-panel__closer"
                                aria-label="Sulge aken"
                                x-bind:class="{ 'tedi-closing-button--small': itemsLeft !== 1 }"
                                x-on:click="toggle({{ \Illuminate\Support\Js::from($itemId) }}); const item = $el.closest('[data-name=map-accordion-item]'); const root = item.closest('.tedi-right-panel'); item.remove(); itemsLeft--; root.dispatchEvent(new CustomEvent('tedi:close-item', { detail: { id: {{ \Illuminate\Support\Js::from($itemId) }} }, bubbles: true }))"
                            />
                        </x-slot:close>
                    @endif
                </tedi:map-accordion-item-header>
                <tedi:map-accordion-item-content>{{ $item['content'] ?? '' }}</tedi:map-accordion-item-content>
            </tedi:map-accordion-item>
        @endforeach
    </tedi:map-accordion>
</div>
