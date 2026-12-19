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
    `sheet.collapse` / `sheet.expand` labels, `expand-direction="up"` (a bottom
    sheet expands upwards) and `inverted` on the brand header. The close
    button is `tedi:closing-button` with `tedi-sheet-header__close`, which the
    stylesheet recolours on the brand header. DROPPED CLASS: upstream's toggle
    still carries `tedi-sheet-header__collapse-toggle`, but Angular 11 removed
    its only rule (the flip `expand-direction` replaces), so it is omitted
    (CONVENTIONS.md §4).

    IN A GROUP (`tedi:sheet-group`). With two or more sheets open the header
    gains upstream's navigation: previous / next arrows (`sheet.previous` /
    `sheet.next`, described by the position) and a `position / total`
    indicator with an `sr-only` `sheet.position`. Expanded it is a row above
    the title (`tedi-sheet-header--multiple`); docked (collapsed, without
    custom content) the header is one row laid out by `title-position`
    (`--docked`, `--docked-center`), and the close button is hidden unless
    `docked-close-button` is set. The server renders the plain layout, with
    upstream's `tedi-sheet-header__center` wrapper, and the arrows and the
    indicator in a `<template>`; `tediSheet`'s `headerLayout()` moves the
    same nodes into the grouped layouts, so the `end` / `actions` slots are
    never duplicated. The `end` slot sits in a `display: contents` wrapper
    so it can move between the action group and the docked end column.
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
    /** Show the close button. While the sheet is docked in a group it is hidden unless `dockedCloseButton` is set. */
    'closeButton' => false,
    /** Keep the close button while the sheet is docked in a group. Only applies with `closeButton`. */
    'dockedCloseButton' => false,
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
    $positionId = $titleId.'-position';
    $headerOptions = [
        'titlePosition' => $titlePosition,
        'dockedCloseButton' => (bool) $dockedCloseButton,
        'positionLabel' => __('tedi::tedi.sheet.position', ['current' => '__CURRENT__', 'total' => '__TOTAL__']),
    ];
@endphp

<div {{ $attributes->class([
    'tedi-sheet-header',
    'tedi-sheet-header--'.$variant,
    'tedi-sheet-header--center' => $titlePosition === 'center',
]) }} data-tedi-sheet-header="{{ json_encode($headerOptions) }}" x-effect="headerLayout($el)">
    {{-- The group navigation, stamped by headerLayout() while two or more sheets are open. --}}
    <template data-tedi-sheet-header-navigation>
        <tedi:button
            :variant="$isBrand ? 'neutral-inverted' : 'neutral'"
            icon-only
            :aria-label="__('tedi::tedi.sheet.previous')"
            aria-describedby="{{ $positionId }}"
            data-sheet-navigation="previous"
            x-on:click="move('previous')"
        ><tedi:icon name="arrow_back" :size="18" /></tedi:button>
        <span class="tedi-sheet-header__position"><tedi:text modifiers="small" :color="$isBrand ? 'white' : 'secondary'" aria-hidden="true"></tedi:text><span class="sr-only" id="{{ $positionId }}"></span></span>
        <tedi:button
            :variant="$isBrand ? 'neutral-inverted' : 'neutral'"
            icon-only
            :aria-label="__('tedi::tedi.sheet.next')"
            aria-describedby="{{ $positionId }}"
            data-sheet-navigation="next"
            x-on:click="move('next')"
        ><tedi:icon name="arrow_forward" :size="18" /></tedi:button>
    </template>
    @if ($hasCustom)
        @if ($hasContentSlot)
            <div tedi-sheet-header-content {{ $content->attributes }}>{{ $content }}</div>
        @else
            <div tedi-sheet-header-content>{{ $slot }}</div>
        @endif
    @else
        <div class="tedi-sheet-header__center">
            <div class="tedi-sheet-header__layout">
                {{-- No whitespace inside: the stylesheet hides an `:empty` start. --}}
                <div class="tedi-sheet-header__start">@if ($filledSlot($start ?? null)){{ $start }}@endif</div>

                @if ($hasTitle)
                    <tedi:text :as="$headingLevel" modifiers="h6" color="inherit" id="{{ $titleId }}" class="tedi-sheet-header__title">{{ $title }}</tedi:text>
                @endif

                <div class="tedi-sheet-header__actions">
                    @if ($filledSlot($end ?? null))
                        <span data-tedi-contents data-tedi-sheet-header-end>{{ $end }}</span>
                    @endif

                    @if ($collapsible)
                        <tedi:collapse-button
                            hide-text
                            expand-direction="up"
                            state="expanded"
                            :open="! $collapsed"
                            :inverted="$isBrand"
                            :open-text="__('tedi::tedi.sheet.expand')"
                            :close-text="__('tedi::tedi.sheet.collapse')"
                        />
                    @endif

                    {{ $actions ?? '' }}

                    @if ($closeButton)
                        <tedi:closing-button class="tedi-sheet-header__close" data-tedi-sheet-header-close x-on:click="close()" />
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
