{{--
    TEDI Pagination.
    Port of angular/src/tedi/components/navigation/pagination/{pagination.component.ts,html,pagination.utils.ts}

    Divergences (documented per CONVENTIONS.md §7):
    - THE COMPACT PICKER (`useCompactPicker()` = `isBelowBreakpoint('md')`).
      Below `md` Angular swaps the page list for a `current / total` trigger
      and the page-size select for a trigger of its own, each the
      `tediSheetTrigger` of a `tedi-sheet` (Angular 11, #977; before that a
      `ModalService` modal). Both halves are rendered here and the bundled
      `tediPagination` (resources/js/src/pagination.js) shows one: a
      `matchMedia` query off core's `$grid-breakpoints`, the mechanism
      `tediDateField` / `tediBreakpoint` use (CONVENTIONS.md §7 item 1's
      exception: the choice is between whole branches, not a class). Without
      JS the desktop list and `<select>` show and the triggers stay
      `x-cloak`ed, so paging still works by links. A sheet closes when its
      trigger goes away (above `md`), as upstream's effect does.
    - The two sheets compose `tedi:sheet` around the trigger,
      `tedi:sheet-content` (`aria-label` = the `ariaLabel` / `pageSize`
      label), `tedi:sheet-header` (close button, the `pageTitle` /
      `pageSizeTitle` title when `showModalTitle`, which then names the
      sheet) and `tedi:sheet-body padding="none"
      class="tedi-pagination__picker-body"` holding
      `pagination-option-picker` — rendered as the literal
      `tedi-pagination-option-picker` element (CONVENTIONS.md §4).
    - Page rows are `<a href>`s built from `page-url`, like the desktop list
      (without `page-url` they are inert, as the list's are), and close the
      sheet. Upstream's `cdk-virtual-scroll-viewport` becomes the same
      windowing in Alpine: only the rows in view plus CDK's 240–480px buffer
      exist, so the 5000-page story stays light. Their hrefs and labels are
      built in the browser from one call of `page-url` / `pageAriaLabel` with
      a sentinel page number (`PHP_INT_MAX`); a `page-url` whose result does
      not contain it exactly once is called for every page instead. The
      selected row is scrolled to the middle before the viewport is revealed
      (`--ready`), as upstream.
    - Page-size rows are buttons that write the value into the page-size
      `<select>` and fire `input` and `change` on it, so `wire:model` (in
      `page-size-attributes`) follows — upstream emits `pageSizeChange`.
    - Focus is `tediSheet`'s: the first tabbable element (the close button)
      on open, back to the trigger on close.
    - `hideResults` / `hidePageSize` / `hidePager` / `hideArrows` accept only
      `boolean` here, not the Angular `PaginationVisibility` breakpoint-name
      union — the vendored SCSS has no per-breakpoint hide classes for them
      (only the boolean `--no-results` / `--no-pager` / `--no-page-size`
      modifiers), so there is nothing to port a breakpoint value onto.
    - `tedi-select` (the custom dropdown form control) is a form component
      outside this port's scope; the page-size control is a plain native
      `<select>` dressed as the small `tedi-select` Angular renders there: the
      wrapper carries `tedi-pagination__page-size-select tedi-select` (so the
      vendored `width: auto; min-width: 96px` rule applies) and the <select>
      the trigger's `tedi-select__trigger tedi-input tedi-input--small`, which
      paint the field surface.
    - The per-breakpoint layout overrides (`xs`…`xxl`, each a
      `PaginationBreakpointInputs` of `align` / `showArrowLabels` /
      `arrowVariant` / `dividerPosition` / `backgroundColor`) are resolved by
      `BreakpointService` at runtime and are not ported (CONVENTIONS.md §7.1):
      the base inputs are the only ones read.
    - `align="between"` (the default) is not emitted as
      `tedi-pagination--align-between`: Angular's `hostClasses()` always
      emits `--align-${align}`, but the vendored SCSS only styles `--align-left`
      and `--align-right` — `between` is the unmodified flex layout, so
      dropping the class is behaviourally identical (§4).
    - `pageChange` / `pageSizeChange` are not re-emitted (CONVENTIONS.md §3).
      Per this repo's hard rule for pagination, page links render as real
      `<a href>`s via the `page-url` closure prop so paging works without JS;
      `page-size-attributes` forwards e.g. `wire:model` to the `<select>`.
    - Angular's `hostClasses()` also emits `tedi-pagination--no-arrows` when
      the arrows are hidden, but the vendored SCSS has no corresponding rule
      for it (unlike `--no-results` / `--no-pager` / `--no-page-size`, which
      all collapse their grid slot) — it's dead in Angular too. Per the
      whole-library `IntegrityTest` guardrail (only emit classes the compiled
      stylesheet actually defines), this port omits it.
    - Same reasoning for `dividerPosition="none"`: Angular's `hostClasses()`
      unconditionally emits `tedi-pagination--divider-${dividerPosition()}`
      (pagination.component.ts:204), so `--divider-none` is a real upstream
      class — but the vendored SCSS only has `&--divider-top` and
      `&--divider-bottom` rules, nothing for `none`. Since neither existing
      rule matches when the class is simply absent, omitting it for the
      `none` case produces the identical "no divider" rendering without an
      unstyled class. `--divider-top` / `--divider-bottom` are still emitted
      as-is (both are real, styled classes).
--}}
@props([
    /** Total number of pages. Required. */
    'pageCount',
    /** Current page (1-based). */
    'page' => 1,
    /** Total number of items across all pages. Shows the "{count} results" label when set. */
    'totalItems' => null,
    /** Current page size, for the page-size select. */
    'pageSize' => null,
    /** Options for the page-size select: plain numbers or ['value' => int, 'label' => string]. */
    'pageSizeOptions' => [],
    /** Pages always shown at the start and end. */
    'boundaryCount' => 1,
    /** Pages shown on either side of the current page. */
    'siblingCount' => 1,
    /** Override any of the default text/aria labels (see $defaultLabels below). */
    'labels' => [],
    /** white|transparent. Default: white. */
    'backgroundColor' => null,
    /** Deprecated (Angular 10.1.0-rc.3, React 21.1.0-rc.3): use `backgroundColor`. */
    'background' => null,
    /** top|bottom|none */
    'dividerPosition' => 'top',
    /** between|left|right — `left` / `right` group the slots at the start / end instead of spreading them across the full width. */
    'align' => 'between',
    /** Hide the "X results" label even when totalItems/results slot is set. */
    'hideResults' => false,
    /** Hide the page-size select even when pageSizeOptions is non-empty. */
    'hidePageSize' => false,
    /** Hide the pager (prev/next + page list). */
    'hidePager' => false,
    /** Hide the prev/next arrow buttons inside the pager. */
    'hideArrows' => false,
    /** Keep prev/next arrows rendered (but disabled) at the first/last page. */
    'disableArrowsAtBoundary' => false,
    /** tedi-button variant for the prev/next arrows. */
    'arrowVariant' => 'neutral',
    /** Render previous/next labels as visible button text next to the arrow icon. */
    'showArrowLabels' => false,
    /** Material Symbols icon name for the previous-page arrow. */
    'previousIcon' => 'arrow_back',
    /** Material Symbols icon name for the next-page arrow. */
    'nextIcon' => 'arrow_forward',
    /** Show a heading in the mobile page-jump / page-size picker sheets. */
    'showModalTitle' => true,
    /** Closure(int $page): ?string building the href for a page link. Required for pages to be real links. */
    'pageUrl' => null,
    /** Extra attributes forwarded to the page-size <select> (e.g. wire:model). */
    'pageSizeAttributes' => [],
])

@php
    $range = fn (int $start, int $end) => $end < $start ? [] : range($start, $end);

    $usePagination = function (int $page, int $pageCount, int $boundaryCount, int $siblingCount) use ($range): array {
        if ($pageCount <= 0) {
            return [];
        }

        $safeBoundary = max(0, $boundaryCount);
        $safeSibling = max(0, $siblingCount);
        $currentPage = max(1, min($pageCount, $page));
        $windowSize = $safeBoundary * 2 + $safeSibling * 2 + 3;

        if ($pageCount <= $windowSize) {
            $pageList = $range(1, $pageCount);
        } else {
            $edgeRun = $safeBoundary + $safeSibling * 2 + 2;
            $startThreshold = $safeBoundary + $safeSibling + 2;
            $endThreshold = $pageCount - $safeBoundary - $safeSibling - 1;

            if ($currentPage <= $startThreshold) {
                $pageList = array_merge($range(1, $edgeRun), ['ellipsis'], $range($pageCount - $safeBoundary + 1, $pageCount));
            } elseif ($currentPage >= $endThreshold) {
                $pageList = array_merge($range(1, $safeBoundary), ['ellipsis'], $range($pageCount - $edgeRun + 1, $pageCount));
            } else {
                $pageList = array_merge(
                    $range(1, $safeBoundary),
                    ['ellipsis'],
                    $range($currentPage - $safeSibling, $currentPage + $safeSibling),
                    ['ellipsis'],
                    $range($pageCount - $safeBoundary + 1, $pageCount)
                );
            }
        }

        $items = [[
            'type' => 'previous',
            'page' => $currentPage > 1 ? $currentPage - 1 : null,
            'selected' => false,
            'disabled' => $currentPage <= 1,
        ]];

        foreach ($pageList as $entry) {
            $items[] = $entry === 'ellipsis'
                ? ['type' => 'ellipsis', 'page' => null, 'selected' => false, 'disabled' => true]
                : ['type' => 'page', 'page' => $entry, 'selected' => $entry === $currentPage, 'disabled' => false];
        }

        $items[] = [
            'type' => 'next',
            'page' => $currentPage < $pageCount ? $currentPage + 1 : null,
            'selected' => false,
            'disabled' => $currentPage >= $pageCount,
        ];

        return $items;
    };

    $emptyNavItem = ['type' => 'page', 'page' => null, 'selected' => false, 'disabled' => true];

    $currentPage = $pageCount > 0 ? max(1, min($pageCount, $page)) : 1;
    $items = $usePagination($currentPage, $pageCount, $boundaryCount, $siblingCount);
    $previousItem = $items[0] ?? $emptyNavItem;
    $nextItem = $items[count($items) - 1] ?? $emptyNavItem;
    $pageItems = count($items) > 2 ? array_slice($items, 1, -1) : [];

    // mergedLabels()
    $defaultLabels = [
        'ariaLabel' => __('tedi::tedi.pagination.title'),
        'previous' => __('tedi::tedi.pagination.prev-page'),
        'next' => __('tedi::tedi.pagination.next-page'),
        'pageAriaLabel' => fn (int $p) => __('tedi::tedi.pagination.page', ['page' => $p]),
        'results' => fn (int $count) => trans_choice('tedi::tedi.pagination.results', $count, ['count' => $count]),
        'pageSize' => __('tedi::tedi.pagination.page-size'),
        'pageStatus' => fn (int $p, int $total) => __('tedi::tedi.pagination.page-status', ['page' => $p, 'total' => $total]),
        'pageTitle' => __('tedi::tedi.pagination.page-title'),
        'pageSizeTitle' => __('tedi::tedi.pagination.page-size-title'),
    ];
    $mergedLabels = array_replace($defaultLabels, $labels);
    // Angular 10: the current page is conveyed by aria-current="page", so its
    // label defaults to the (merged) pageAriaLabel. currentPageAriaLabel is
    // deprecated upstream; a different label makes screen readers say it twice.
    $mergedLabels['currentPageAriaLabel'] ??= $mergedLabels['pageAriaLabel'];

    $showResults = ! $hideResults && ($totalItems !== null || isset($results));
    $showPageSizeSelect = ! $hidePageSize && count($pageSizeOptions) > 0;
    $showPager = ! $hidePager && $pageCount > 1;
    $showArrows = ! $hideArrows;
    $showPrevious = $showArrows && ($disableArrowsAtBoundary || ! $previousItem['disabled']);
    $showNext = $showArrows && ($disableArrowsAtBoundary || ! $nextItem['disabled']);

    $pageSizeSelectOptions = array_map(
        fn ($option) => is_array($option) ? $option : ['value' => $option, 'label' => (string) $option],
        $pageSizeOptions
    );

    $statusText = $pageCount > 1 ? $mergedLabels['pageStatus']($currentPage, $pageCount) : '';

    $linkFor = fn (?int $targetPage) => $targetPage !== null && $pageUrl ? $pageUrl($targetPage) : null;

    // selectedPageSizeLabel(): a labelled option's text, else the number.
    $selectedPageSizeOption = collect($pageSizeSelectOptions)->first(fn ($option) => $option['value'] === $pageSize);
    $selectedPageSizeLabel = $selectedPageSizeOption['label'] ?? ($pageSize !== null ? (string) $pageSize : '');

    // The compact page picker builds its rows in the browser (see the header):
    // one call of each per-page closure with a sentinel page, or, for a
    // `page-url` that does not echo the page back verbatim, every href.
    $pickerConfig = null;
    if ($showPager) {
        $sentinel = (string) PHP_INT_MAX;
        $template = function (?callable $build) use ($sentinel): ?string {
            if (! $build) {
                return null;
            }
            try {
                $built = (string) $build(PHP_INT_MAX);
            } catch (\Throwable) {
                return null;
            }

            return substr_count($built, $sentinel) === 1 ? $built : null;
        };
        $hrefTemplate = $template($pageUrl);
        $pickerConfig = [
            'sentinel' => $sentinel,
            'page' => $currentPage,
            'pageCount' => $pageCount,
            'hrefTemplate' => $hrefTemplate,
            'hrefs' => $pageUrl && $hrefTemplate === null ? array_map(fn (int $p) => $pageUrl($p), range(1, $pageCount)) : null,
            // A label closure that formats the number (no verbatim echo)
            // leaves the rows named by their number alone.
            'pageLabel' => $template($mergedLabels['pageAriaLabel']),
            'currentPageLabel' => $template($mergedLabels['currentPageAriaLabel']),
        ];
    }
@endphp

<div
    data-name="tedi-pagination"
    {{ $attributes->merge([
        'x-data' => 'tediPagination('.\Illuminate\Support\Js::from(['pageSizeLabel' => $selectedPageSizeLabel]).')',
    ])->class([
        'tedi-pagination',
        'tedi-pagination--bg-'.($backgroundColor ?? $background ?? 'white'),
        'tedi-pagination--divider-'.$dividerPosition => $dividerPosition !== 'none',
        'tedi-pagination--align-'.$align => $align !== 'between',
        'tedi-pagination--no-pager' => ! $showPager,
        'tedi-pagination--no-results' => ! $showResults,
        'tedi-pagination--no-page-size' => ! $showPageSizeSelect,
        'tedi-pagination--arrow-labels' => (bool) $showArrowLabels,
    ]) }}
>
    <span class="tedi-pagination__status" role="status" aria-live="polite" aria-atomic="true">
        {{ $statusText }}
    </span>

    <div class="tedi-pagination__slot-start">
        @if ($showResults)
            @if (isset($results))
                {{ $results }}
            @else
                <span class="tedi-pagination__results">{{ $mergedLabels['results']((int) $totalItems) }}</span>
            @endif
        @endif
    </div>

    <div class="tedi-pagination__slot-center">
        @if ($showPager)
            <nav class="tedi-pagination__nav" aria-label="{{ $mergedLabels['ariaLabel'] }}">
                @if ($showPrevious)
                    <tedi:button
                        :href="$linkFor($previousItem['page']) ?? '#'"
                        :disabled="$linkFor($previousItem['page']) === null"
                        :variant="$arrowVariant"
                        size="small"
                        :icon-start="$previousIcon"
                        :icon-only="! $showArrowLabels"
                        :aria-label="$showArrowLabels ? null : $mergedLabels['previous']"
                        class="tedi-pagination__nav-button tedi-pagination__nav-button--previous"
                    >@if ($showArrowLabels){{ $mergedLabels['previous'] }}@endif</tedi:button>
                @endif

                <ul class="tedi-pagination__list" x-show="! compact">
                    @foreach ($pageItems as $item)
                        @if ($item['type'] === 'ellipsis')
                            <li class="tedi-pagination__item tedi-pagination__item--ellipsis" aria-hidden="true">&hellip;</li>
                        @else
                            <li class="tedi-pagination__item">
                                <a
                                    @if ($linkFor($item['page'])) href="{{ $linkFor($item['page']) }}" @else aria-disabled="true" role="link" @endif
                                    class="tedi-pagination__page{{ $item['selected'] ? ' tedi-pagination__page--selected' : '' }}"
                                    aria-label="{{ $item['selected'] ? $mergedLabels['currentPageAriaLabel']($item['page']) : $mergedLabels['pageAriaLabel']($item['page']) }}"
                                    @if ($item['selected']) aria-current="page" @endif
                                >{{ $item['page'] }}</a>
                            </li>
                        @endif
                    @endforeach
                </ul>

                {{-- useCompactPicker(): below md, in place of the list, the page-jump sheet. --}}
                <tedi:sheet
                    x-effect="if (! compact) open = false"
                    x-init="$watch('open', (value) => value ? pickerShown($el, 'page') : pickerHidden())"
                >
                    <tedi:sheet-trigger>
                        <button
                            type="button"
                            class="tedi-pagination__mobile-trigger"
                            aria-haspopup="dialog"
                            aria-expanded="false"
                            aria-label="{{ $currentPage }} / {{ $pageCount }}, {{ $mergedLabels['ariaLabel'] }}"
                            x-show="compact"
                            x-cloak
                        >
                            <span class="tedi-pagination__mobile-trigger-label" aria-hidden="true"><strong>{{ $currentPage }}</strong><span>/</span><span>{{ $pageCount }}</span></span>
                            <tedi:icon name="arrow_drop_down" />
                        </button>
                    </tedi:sheet-trigger>
                    <tedi:sheet-content :aria-label="$mergedLabels['ariaLabel']">
                        <tedi:sheet-header close-button :title="$showModalTitle ? $mergedLabels['pageTitle'] : null" />
                        <tedi:sheet-body padding="none" class="tedi-pagination__picker-body">
                            <tedi-pagination-option-picker class="tedi-pagination-option-picker">
                                <div
                                    class="tedi-pagination-option-picker__viewport"
                                    style="--_tedi-pagination-option-picker-count: {{ $pageCount }}; position: relative; overflow-y: auto"
                                    x-bind:class="{ 'tedi-pagination-option-picker__viewport--ready': pickerReady }"
                                    x-on:scroll="pickerScroll = $el.scrollTop"
                                    {{-- Read on every open, not at init: a Livewire morph keeps
                                         the scope but patches this attribute. --}}
                                    data-tedi-pagination-picker="{{ json_encode($pickerConfig) }}"
                                >
                                    <div style="position: relative" x-bind:style="{ height: pageRowsHeight() }">
                                        <div style="position: absolute; top: 0; left: 0; width: 100%" x-bind:style="{ transform: pageRowsOffset() }">
                                            <template x-for="row in pageRows()" x-bind:key="row">
                                                {{-- Upstream's rows are buttons, which the vendored rule
                                                     styles; an <a> also needs the UA underline off. --}}
                                                <a
                                                    class="tedi-pagination-option-picker__item"
                                                    style="text-decoration: none"
                                                    x-bind:class="{
                                                        'tedi-pagination-option-picker__item--selected': row === pickerPage,
                                                        'tedi-pagination-option-picker__item--last': row === pickerPageCount,
                                                    }"
                                                    x-bind:href="pageHref(row)"
                                                    x-bind:aria-disabled="pageHref(row) === null ? 'true' : null"
                                                    x-bind:role="pageHref(row) === null ? 'link' : null"
                                                    x-bind:aria-current="row === pickerPage ? 'true' : null"
                                                    x-bind:aria-label="pageLabel(row)"
                                                    x-on:click="close()"
                                                >
                                                    <span
                                                        class="tedi-pagination-option-picker__radio"
                                                        x-bind:class="{ 'tedi-pagination-option-picker__radio--selected': row === pickerPage }"
                                                        aria-hidden="true"
                                                    ></span>
                                                    <span class="tedi-pagination-option-picker__label" x-text="row"></span>
                                                </a>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </tedi-pagination-option-picker>
                        </tedi:sheet-body>
                    </tedi:sheet-content>
                </tedi:sheet>

                @if ($showNext)
                    <tedi:button
                        :href="$linkFor($nextItem['page']) ?? '#'"
                        :disabled="$linkFor($nextItem['page']) === null"
                        :variant="$arrowVariant"
                        size="small"
                        :icon-end="$nextIcon"
                        :icon-only="! $showArrowLabels"
                        :aria-label="$showArrowLabels ? null : $mergedLabels['next']"
                        class="tedi-pagination__nav-button tedi-pagination__nav-button--next"
                    >@if ($showArrowLabels){{ $mergedLabels['next'] }}@endif</tedi:button>
                @endif
            </nav>
        @endif
    </div>

    <div class="tedi-pagination__slot-end">
        @if ($showPageSizeSelect)
            @php $pageSizeLabelId = \Tedi\Livewire\Tedi::id('tedi-pagination__page-size-label'); @endphp
            <div class="tedi-pagination__page-size">
                <span class="tedi-pagination__page-size-label" id="{{ $pageSizeLabelId }}">{{ $mergedLabels['pageSize'] }}</span>
                <div class="tedi-pagination__page-size-select tedi-select" x-show="! compact">
                    <select
                        class="tedi-select__trigger tedi-input tedi-input--small"
                        aria-labelledby="{{ $pageSizeLabelId }}"
                        data-tedi-pagination-page-size
                        x-on:change="pageSizeLabel = $el.options[$el.selectedIndex]?.text.trim() ?? pageSizeLabel"
                        {{ (new \Illuminate\View\ComponentAttributeBag)->merge($pageSizeAttributes) }}
                    >
                        @foreach ($pageSizeSelectOptions as $option)
                            <option value="{{ $option['value'] }}" @selected($pageSize === $option['value'])>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- useCompactPicker(): below md, in place of the select, the page-size sheet. --}}
                <tedi:sheet
                    x-effect="if (! compact) open = false"
                    x-init="$watch('open', (value) => value ? pickerShown($el, 'pageSize') : pickerHidden())"
                >
                    <tedi:sheet-trigger>
                        <button
                            type="button"
                            class="tedi-pagination__page-size-trigger"
                            aria-haspopup="dialog"
                            aria-expanded="false"
                            aria-label="{{ $selectedPageSizeLabel }}, {{ $mergedLabels['pageSize'] }}"
                            x-show="compact"
                            x-cloak
                            x-bind:aria-label="pageSizeLabel + ', ' + {{ \Illuminate\Support\Js::from($mergedLabels['pageSize']) }}"
                        >
                            <span aria-hidden="true" x-text="pageSizeLabel">{{ $selectedPageSizeLabel }}</span>
                            <tedi:icon name="arrow_drop_down" />
                        </button>
                    </tedi:sheet-trigger>
                    <tedi:sheet-content :aria-label="$mergedLabels['pageSize']">
                        <tedi:sheet-header close-button :title="$showModalTitle ? $mergedLabels['pageSizeTitle'] : null" />
                        <tedi:sheet-body padding="none" class="tedi-pagination__picker-body">
                            <tedi-pagination-option-picker class="tedi-pagination-option-picker">
                                <div
                                    class="tedi-pagination-option-picker__viewport"
                                    style="--_tedi-pagination-option-picker-count: {{ count($pageSizeSelectOptions) }}; position: relative; overflow-y: auto"
                                    x-bind:class="{ 'tedi-pagination-option-picker__viewport--ready': pickerReady }"
                                >
                                    @foreach ($pageSizeSelectOptions as $option)
                                        @php $selected = $option['value'] === ($pageSize ?? $pageSizeSelectOptions[0]['value']); @endphp
                                        <button
                                            type="button"
                                            @class([
                                                'tedi-pagination-option-picker__item',
                                                'tedi-pagination-option-picker__item--selected' => $selected,
                                                'tedi-pagination-option-picker__item--last' => $loop->last,
                                            ])
                                            @if ($selected) aria-current="true" @endif
                                            aria-label="{{ $mergedLabels['pageSize'] }}, {{ $option['label'] }}"
                                            x-on:click="selectPageSize({{ \Illuminate\Support\Js::from((string) $option['value']) }}, {{ \Illuminate\Support\Js::from((string) $option['label']) }}); close()"
                                        >
                                            <span @class([
                                                'tedi-pagination-option-picker__radio',
                                                'tedi-pagination-option-picker__radio--selected' => $selected,
                                            ]) aria-hidden="true"></span>
                                            <span class="tedi-pagination-option-picker__label">{{ $option['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </tedi-pagination-option-picker>
                        </tedi:sheet-body>
                    </tedi:sheet-content>
                </tedi:sheet>
            </div>
        @endif
    </div>

</div>
