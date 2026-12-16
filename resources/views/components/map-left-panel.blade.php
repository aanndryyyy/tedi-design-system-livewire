{{--
    TEDI Map Left Panel.
    Port of `LeftPanel` in
    react/src/community/components/map-components/left-panel/left-panel.tsx
    (and left-panel-header / -content / -footer.tsx; CONVENTIONS.md §13;
    React's community tree). Named `map-left-panel` (CONVENTIONS.md §13.8).

    The map application's full-height side panel: a brand header with a logo
    and a close button, optional header controls, scrolling content and a grey
    footer, drag-resizable by default. Closed, it leaves a small reopen tab.

    API, upstream → Blade:
      `LeftPanel.Header`     the `header` slot (`tedi-left-panel__header-controls`)
      `LeftPanel.Content`    the default slot (`tedi-left-panel__content-wrapper`)
      `LeftPanel.Footer`     the `footer` slot (`tedi-left-panel__footer`)
                             Each slot's attributes (`class`, …) go on its
                             wrapper, as each part's `className` does. A slot
                             left out renders no wrapper, as a missing part.
      `icon`                 the `icon` slot (a logo `<img>`, a `tedi:icon`)
      `hideCloseButton`,     `hide-close-button`, `hide-open-button`
      `hideOpenButton`
      `defaultOpen`, `open`  `open` (the initial state); the root has
                             `x-modelable="isOpen"`, so `x-model` binds it to a
                             parent scope (upstream's controlled `open`)
      `onOpenChange`         the `tedi:open-change` event, detail `{ open }`
      `resizable`, `width`,  same names (`min-width`, `max-width`)
      `minWidth`, `maxWidth`
      `className`            `class`, on the `<aside>`

    MARKUP is upstream's:
      - resizable: `tedi:resizer` (`min-width`, `initial-width` = `width`,
        `max-width`) around the panel; otherwise the panel alone with an
        inline `width`.
      - the panel: `<aside id aria-label="<Side panel>" class="tedi-left-panel">`
        > `tedi-left-panel__actions` > (`tedi-left-panel__header` holding the
        icon and the close button; the header slot; the content slot), then
        the footer slot. Upstream's `tedi-left-panel__header--rounded` (no
        header slot) has no rule and is dropped by CSS Modules.
      - the close button: React's `<ClosingButton color="white">`, i.e.
        `tedi:closing-button` with `tedi-closing-button--color-white` (restated
        in closing-button-white.composition.scss) and
        `tedi-left-panel__close`, `title` "<Close panel>", `aria-controls`
        the panel and `aria-expanded="true"`.
      - closed: React's `<Button noStyle>`, `<button type="button"
        aria-label="<Open panel>" aria-controls aria-expanded="false"
        class="tedi-btn--no-style tedi-left-panel__expander-button no-print">`
        with a brand `keyboard_double_arrow_right` icon. Not rendered with
        `hide-open-button`.

    ROOT. A `display: contents` `<div>` holds the Alpine scope (`isOpen`,
    `setOpen(bool)`) around the panel and the reopen tab, so it adds no box.
    Every attribute but `class` lands on it (`x-model`, listeners). Upstream
    unmounts whichever of the two is hidden; here both are rendered and the
    hidden one is `display: none` (`x-show`), so the panel keeps its content
    state (scroll, the resizer's width, accordions) across a close and reopen.

    Closing by the close button moves focus to the reopen tab, as upstream.
    Labels are React's `leftPanel*` keys (lang/*/tedi.php, CONVENTIONS.md §13.6).
    `x-model` is evaluated in the component's own scope, so the bound
    property must not be named `isOpen` (the scope's own): `x-model="open"`.
--}}
@props([
    /** Initial open state. With `x-model`, the bound value wins. */
    'open' => true,
    /** Hide the close button that collapses the panel. */
    'hideCloseButton' => false,
    /** Hide the reopen tab shown when collapsed. */
    'hideOpenButton' => false,
    /** Let the user drag-resize the width. */
    'resizable' => true,
    /** Width in pixels: the initial width when resizable, else fixed. */
    'width' => 350,
    /** Minimum resize width in pixels. */
    'minWidth' => 350,
    /** Maximum resize width in pixels. */
    'maxWidth' => 600,
])

@php
    $panelId = \Tedi\Livewire\Tedi::id('tedi-map-left-panel');
    $open = (bool) $open;
    $hasHeader = isset($header) && $header->isNotEmpty();
    $hasFooter = isset($footer) && $footer->isNotEmpty();
    $hasIcon = isset($icon) && $icon->isNotEmpty();
    $asideAttributes = (new \Illuminate\View\ComponentAttributeBag)
        ->class(['tedi-left-panel', $attributes->get('class')])
        ->merge($resizable ? [] : ['style' => 'width: '.((int) $width).'px'.($open ? '' : '; display: none')]);
@endphp

<div
    {{ $attributes->except('class') }}
    style="display: contents"
    x-data="{
        isOpen: @js($open),
        panelRoot: null,
        init() { this.panelRoot = this.$el; },
        setOpen(next) {
            this.isOpen = next;
            this.panelRoot.dispatchEvent(new CustomEvent('tedi:open-change', { detail: { open: next }, bubbles: true }));
            if (! next && this.$refs.expander) this.$nextTick(() => this.$refs.expander.focus());
        },
    }"
    x-modelable="isOpen"
>
    @php
        ob_start();
    @endphp
    <aside id="{{ $panelId }}" aria-label="{{ __('tedi::tedi.leftPanel') }}" {{ $asideAttributes }} @unless ($resizable) x-show="isOpen" @endunless>
        <div class="tedi-left-panel__actions">
            <div class="tedi-left-panel__header">
                {{ $icon ?? '' }}
                @unless ($hideCloseButton)
                    <tedi:closing-button
                        class="tedi-closing-button--color-white tedi-left-panel__close"
                        :aria-label="__('tedi::tedi.leftPanelClose')"
                        aria-controls="{{ $panelId }}"
                        aria-expanded="true"
                        x-on:click="setOpen(false)"
                    />
                @endunless
            </div>
            @if ($hasHeader)
                <div {{ $header->attributes->class(['tedi-left-panel__header-controls']) }}>{{ $header }}</div>
            @endif
            @if ($slot->isNotEmpty())
                <div class="tedi-left-panel__content-wrapper">{{ $slot }}</div>
            @endif
        </div>
        @if ($hasFooter)
            <div {{ $footer->attributes->class(['tedi-left-panel__footer']) }}>{{ $footer }}</div>
        @endif
    </aside>
    @php
        $panel = new \Illuminate\Support\HtmlString(ob_get_clean());
    @endphp

    @if ($resizable)
        <tedi:resizer :min-width="$minWidth" :initial-width="$width" :max-width="$maxWidth" x-show="isOpen" :attributes="new \Illuminate\View\ComponentAttributeBag($open ? [] : ['style' => 'display: none'])">{{ $panel }}</tedi:resizer>
    @else
        {{ $panel }}
    @endif

    @unless ($hideOpenButton)
        <button
            type="button"
            aria-label="{{ __('tedi::tedi.leftPanelOpen') }}"
            aria-controls="{{ $panelId }}"
            aria-expanded="false"
            class="tedi-btn--no-style tedi-left-panel__expander-button no-print"
            x-ref="expander"
            x-show="! isOpen"
            x-on:click="setOpen(true)"
            @if ($open) style="display: none" @endif
        ><tedi:icon name="keyboard_double_arrow_right" color="brand" :size="24" /></button>
    @endunless
</div>
