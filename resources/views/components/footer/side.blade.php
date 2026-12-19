{{--
    TEDI Footer Side.
    Port of angular/src/tedi/components/layout/footer/footer-side/footer-side.component.ts

    `placement` sets the side's CSS `order` (start before the body, end after
    it, and below the sections once the footer stacks), so the side can be
    written anywhere in tedi:footer's default slot. Upstream's deprecated
    `tedi-footer-end` host attribute has no Blade equivalent; set
    `placement="end"` (the `end` named slot of tedi:footer does not set it).

    `tedi-footer-side--mobile` is bound off the enclosing `tediFooter` scope
    (see footer.blade.php). The `xs`…`xxl` breakpoint inputs
    (`FooterSideInputs`) are not ported (CONVENTIONS.md §7).

    Angular's `classes()` always pushes `tedi-footer-side--vertical-${position}`,
    including for the default `"center"`, but the vendored SCSS only defines
    `--vertical-start` / `--vertical-end` (`center` is the base rule's
    `justify-content: center`). Per CONVENTIONS.md §4 the unstyled
    `--vertical-center` is not emitted.

    ROOT ELEMENT. The Angular selector is the element `tedi-footer-side`, so per
    CONVENTIONS.md §4 that is the root (the class rule sets `display`).
--}}
@props([
    /** start|end — side of the body the slot sits on. */
    'placement' => 'start',
    /** start|center|end — vertical alignment of the slot's content. */
    'position' => 'center',
])

<tedi-footer-side
    {{ $attributes->class([
        'tedi-footer-side',
        'tedi-footer-side--'.$placement,
        'tedi-footer-side--vertical-'.$position => $position !== 'center',
    ]) }}
    x-bind:class="{ 'tedi-footer-side--mobile': $data.tediFooterMobile === true }"
>
    {{ $slot }}
</tedi-footer-side>
