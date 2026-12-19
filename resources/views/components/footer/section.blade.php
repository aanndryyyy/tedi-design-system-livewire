{{--
    TEDI Footer Section.
    Port of angular/src/tedi/components/layout/footer/footer-section/footer-section.component.{ts,html}
    (Angular 11: #841 collapsible sections and heading levels, #961 the
    toggle inside the heading).

    ROOT ELEMENT. The Angular selector is the element `tedi-footer-section`
    (CONVENTIONS.md §4); the class rule sets `display`.

    MOBILE (see footer.blade.php). Upstream's `isMobile` and the derived
    `applyCollapse` (`(collapsible || collapse) && isMobile`) are resolved in
    the browser off the enclosing `tediFooter` scope, so the server renders
    the desktop section and the bound classes / `x-show`s switch it:

    - `tedi-footer-section--mobile`, and `--collapsible` when it is an
      accordion, are bound.
    - A collapsible section renders the slot ONCE. Upstream switches between
      two templates that share one `<ng-template>` of content; a second copy
      of the slot here would duplicate ids, Livewire bindings and links. So
      the content sits inside the accordion's elements in both layouts: on
      desktop they carry no class (the custom element is blockified by the
      flex column around it) and the content lays out as upstream's desktop
      section; on mobile they get upstream's `tedi-collapse` class lists,
      bound, with the section's own open state (`tediFooterSectionOpen`,
      seeded from `defaultOpen`). The accordion's heading and toggle button
      are server-rendered with their real class lists and `x-show`n; the
      desktop heading is `x-show`n the other way.
    - The icon is hidden below `iconBreakpoint` (upstream's `hideIcon`), off
      the footer scope's current breakpoint.

    Outside a tedi:footer there is no scope, so the section stays in its
    desktop layout and always shows the icon.

    `data-tedi-footer-collapsible` is this port's marker for
    tedi:footer.body's `--compact` binding; upstream reads its content
    children instead.

    `collapse` is upstream's deprecated alias of `collapsible`. Before
    Angular 11 the port made such a section collapsible at every width; it
    is now an accordion only below the footer's mobileBreakpoint, as upstream.
--}}
@props([
    /** Section heading; on mobile also the accordion toggle's label. */
    'heading' => null,
    /** h2|h3|h4|h5|h6 — semantic level of the heading (desktop and the mobile toggle). The look does not change. */
    'headingLevel' => 'h2',
    /** Material Symbols icon shown in a tinted circle beside the heading. */
    'icon' => null,
    /** Turns the section into an accordion below the footer's mobileBreakpoint. */
    'collapsible' => false,
    /** Deprecated: use collapsible. */
    'collapse' => false,
    /** Opens the accordion initially. */
    'defaultOpen' => false,
    /** xs|sm|md|lg|xl|xxl — the icon is hidden below this breakpoint. */
    'iconBreakpoint' => 'lg',
])

@php
    $headingTag = in_array($headingLevel, ['h3', 'h4', 'h5', 'h6'], true) ? $headingLevel : 'h2';
    $canCollapse = (bool) $collapsible || (bool) $collapse;
    $iconBreakpointIndex = array_search($iconBreakpoint, ['xs', 'sm', 'md', 'lg', 'xl', 'xxl'], true);
    $contentId = \Tedi\Livewire\Tedi::id('collapse-content');
    $mobile = '$data.tediFooterMobile === true';
@endphp

<tedi-footer-section
    {{ $attributes->class(['tedi-footer-section']) }}
    @if ($canCollapse)
        data-tedi-footer-collapsible
        x-data="{ tediFooterSectionOpen: {{ $defaultOpen ? 'true' : 'false' }} }"
        x-bind:class="{ 'tedi-footer-section--mobile': {{ $mobile }}, 'tedi-footer-section--collapsible': {{ $mobile }} }"
    @else
        x-bind:class="{ 'tedi-footer-section--mobile': {{ $mobile }} }"
    @endif
>
    @if ($icon)
        <tedi:icon
            class="tedi-footer-section__icon"
            :name="$icon"
            color="white"
            :x-show="$iconBreakpointIndex ? '! ($data.tediFooterBreakpoint < '.$iconBreakpointIndex.')' : null"
        />
    @endif

    <div class="tedi-footer-section__container">
        @if ($canCollapse)
            <tedi:text :as="$headingTag" class="tedi-footer-section__heading" color="white" x-show="! ({{ $mobile }})">{{ $heading }}</tedi:text>

            <tedi-collapse x-bind:class="{
                'tedi-collapse': {{ $mobile }},
                'tedi-footer-section__collapse': {{ $mobile }},
                'tedi-collapse--inverted': {{ $mobile }},
                'tedi-collapse--open': {{ $mobile }} && tediFooterSectionOpen,
            }">
                <{{ $headingTag }} class="tedi-collapse__heading" x-show="{{ $mobile }}" style="display: none">
                    <tedi:collapse-button
                        state="tediFooterSectionOpen"
                        :open="(bool) $defaultOpen"
                        :open-text="$heading"
                        :close-text="$heading"
                        :inverted="true"
                        :underline="false"
                        :aria-controls="$contentId"
                    />
                </{{ $headingTag }}>

                <div id="{{ $contentId }}" x-bind:class="{ 'tedi-collapse__content': {{ $mobile }} }">
                    <div x-bind:class="{ 'tedi-collapse__extender': {{ $mobile }} }">
                        <div class="tedi-footer-section__content">
                            {{ $slot }}
                        </div>
                    </div>
                </div>
            </tedi-collapse>
        @else
            <tedi:text :as="$headingTag" class="tedi-footer-section__heading" color="white">{{ $heading }}</tedi:text>

            <div class="tedi-footer-section__content">
                {{ $slot }}
            </div>
        @endif
    </div>
</tedi-footer-section>
