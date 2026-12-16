{{--
    TEDI Map Info.
    Port of `MapInfo` in
    react/src/community/components/map-components/map-info/map-info.tsx
    (CONVENTIONS.md §13; React's community tree).

    The small translucent info box on a map (scale, coordinates,
    attribution). With a `popover` slot it becomes a toggle that opens a
    popover below it, with a chevron that flips while open.

    MARKUP is upstream's: a `tedi-map-info__wrapper` div (plus
    `tedi-map-info--has-popover` with a popover, and `tedi-map-info--open`
    while open) holding the content; with a popover it also starts with the
    `expand_more` / `expand_less` icon (`tedi:icon`, size 18, class
    `tedi-map-info__toggler`). `class` and other attributes go on the wrapper.

    POPOVER. Upstream passes the wrapper as `Popover.Trigger` and spreads its
    `popover` prop (PopoverContentProps) onto `Popover.Content`. Here the
    `popover` named slot is the content, and the slot's attributes
    (`title`, `show-close`, `max-width`, …) go to `tedi:popover-content`:

        <tedi:map-info>
            X: 6449200.28 Y: 47102831.38
            <x-slot:popover title="Autoriõigused">…</x-slot:popover>
        </tedi:map-info>

    The popover is `tedi:popover` placed `bottom` (React Popover's default),
    and the wrapper is its trigger: `tabindex="0"`, `aria-haspopup="dialog"`,
    live `aria-expanded` and, while open, `aria-controls` — upstream's
    floating-ui reference props, without the `role="button"` that
    `tedi:popover-trigger` adds by default (React adds none). Click, Enter and
    Space toggle it; Escape and an outside click close it. Opening moves focus
    to the popover panel and Escape returns it to the wrapper, as upstream's
    FloatingFocusManager does (`tedi:popover` alone leaves focus on its
    trigger). The wrapper sits
    inside `tedi:popover`'s `<tedi-popover>` element, which upstream does not
    have (its popover is portalled).
--}}

@php
    $popover = $popover ?? null;
    $hasPopover = $popover !== null && $popover->isNotEmpty();
@endphp

@if ($hasPopover)
    @php
        $panelId = \Tedi\Livewire\Tedi::id('tedi-map-info');
        // The slot's attributes, for tedi:popover-content. A bag handed to a
        // component keeps the keys as written, and `@props` only maps the
        // camelCase name, so the content's kebab-case props are renamed.
        $contentProps = ['maxWidth', 'showClose', 'titleId', 'containerId'];
        $contentAttributes = [];
        foreach ($popover->attributes->getAttributes() as $key => $value) {
            $camel = \Illuminate\Support\Str::camel($key);
            $contentAttributes[in_array($camel, $contentProps, true) ? $camel : $key] = $value;
        }
    @endphp
    <tedi:popover position="bottom" :container-id="$panelId">
        <x-slot:trigger>
            <tedi:popover-trigger
                tag="div"
                :interactive="false"
                {{ $attributes->class(['tedi-map-info__wrapper', 'tedi-map-info--has-popover']) }}
                aria-haspopup="dialog"
                aria-expanded="false"
                x-bind:aria-expanded="open ? 'true' : 'false'"
                x-bind:aria-controls="open ? '{{ $panelId }}' : null"
                x-bind:class="{ 'tedi-map-info--open': open }"
                x-on:keydown.enter.prevent="toggle()"
                x-on:keydown.space.prevent="toggle()"
                x-init="$watch('open', value => value && $nextTick(() => $refs.panel.focus({ preventScroll: true })))"
            ><tedi:icon name="expand_more" :size="18" class="tedi-map-info__toggler" x-text="open ? 'expand_less' : 'expand_more'" />{{ $slot }}</tedi:popover-trigger>
        </x-slot:trigger>
        <tedi:popover-content :attributes="new \Illuminate\View\ComponentAttributeBag($contentAttributes)">{{ $popover }}</tedi:popover-content>
    </tedi:popover>
@else
    <div {{ $attributes->class(['tedi-map-info__wrapper']) }}>{{ $slot }}</div>
@endif
