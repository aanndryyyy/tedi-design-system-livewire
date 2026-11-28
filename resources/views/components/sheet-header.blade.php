{{--
    TEDI Sheet Header.
    Port of angular/tedi/components/overlay/sheet/sheet-header/sheet-header.component.{ts,html}.

    The title bar: `tedi-sheet-header__layout` holds the `start` slot, the
    title, then `tedi-sheet-header__actions` — the `end` slot, the collapse
    toggle, the `actions` slot and the close button, in upstream's order.
    Upstream projects these by attribute (`tedi-sheet-header-start`,
    `-end`, `-actions`); Blade projects by named slot, so they are the
    `start`, `end` and `actions` slots.

    CUSTOM CONTENT. Upstream's `tedi-sheet-header-content` element replaces the
    whole layout. Here that is the `content` slot, rendered as
    `<div tedi-sheet-header-content>` with the slot's own attributes
    (`<x-slot:content class="flex gap-2">`). A non-empty default slot does the
    same — the React-era spelling, kept so existing markup works. Upstream
    still renders the layout and hides it with a `:has()` rule; this omits it,
    so a hidden title cannot name the dialog (upstream clears its title
    registration in that case too). Label the sheet yourself, with
    `aria-labelledby` on `tedi:sheet-content`.

    The title is a real heading at `heading-level` (default h3) styled as h6
    whatever the level, and `tedi:sheet-content` names the dialog after it
    (`aria-labelledby`) — see the note there.

    The collapse toggle is `tedi:collapse-button`, bound to the sheet's state
    through `state="expanded"` (the inverse of `collapsed`), with upstream's
    `sheet.collapse` / `sheet.expand` labels and `inverted` on the brand
    header. The close button is `tedi:closing-button` with
    `tedi-sheet-header__close`, which the stylesheet recolours on the brand
    header.
--}}
@props([
    /** Title. Labels the sheet dialog. Ignored when custom content replaces the layout. */
    'title' => null,
    /** h1–h6 — the semantic level; the visual style stays h6. */
    'headingLevel' => 'h3',
    /** default|brand — `brand` is a brand-blue header with white content. */
    'variant' => 'default',
    /** start|center — title alignment. */
    'titlePosition' => 'start',
    /** Show a button that collapses the sheet to its header. */
    'collapsible' => false,
    /** Show the close button. */
    'closeButton' => false,
])

@aware([
    /** Matches tedi:sheet's default. */
    'collapsed' => false,
])

@php
    // Explicit checks rather than truthiness, so a title of `0` still renders.
    $hasTitle = $title !== null && $title !== false && $title !== '';
    $filledSlot = fn ($value) => isset($value) && trim((string) $value) !== '';
    $hasContentSlot = $filledSlot($content ?? null);
    $hasCustom = $hasContentSlot || trim((string) $slot) !== '';
    $titleId = \Tedi\Livewire\Tedi::id('tedi-sheet-title');
    $isBrand = $variant === 'brand';
@endphp

<div {{ $attributes->class([
    'tedi-sheet-header',
    'tedi-sheet-header--'.$variant,
    'tedi-sheet-header--center' => $titlePosition === 'center',
]) }}>
    @if ($hasCustom)
        @if ($hasContentSlot)
            <div tedi-sheet-header-content {{ $content->attributes }}>{{ $content }}</div>
        @else
            <div tedi-sheet-header-content>{{ $slot }}</div>
        @endif
    @else
        <div class="tedi-sheet-header__layout">
            {{-- No whitespace inside: the stylesheet hides an `:empty` start. --}}
            <div class="tedi-sheet-header__start">@if ($filledSlot($start ?? null)){{ $start }}@endif</div>

            @if ($hasTitle)
                <tedi:text :as="$headingLevel" modifiers="h6" color="inherit" id="{{ $titleId }}" class="tedi-sheet-header__title">{{ $title }}</tedi:text>
            @endif

            <div class="tedi-sheet-header__actions">
                {{ $end ?? '' }}

                @if ($collapsible)
                    <tedi:collapse-button
                        class="tedi-sheet-header__collapse-toggle"
                        hide-text
                        state="expanded"
                        :open="! $collapsed"
                        :inverted="$isBrand"
                        :open-text="__('tedi::tedi.sheet.expand')"
                        :close-text="__('tedi::tedi.sheet.collapse')"
                    />
                @endif

                {{ $actions ?? '' }}

                @if ($closeButton)
                    <tedi:closing-button class="tedi-sheet-header__close" x-on:click="close()" />
                @endif
            </div>
        </div>
    @endif
</div>
