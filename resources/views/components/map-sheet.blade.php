{{--
    TEDI Map Sheet. DEPRECATED, as upstream: use `tedi:sheet`.
    Port of the community `Sheet` in
    react/src/community/components/map-components/sheet/sheet.tsx
    (CONVENTIONS.md §13; React's community tree). Named `map-sheet`
    (CONVENTIONS.md §13.8); `tedi:sheet` is the TEDI-Ready one.

    A mobile bottom (or top) sheet over a dimmed overlay, with an optional
    "peek" mode in which the closed sheet shows its header at the screen
    edge and opens by a click or an upward drag.

    API, upstream → Blade:
      `open`               `open`, the initial state; the root has
                           `x-modelable="open"`, so `x-model` binds it to a
                           parent scope (upstream's controlled `open`)
      `onClose`            the `tedi:close` event, dispatched after `open`
                           is set false (close button, overlay click)
      `side`               `side`: bottom|top
      `title`              `title`
      `actions`            the `actions` slot
      `children`           the default slot
      `footer`             the `footer` slot
      `hasActiveActions`   `has-active-actions`, the initial value of the
                           scope's `activeActions`, which the actions slot may
                           flip (`x-on:click="activeActions = ! activeActions"`)
      `isVisible`          `peek`

    MARKUP is upstream's, rendered only while needed (`x-if`; in peek mode
    always, server-side):
      - `tedi-sheet-overlay`, plus `is-visible` while slid in and
        `tedi-sheet-overlay--peek` while peeking; a click on it closes an
        open sheet.
      - `tedi-sheet tedi-sheet--<side>`, `is-visible`, `tedi-sheet--peek`,
        with upstream's floating-ui inline style
        (`position: absolute; bottom|top: 0px; left: 0px`).
      - with a title or actions, `tedi-sheet__header` (`--active` for active
        actions; a click or drag here drives peek mode) holding, in peek
        mode, `tedi-sheet__handle` (hidden by `x-show` once open; upstream
        unmounts it), then `tedi-sheet__header-content`:
        an `<h6 class="tedi-sheet__heading tedi-text--white|primary">` with
        the title (and in peek mode a white `expand_less` / `expand_more`
        icon), and `tedi-sheet__header-actions` with the actions and a
        `tedi:closing-button` (`tedi-sheet__closer--active` for active
        actions).
      - `tedi-sheet__content` (the slot) and, with a footer,
        `tedi-sheet__footer`.
    Upstream's `tedi-sheet__header--peekable` and `is-dragging` have no rule,
    and CSS Modules turn them into the literal class `undefined`; neither is
    emitted here.

    SCOPED STYLES. React's sheet module styles `.tedi-sheet` and
    `.tedi-sheet__handle`, which the Angular sheet owns, so it is loaded
    under `[data-tedi-map-sheet]` (map-sheet.composition.scss). That
    attribute is on the root, a `display: contents` `<div>` holding the
    Alpine scope (`tediMapSheet`, resources/js/src/map-sheet.js, which
    describes the drag). Every attribute goes on the root.

    Upstream has no focus management, Escape handling or dialog role, and
    none is added.
    `x-model` is evaluated in the component's own scope, so the bound
    property must not be named `open` (the scope's own): `x-model="isOpen"`.
--}}
@props([
    /** Initial open state. With `x-model`, the bound value wins. */
    'open' => false,
    /** bottom|top */
    'side' => 'bottom',
    /** Heading text. */
    'title' => '',
    /** Brand header with white text; the actions slot can flip it at runtime. */
    'hasActiveActions' => false,
    /** Peek mode: keep the closed sheet's header visible; click or drag it open. Upstream's `isVisible`. */
    'peek' => false,
])

@php
    $side = $side === 'top' ? 'top' : 'bottom';
    $hasHeader = filled($title) || isset($actions);
    $config = [
        'open' => (bool) $open,
        'side' => $side,
        'peek' => (bool) $peek,
        'activeActions' => (bool) $hasActiveActions,
    ];
    // Server-rendered state, which tediMapSheet then takes over: upstream's
    // first render (not yet slid in).
    $peeking = $peek && ! $open;
@endphp

<div {{ $attributes }} data-tedi-map-sheet style="display: contents" x-data="tediMapSheet(@js($config))" x-modelable="open">
    @if (! $peek)<template x-if="shouldRender">@endif
    <div
        @class(['tedi-sheet-overlay', 'tedi-sheet-overlay--peek' => $peeking])
        x-bind:class="{ 'is-visible': isSheetOpen, 'tedi-sheet-overlay--peek': peeking }"
        x-on:click="overlayClick()"
    >
        <div
            @class(['tedi-sheet', 'tedi-sheet--'.$side, 'tedi-sheet--peek' => $peeking])
            x-bind:class="{ 'is-visible': isSheetOpen, 'tedi-sheet--peek': peeking }"
            x-on:click.stop
            style="position: absolute; {{ $side }}: 0px; left: 0px;"
        >
            @if ($hasHeader)
                <div
                    @class(['tedi-sheet__header', 'tedi-sheet__header--active' => $hasActiveActions])
                    x-bind:class="{ 'tedi-sheet__header--active': activeActions }"
                    @if ($peek)
                        x-on:mousedown="dragStart($event)"
                        x-on:touchstart="dragStart($event)"
                    @endif
                    x-on:click="headerClick()"
                >
                    @if ($peek)
                        <div class="tedi-sheet__handle" x-show="peeking" @unless ($peeking) style="display: none" @endunless></div>
                    @endif
                    <div class="tedi-sheet__header-content">
                        <h6
                            @class(['tedi-sheet__heading', $hasActiveActions ? 'tedi-text--white' : 'tedi-text--primary'])
                            x-bind:class="{ 'tedi-text--white': activeActions, 'tedi-text--primary': ! activeActions }"
                        >{{ $title }} @if ($peek)<tedi:icon name="expand_more" color="white" :size="24" x-text="isSheetOpen ? 'expand_less' : 'expand_more'" />@endif</h6>
                        <div class="tedi-sheet__header-actions">
                            {{ $actions ?? '' }}
                            <tedi:closing-button
                                :class="$hasActiveActions ? 'tedi-sheet__closer--active' : ''"
                                x-bind:class="{ 'tedi-sheet__closer--active': activeActions }"
                                x-on:click="close()"
                            />
                        </div>
                    </div>
                </div>
            @endif
            <div class="tedi-sheet__content">{{ $slot }}</div>
            @isset($footer)
                <div class="tedi-sheet__footer">{{ $footer }}</div>
            @endisset
        </div>
    </div>
    @if (! $peek)</template>@endif
</div>
