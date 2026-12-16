{{--
    TEDI Tabs List.
    Port of angular/src/tedi/components/navigation/tabs/tabs-list/tabs-list.component.{ts,html}

    Overflow handling is the bundled `tediTabsList` behaviour
    (resources/js/src/tabs-list.js), which measures the triggers with a
    `ResizeObserver` exactly as upstream's checkOverflow() does:

    - `overflowMode="dropdown"` (the default): while the triggers do not fit,
      `tedi-tabs-list__items--overflow` hides every trigger but the selected
      one and the "More" dropdown lists the others. The menu items are
      created on the client with `x-for` (upstream's `@for` over
      `dropdownItems()`), each holding a clone of its trigger's content, so
      the `<tedi-dropdown-content>` is `wire:ignore`d to keep a Livewire morph
      from removing them. The "More" container is `x-cloak`ed: it is
      `@if (showMore())` upstream and absent until measured.
    - `overflowMode="scroll"`: `tedi-tabs-list__items--scroll` scrolls the
      triggers, and the behaviour adds the `--fade-start` / `--fade-end`
      indicators and scrolls the active trigger into view.

    Without the bundle every trigger renders in one row and overflowing
    triggers are clipped (dropdown) or scroll without fades (scroll).
--}}
@props([
    /** Accessible label for the tablist. */
    'ariaLabel' => null,
    /** Id of the element labelling the tablist. */
    'ariaLabelledby' => null,
    /** dropdown|scroll — collapse overflowing tabs into a "More" dropdown, or scroll them horizontally. */
    'overflowMode' => 'dropdown',
    /** Label for the overflow dropdown trigger. Defaults to the `more` translation. */
    'dropdownLabel' => null,
    /** show|hide — whether the tablist is printed. `hide` adds core's `no-print` utility. */
    'printVisibility' => 'show',
])

@php
    $isScroll = $overflowMode === 'scroll';
    $itemsClass = 'tedi-tabs-list__items'.($isScroll ? ' tedi-tabs-list__items--scroll' : '');
    // Upstream's dropdown generates its id (`tedi-dropdown-N`) for the
    // trigger's id / aria-controls and the menu's aria-labelledby.
    $moreId = $isScroll ? null : \Tedi\Livewire\Tedi::id('tedi-dropdown');
@endphp

<div
    x-data="tediTabsList({ overflowMode: @js($isScroll ? 'scroll' : 'dropdown') })"
    {{ $attributes->class([
        'tedi-tabs-list',
        'no-print' => $printVisibility === 'hide',
    ]) }}
    x-bind:class="{
        'tedi-tabs-list--fade-start': tediOverflowMode === 'scroll' && tediCanScrollStart,
        'tedi-tabs-list--fade-end': tediOverflowMode === 'scroll' && tediCanScrollEnd,
    }"
>
    <div
        role="tablist"
        data-name="tabs-list"
        class="{{ $itemsClass }}"
        x-bind:class="{ 'tedi-tabs-list__items--overflow': tediShowMore() }"
        @if ($ariaLabel) aria-label="{{ $ariaLabel }}" @endif
        @if ($ariaLabelledby) aria-labelledby="{{ $ariaLabelledby }}" @endif
    >
        {{ $slot }}
    </div>

    @unless ($isScroll)
        <div class="tedi-tabs-list__more" x-show="tediShowMore()" x-cloak>
            {{-- Upstream destroys the dropdown when the tabs fit again; here it is
                 only hidden, so close it then or it reopens with the "More" button. --}}
            <tedi:dropdown
                position="bottom-end"
                :container-id="$moreId"
                x-effect="if (! tediShowMore() && open) hide(false)"
            >
                <tedi:dropdown-trigger>
                    <button type="button" class="tedi-tabs-list__more-btn">
                        {{ $dropdownLabel ?: __('tedi::tedi.more') }}
                        <tedi:icon name="expand_more" :size="18" color="inherit" />
                    </button>
                </tedi:dropdown-trigger>
                <tedi:dropdown-content dropdown-role="menu" wire:ignore>
                    <template x-for="item in tediMoreItems()" x-bind:key="item.id + '|' + item.label">
                        <tedi:dropdown-item
                            :clip-content="false"
                            :close-on-select="false"
                            x-bind:aria-disabled="item.disabled ? 'true' : null"
                            x-bind:aria-label="item.label"
                            x-on:click="tediMoreSelect(item, () => hide(true))"
                            x-on:mousedown="item.disabled && $event.preventDefault()"
                        ><span x-init="$el.replaceChildren(...tediOverflowContent(item.id))"></span></tedi:dropdown-item>
                    </template>
                </tedi:dropdown-content>
            </tedi:dropdown>
        </div>
    @endunless
</div>
