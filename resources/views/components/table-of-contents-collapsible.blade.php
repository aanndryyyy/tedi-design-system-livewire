{{--
    TEDI Table of Contents — collapsible (mobile) variant.
    Port of angular/src/tedi/components/navigation/table-of-contents/table-of-contents-collapsible/table-of-contents-collapsible.component.{ts,html}

    A bottom bar that opens the list in a bottom sheet. Takes the same
    `tedi:table-of-contents-item` children as `tedi:table-of-contents`, which
    read `activeId` / `numbered` / `defaultOpen` from it through `@aware` —
    upstream's `providers: [{ provide: TableOfContentsComponent, useExisting }]`.
    Render it on small viewports (e.g. inside `tedi:hide-at breakpoint="lg"`).

    THE SHEET (Angular 11, #977). The list opens in a `tedi:sheet` whose
    trigger is the bar's collapse button; the sheet carries the header (the
    title, and a collapse button in its actions that closes it) and the list
    in a `padding="none"` body. Its panel (`tedi-table-of-contents__panel`)
    grows out of the bar: the vendored stylesheet animates it from the bar's
    insets to full width, and a swipe up on the bar opens it under the finger.
    Open / close, Escape, the backdrop, focus and the drag are `tediSheet`'s;
    the bar is `--hidden` while the sheet is open and `--covered` while its
    panel is shown (upstream: while the sheet content is attached).

    Behaviour is `Alpine.data('tediTableOfContentsCollapsible')` in
    resources/js/src/table-of-contents.js: the swipe and the panel geometry,
    closing when a link or button in the list is activated, and
    `hide-on-scroll` (which only applies to a sticky bar).

    DROPPED CLASS: `tedi-table-of-contents-collapsible` on the root. Angular's
    host carries it, but the vendored SCSS has no rule for it, so dropping it
    is behaviourally identical (CONVENTIONS.md §4). The root is still the
    literal `tedi-table-of-contents-collapsible` element.

    DIVERGENCES:
    - CDK re-parents the sheet into an overlay container at <body>; here it
      stays where it is written (see sheet-content.blade.php). Inside a
      `transform`ed ancestor the fixed sheet is positioned relative to that
      ancestor (CONVENTIONS.md §11).
    - `scrollContainer` is an `HTMLElement` input upstream. Blade cannot pass
      an element, so `scroll-container` is a CSS selector, resolved with
      `document.querySelector` when Alpine starts.
    - `heading=""` falls back to the translated title here, as upstream's
      `heading() || title` does.
--}}
@props([
    /** Heading on the bar and the sheet. Defaults to the translated title. */
    'heading' => null,
    /** Id of the currently active item. */
    'activeId' => null,
    /** Whether nested items are expanded by default; false shows only the active trail. */
    'defaultOpen' => true,
    /** Show auto-generated hierarchical numbers (1., 2., 2.1, …). */
    'numbered' => false,
    /** Draws a divider under each item except the last. */
    'divided' => false,
    /** Pin the bar to the bottom of the viewport. False renders it inline. */
    'sticky' => true,
    /** Hide the bar while scrolling down and reveal it on scroll up. */
    'hideOnScroll' => false,
    /** CSS selector of the element whose scroll drives `hide-on-scroll`. Defaults to the window. */
    'scrollContainer' => null,
    /** Accessible name for the sheet's navigation landmark. Defaults to the visible title, which also names the sheet. */
    'ariaLabel' => null,
])

@php
    $title = filled($heading) ? $heading : __('tedi::tedi.table-of-contents.title');
    $navLabel = filled($ariaLabel) ? $ariaLabel : $title;
    $openLabel = __('tedi::tedi.open');
    $closeLabel = __('tedi::tedi.close');

    $index = 0;
    $items = preg_replace_callback(
        \Tedi\Livewire\Tedi::tocMarkerPattern(),
        function ($match) use (&$index) {
            if ($match[1] === 'NUMBER') {
                return (++$index).'.';
            }

            return (string) $index;
        },
        (string) $slot,
    );

    $config = \Illuminate\Support\Js::from([
        'activeId' => (string) $activeId,
        'defaultOpen' => (bool) $defaultOpen,
        'hideOnScroll' => (bool) $hideOnScroll,
        'scrollContainer' => $scrollContainer,
    ]);
@endphp

<tedi-table-of-contents-collapsible
    data-name="table-of-contents-collapsible"
    x-data="tediTableOfContentsCollapsible({{ $config }})"
    x-modelable="activeId"
    {{ $attributes }}
>
    <tedi:sheet>
        <div
            @class([
                'tedi-table-of-contents__bar',
                'tedi-table-of-contents__bar--static' => ! $sticky,
            ])
            x-bind:class="{
                'tedi-table-of-contents__bar--hidden': open,
                'tedi-table-of-contents__bar--covered': status !== 'closed',
                'tedi-table-of-contents__bar--tucked': {{ $sticky && $hideOnScroll ? 'barHidden' : 'false' }},
            }"
            x-on:pointerdown="onSwipeStart($event)"
        >
            <tedi:text modifiers="h6" class="tedi-table-of-contents__bar-title">{{ $title }}</tedi:text>
            {{-- tediSheetTrigger: the sheet reads its trigger from this ref. --}}
            <tedi:collapse-button
                x-ref="trigger"
                aria-haspopup="dialog"
                state="open"
                expand-direction="up"
                :open-text="$openLabel"
                :close-text="$closeLabel"
                :underline="false"
            />
        </div>

        <tedi:sheet-content panel-class="tedi-table-of-contents__panel">
            <tedi:sheet-header :title="$title">
                <x-slot:actions>
                    <tedi:collapse-button
                        state="open"
                        expand-direction="up"
                        :open-text="$openLabel"
                        :close-text="$closeLabel"
                        :underline="false"
                    />
                </x-slot:actions>
            </tedi:sheet-header>
            <tedi:sheet-body padding="none">
                <nav
                    @class([
                        'tedi-table-of-contents',
                        'tedi-table-of-contents__sheet',
                        'tedi-table-of-contents--divided' => $divided,
                    ])
                    aria-label="{{ $navLabel }}"
                    x-on:click="onListClick($event)"
                >
                    <ul class="tedi-table-of-contents__list tedi-table-of-contents__list--headless" role="list">{!! $items !!}</ul>
                </nav>
            </tedi:sheet-body>
        </tedi:sheet-content>
    </tedi:sheet>
</tedi-table-of-contents-collapsible>
