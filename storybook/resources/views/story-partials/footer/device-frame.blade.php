{{--
    Footer "Device Size": upstream's `story-device-frame`. Loads the $story
    story in an iframe $width px wide (narrower if the story canvas is), so the
    footer inside resolves its own breakpoint, and sizes the frame to the
    footer's height. $label is optional.

    Upstream nests Storybook's own iframe.html. Under Blast that nesting does
    not boot the story's scripts, so the frame loads the story's preview page
    from this app instead. When that page is cross-origin (the local :6006 dev
    server) its height cannot be read, and $height, the footer's measured
    height at that width, is used.
--}}
@php
    $label = $label ?? null;
    $src = url('storybook_preview/TEDI-Ready/Layout/Footer/'.$story);
@endphp
<div
    style="display: block; flex: 0 1 {{ $width }}px; width: 100%; max-width: {{ $width }}px; min-width: 0"
    x-data="{
        height: {{ $height }},
        available: null,
        init() {
            new ResizeObserver(() => { this.available = this.$root.clientWidth }).observe(this.$root);
        },
        measure(frame, attempt = 0) {
            let doc = null;
            try { doc = frame.contentDocument; } catch (e) { return; }
            const footer = doc?.querySelector('.tedi-footer');
            if (! doc || ! footer) {
                if (attempt < 100) setTimeout(() => this.measure(frame, attempt + 1), 50);
                return;
            }
            doc.body.style.margin = '0';
            new ResizeObserver(() => { this.height = footer.offsetHeight }).observe(footer);
        },
    }"
>
    @if ($label)
        <tedi:text as="h3" modifiers="h5" color="secondary">{{ $label }}</tedi:text>
    @endif
    <div style="margin-top: var(--layout-grid-gutters-16); overflow: hidden; height: {{ $height }}px" x-bind:style="{ height: height + 'px' }">
        <iframe
            src="{{ $src }}"
            title="{{ $label ?: 'Footer preview' }}"
            scrolling="no"
            style="display: block; border: 0; width: {{ $width }}px; height: {{ $height }}px"
            x-bind:style="{ width: Math.min({{ $width }}, available ?? {{ $width }}) + 'px', height: height + 'px' }"
            x-on:load="measure($el)"
        ></iframe>
    </div>
</div>
