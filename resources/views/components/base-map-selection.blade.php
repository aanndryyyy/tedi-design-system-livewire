{{--
    TEDI Base Map Selection.
    Port of `BaseMapSelection` in
    react/src/community/components/map-components/base-map-selection/base-map-selection.tsx
    (CONVENTIONS.md §13; `base-map-selection` keeps its name, §13.8).

    The map's base layer picker: a trigger showing the active base map's
    thumbnail opens a popover of `tedi:base-map-selection-option`s and, with
    `show-transparency`, a transparency slider with a number field.

        <tedi:base-map-selection id="basemap" title="Aluskaardid" :multiple="true">
            <x-slot:content><img src="…" alt="Kaart"></x-slot:content>
            <tedi:base-map-selection-option id="streets" title="Kaart" :selected="true">
                <img src="…" alt="Kaart">
            </tedi:base-map-selection-option>
            …
        </tedi:base-map-selection>

    TRIGGER. From the `md` breakpoint up it is upstream's `<Button noStyle>`:
    a `<button>` with the `id`, `tedi-btn--no-style
    tedi-base-map-selection__wrapper tedi-base-map-selection--button`
    (+ `--multiple`) and `no-print`, holding the `content` slot in an
    `aria-hidden` `tedi-base-map-selection__content` div and the title in a
    `tedi-base-map-selection__title` div. Below `md` it is a `tedi:map-button`
    with the `map` icon (size 24), the dropdown corner arrow, the title as its
    hidden label, no tooltip, and `--selected` while the popover is open.
    Upstream renders one or the other off a JS breakpoint; the port renders
    both and shows one (`x-show` off `tediBaseMapSelection`'s `mobile`; the
    server render shows the thumbnail trigger). Only the shown one is in the
    tab order, and both carry `aria-haspopup="dialog"` and a live
    `aria-expanded`, as upstream's popover reference props; the `id` goes on
    the thumbnail trigger only, so it stays unique (upstream's is on
    whichever is rendered).

    The two triggers sit in a `<span>` the popover anchors to (`x-ref`
    `trigger`), which upstream has not, besides `tedi:popover`'s own
    `<tedi-popover>` element: upstream's popover is portalled.

    POPOVER. `tedi:popover` placed `top-start`, flipping when it does not fit
    (upstream's floating-ui flips), with React's `medium` content width: a
    `tedi-base-map-selection__options` div around the default slot, then with
    `show-transparency` the `tedi-base-map-selection__transparency` div around
    a `tedi:slider` (0–100, "0%" / "100%" range labels, `aria-label`
    `tedi::tedi.baseMapSelection.transparency`) whose addon is a
    `tedi-base-map-selection__transparency-field` div around a
    `tedi:input-group` with a hidden label, a number `tedi:text-field`
    (`id` `<id>-transparency`) and a `%` suffix. Upstream's slider, input
    group and field are React's; these are the Angular ones, which draw the
    same controls. The dialog is labelled by the thumbnail trigger (its
    `id`), which carries the title. Opening moves focus to the first option, as upstream's
    FloatingFocusManager does; Escape and an outside click close it and
    return focus to the trigger.

    TRANSPARENCY. `transparency` is the initial value (upstream's
    `defaultTransparency`), clamped to 0–100. `x-model` / `wire:model` on the
    tag make it controlled (`x-modelable="transparency"`), and every change
    dispatches `tedi:transparency-change` (`detail.value`). The slider and
    the field follow each other, as upstream.

    The root is a `display: contents` div carrying the Alpine scope and every
    other attribute (`class`, `x-model`, …); upstream has no element there.
--}}
@props([
    /** Title of the trigger, and its accessible name. */
    'title' => '',
    /** id of the trigger button; the transparency field's id is derived from it. */
    'id' => null,
    /** Draw the "stacked" trigger (multiple base maps). Desktop trigger only. */
    'multiple' => false,
    /** Render the transparency slider at the bottom of the popover. */
    'showTransparency' => false,
    /** Initial transparency, 0–100 (upstream's defaultTransparency). */
    'transparency' => 0,
])

@php
    $id = $id ?: \Tedi\Livewire\Tedi::id('tedi-base-map-selection');
    $panelId = $id.'-popover';
    $fieldId = $id.'-transparency';
    $value = is_numeric($transparency) ? min(100, max(0, 0 + $transparency)) : 0;
    $label = __('tedi::tedi.baseMapSelection.transparency');
    $content = $content ?? '';
    $triggerAria = [
        'aria-haspopup' => 'dialog',
        'aria-expanded' => 'false',
        'x-bind:aria-expanded' => "open ? 'true' : 'false'",
        'x-bind:aria-controls' => "open ? '".$panelId."' : null",
    ];
@endphp

<div
    {{ $attributes->merge(['style' => 'display: contents']) }}
    x-data="tediBaseMapSelection(@js(['transparency' => $value]))"
    x-modelable="transparency"
>
    <tedi:popover position="top-start" :prevent-overflow="true" :container-id="$panelId" :labelled-by="$id">
        <x-slot:trigger>
            <span
                style="display: inline-flex; vertical-align: top"
                x-ref="trigger"
                x-on:click="toggle()"
                x-init="$watch('open', value => value && $nextTick(() => focusFirst($refs.panel)))"
            ><button
                type="button"
                id="{{ $id }}"
                @class([
                    'tedi-btn--no-style',
                    'tedi-base-map-selection__wrapper',
                    'tedi-base-map-selection--button',
                    'tedi-base-map-selection--multiple' => (bool) $multiple,
                    'no-print',
                ])
                {{ new \Illuminate\View\ComponentAttributeBag($triggerAria) }}
                x-show="! mobile"
            ><div class="tedi-base-map-selection__content" aria-hidden="true">{{ $content }}</div><div class="tedi-base-map-selection__title">{{ $title }}</div></button><tedi:map-button
                icon="map"
                :show-dropdown-indicator="true"
                :hide-label="true"
                :icon-size="24"
                tooltip-content=""
                aria-haspopup="dialog"
                aria-expanded="false"
                x-bind:aria-expanded="open ? 'true' : 'false'"
                x-bind:aria-controls="open ? '{{ $panelId }}' : null"
                style="display: none"
                x-show="mobile"
                x-bind:class="{ 'tedi-map-button--selected': open }"
            >{{ $title }}</tedi:map-button></span>
        </x-slot:trigger>
        <tedi:popover-content max-width="medium">
            <div class="tedi-base-map-selection__options">{{ $slot }}</div>
            @if ($showTransparency)
                <div class="tedi-base-map-selection__transparency">
                    <tedi:slider
                        :min="0"
                        :max="100"
                        :value="$value"
                        min-label="0%"
                        max-label="100%"
                        :aria-label="$label"
                        data-tedi-base-map-selection="range"
                        x-on:input="setTransparency($event.target.value)"
                    >
                        <x-slot:addon>
                            <div class="tedi-base-map-selection__transparency-field">
                                <tedi:input-group>
                                    <x-slot:label><tedi:form.label :for="$fieldId" :visually-hidden="true">{{ $label }}</tedi:form.label></x-slot:label>
                                    <tedi:text-field
                                        type="number"
                                        :id="$fieldId"
                                        :arrows-hidden="false"
                                        :value="(string) $value"
                                        data-tedi-base-map-selection="field"
                                        x-on:input="setTransparency($event.target.value)"
                                    />
                                    <x-slot:suffix>%</x-slot:suffix>
                                </tedi:input-group>
                            </div>
                        </x-slot:addon>
                    </tedi:slider>
                </div>
            @endif
        </tedi:popover-content>
    </tedi:popover>
</div>
