{{--
    TEDI Category search (React community).
    Port of react/src/community/components/form/category-search/
    {category-search.tsx, category-search.types.ts, use-category-search.ts,
    category-search.module.scss} at React 22.0.0-rc.1 (#1237: validateFilters,
    searchOnOpen, and `maxPanelHeight` narrowed to lengths). React-only, so it
    follows CONVENTIONS.md §13; the stylesheet is vendored verbatim.

    A search bar whose category dropdown switches between a live text search
    and category-specific filter forms. The desktop panel is non-modal; the
    mobile presentation is a full-screen modal. Behaviour is
    `tediCategorySearch` (resources/js/src/category-search.js), which documents
    how each React callback maps onto this markup.

    CATEGORIES. `categories` carries what upstream's definitions carry besides
    their callbacks: `id`, `label`, `mode` ('search' | 'category'),
    `placeholder`, `showSearchButton`, `minQueryLength`, `initialQuery` (text)
    and `searchOnOpen` (filters). Each category's markup is a
    `tedi:category-search-category` in the slot, matched by its `category` id:
    its `filters`, `validation` and `results` slots are upstream's
    renderFilters, validationMessage and renderResults, and its `tedi:search` /
    `tedi:validate-filters` DOM events are onSearch and validateFilters. Every
    category needs one.

    STATE. Uncontrolled by default, as upstream: `default-category-id` and
    `default-open` are initial values. `category-id` / `open` (or an Alpine
    `x-bind:data-category-id` / `x-bind:data-open` on this tag) make it
    controlled: interactions then only request changes, as the bubbling
    `tedi:category-change` (`detail.categoryId`) and `tedi:open-change`
    (`detail.open`) events, and a changed attribute applies them.
    `minimize-counter` is upstream's minimizeCounter (`data-minimize-counter`,
    as `tedi:dock-panel`'s): a later change requests closing.

    Divergences:

    * The DROPDOWN is the port's `tediDropdown` (CONVENTIONS.md §11) written
      out by hand rather than through `tedi:dropdown`: the vendored SCSS styles
      `.tedi-category-search__suffix > button`, and the component's wrapper
      elements would sit between the two. For the same reason the input group
      is written out with Angular's input-group classes, the suffix carrying
      `tedi-category-search__suffix` as React's does. The items are
      `menuitemradio`s with `aria-checked`, marked selected with
      `tedi-dropdown-item--selected` (React's `tedi-dropdown__item--active`).
      The menu is not portalled, so it sits inside the root.
    * The selector button restates inline the vendored `__suffix > button`
      gap, padding and alignment that Angular's input-group rules outrank
      (React's input group does not); the values are the vendored ones.
    * Panels are not portalled (CONVENTIONS.md §11). The category menu and the
      desktop panel sit inside the root, so an overlay written earlier on the
      page may need a stacking context to stay above them.
    * Methods called from the nested dropdown / modal / form-field scopes
      resolve names there first, so a consumer's own Alpine state should not
      reuse this scope's names (`isOpen`, `category`, `state`, `loading`, …).
    * LINK BUTTONS. React's `visualType="link"` Button has no Angular
      counterpart; those actions are `tedi:link` buttons without underline,
      their content centred inline so the large size's taller buttons match.
      A wrapped action row is a few pixels shorter than React's.
    * MOBILE MODAL. `tedi:modal` has no standalone fullscreen style, so the
      edge-to-edge modal is its `left` position (full height, square corners,
      its slide-in animation) at `100vw`, with the outer border made
      transparent through `--modal-border-outer`. Its close button is
      `tedi:modal-header`'s, named by the port's translation rather than
      `labels.close`, and it always returns focus on close (upstream skips that
      after `minimizeCounter`). The presentation switch moves the bar, the
      panel and the live region into the modal, so drafts survive it.
    * `panel-boundary` is a CSS selector (upstream: an Element). Without one
      the panel is limited by the viewport and every ancestor that clips
      overflow, which is what floating-ui's clipping ancestors resolve to.
    * Text categories share one search field. When they disagree on
      `showSearchButton`, the button is hidden for the categories without it,
      but no inline search icon is drawn in its place.
    * The filter toggle has no id; upstream gives it the text input's id
      (`<id>-input`), which here would be a duplicate while both exist.
    * `tedi-category-search--default` and `tedi-category-search__menu--default`
      are not emitted: the vendored SCSS styles only the small and large
      modifiers (CONVENTIONS.md §4's ruling on classes with no rule).
    * Breakpoint props are not ported (CONVENTIONS.md §7): `mobile` null
      follows the below-md breakpoint in the browser, true / false override it.
--}}
@props([
    /** Category definitions: [['id' => …, 'label' => …, 'mode' => 'search'|'category', …], …]. Required. */
    'categories' => [],
    /** DOM id of the root, and the prefix of the input, panel and menu ids. Generated when omitted. */
    'id' => null,
    /** Controlled category id (rendered as `data-category-id`). Changes wait for a pending search. */
    'categoryId' => null,
    /** Initially selected category for uncontrolled use. Defaults to the first. */
    'defaultCategoryId' => null,
    /** Controlled visibility (rendered as `data-open`). */
    'open' => null,
    /** Initial visibility for uncontrolled use. */
    'defaultOpen' => false,
    /** Application-owned counter; a later change requests closing (`data-minimize-counter`). */
    'minimizeCounter' => null,
    /** Move desktop focus to the text input or panel when opened from outside. */
    'focusOnOpen' => true,
    /** true: mobile modal, false: desktop panel, null: below the md breakpoint. */
    'mobile' => null,
    /** Hide the standalone bar / opener. Controls inside the mobile modal remain. */
    'hideSearchBar' => false,
    /** search|header-button */
    'mobileOpener' => 'search',
    'disabled' => false,
    /** small|default|large */
    'size' => 'default',
    /** Icon size of the search button. Defaults to 18 (small/default) or 24 (large). */
    'searchButtonIconSize' => null,
    /** before|after: where validation content goes relative to the filter fields. */
    'validationPosition' => 'before',
    /** Show the count above filter results. */
    'showCountInResultsPanel' => true,
    /** Overrides of the English labels; `resultCount` takes a `:count` placeholder. */
    'labels' => [],
    /** Width of the whole bar, selector included. A number is px. */
    'searchBarWidth' => '100%',
    /** Desktop text-results panel width. A number is px. */
    'textResultsPanelWidth' => '100%',
    /** Match desktop filter panels to the full bar, selector included. */
    'fullWidthFilterPanel' => false,
    /** Maximum desktop panel height: a length, percentage or math function (no keywords). A number is px. */
    'maxPanelHeight' => 'min(32rem, 70dvh)',
    /** CSS selector of the element whose visible area limits the desktop panel height. */
    'panelBoundary' => null,
])

@php
    $rootId = $id ?: \Tedi\Livewire\Tedi::id('category-search');
    $resolvedLabels = \Tedi\Livewire\Tedi::categorySearchLabels($labels);
    $buttonSize = $size === 'small' ? 'small' : 'default';

    $categoryList = array_values(array_map(fn ($category) => [
        'id' => (string) $category['id'],
        'label' => (string) ($category['label'] ?? $category['id']),
        'mode' => ($category['mode'] ?? 'search') === 'category' ? 'category' : 'search',
        'placeholder' => $category['placeholder'] ?? null,
        'showSearchButton' => ($category['showSearchButton'] ?? true) !== false,
        'minQueryLength' => (int) ($category['minQueryLength'] ?? 1),
        'initialQuery' => (string) ($category['initialQuery'] ?? ''),
        'searchOnOpen' => (bool) ($category['searchOnOpen'] ?? false),
    ], $categories));

    $ids = array_column($categoryList, 'id');
    if (count($ids) !== count(array_unique($ids))) {
        throw new \InvalidArgumentException('tedi:category-search category IDs must be unique.');
    }

    $selectedId = collect([$categoryId, $defaultCategoryId])
        ->first(fn ($candidate) => $candidate !== null && in_array((string) $candidate, $ids, true));
    $selected = collect($categoryList)->firstWhere('id', $selectedId) ?? ($categoryList[0] ?? null);

    $textCategories = array_values(array_filter($categoryList, fn ($c) => $c['mode'] === 'search'));
    $hasText = $textCategories !== [];
    $hasFilters = count($textCategories) < count($categoryList);
    $selectedText = $selected !== null && $selected['mode'] === 'search';

    // Text categories share one field: the button shows when any of them wants it.
    $showSearchButton = collect($textCategories)->contains(fn ($c) => $c['showSearchButton']);
    $mixedSearchButton = $showSearchButton && collect($textCategories)->contains(fn ($c) => ! $c['showSearchButton']);

    $buttonConfig = array_filter([
        'icon' => 'search',
        'ariaLabel' => $resolvedLabels['search'],
        'iconSize' => $searchButtonIconSize,
    ], fn ($value) => $value !== null);
    $searchButton = $showSearchButton ? $buttonConfig : null;

    // The mobile opener follows the selected category; a filter category
    // leaves showSearchButton unset, which upstream shows.
    $openerWantsButton = fn ($c) => $c['mode'] === 'category' || $c['showSearchButton'];
    $openerButton = collect($categoryList)->contains($openerWantsButton) ? $buttonConfig : null;
    $mixedOpenerButton = $openerButton !== null && ! collect($categoryList)->every($openerWantsButton);
    $openerButtonAttributes = array_filter([
        'x-on:click' => 'openMobile()',
        'x-show' => $mixedOpenerButton ? "category.mode === 'category' || category.showSearchButton" : null,
    ]);

    // Angular's input-group rules outrank the vendored `__suffix > button`
    // ones that set these (a `:not()` adds a class of specificity), where
    // React's input group does not. Restated inline, per size.
    $suffixButtonPadding = match ($size) {
        'small' => 'calc(var(--form-field-padding-y-sm) - 2px) var(--form-field-padding-x-md-default)',
        'large' => 'calc(var(--form-field-padding-y-lg) - 2px) var(--form-field-padding-x-lg)',
        default => 'calc(var(--form-field-padding-y-md-default) - 2px) var(--form-field-padding-x-md-default)',
    };
    $suffixButtonStyle = 'display: flex; gap: var(--tedi-dimensions-01); justify-content: space-between; padding: '.$suffixButtonPadding;
    // React's disabled input group greys the addon's children; Angular's
    // `--disabled` rule for them is outranked by its own `--addons` one.
    if ($disabled) {
        $suffixButtonStyle .= '; color: var(--general-text-disabled)';
    }

    $isOpen = $open !== null ? (bool) $open : (bool) $defaultOpen;
    $menuId = $rootId.'-menu';

    $config = [
        'categories' => $categoryList,
        'categoryId' => $categoryId,
        'defaultCategoryId' => $defaultCategoryId,
        'open' => $open,
        'defaultOpen' => (bool) $defaultOpen,
        'focusOnOpen' => (bool) $focusOnOpen,
        'mobile' => $mobile === null ? null : (bool) $mobile,
        'hideSearchBar' => (bool) $hideSearchBar,
        'disabled' => (bool) $disabled,
        'fullWidthFilterPanel' => (bool) $fullWidthFilterPanel,
        'panelBoundary' => $panelBoundary ?: null,
        'labels' => $resolvedLabels,
    ];

    $rootStyle = 'width: '.\Tedi\Livewire\Tedi::categorySearchLength($searchBarWidth)
        .'; --category-search-text-results-panel-width: '.\Tedi\Livewire\Tedi::categorySearchLength($textResultsPanelWidth)
        .'; --category-search-panel-max-height: '.\Tedi\Livewire\Tedi::categorySearchLength($maxPanelHeight, true).';';
@endphp

<div
    id="{{ $rootId }}"
    {{ $attributes->class([
        'tedi-category-search',
        'tedi-category-search--'.$size => $size !== 'default',
    ])->merge(array_filter([
        'data-open' => $open === null ? null : ($open ? 'true' : 'false'),
        'data-category-id' => $categoryId === null ? null : (string) $categoryId,
        'data-minimize-counter' => $minimizeCounter === null ? null : (string) $minimizeCounter,
    ], fn ($value) => $value !== null))->style($rootStyle) }}
    x-data="tediCategorySearch({{ \Illuminate\Support\Js::from($config) }})"
    x-on:keydown="onKeydown($event)"
>
    {{-- Mobile openers: upstream renders them instead of the bar below md. --}}
    @if (! $hideSearchBar)
        @if ($mobileOpener === 'header-button')
            <tedi:header.mobile-button
                icon="search"
                :label="$resolvedLabels['searchInput']"
                :disabled="$disabled"
                aria-haspopup="dialog"
                x-bind:aria-expanded="isOpen ? 'true' : 'false'"
                x-show="isMobile"
                x-cloak
                x-on:click="openMobile()"
            />
        @else
            <div x-show="isMobile" x-cloak>
                <tedi:search
                    :input-id="$rootId.'-opener'"
                    :label="$resolvedLabels['searchInput']"
                    hide-label
                    :aria-label="$selected['label'] ?? null"
                    :placeholder="$selected['placeholder'] ?? ($selected['label'] ?? '')"
                    :value="$selectedText ? $selected['initialQuery'] : ''"
                    :size="$size"
                    :disabled="$disabled"
                    :clearable="false"
                    :button="$openerButton"
                    :button-attributes="$openerButtonAttributes"
                    readonly
                    aria-haspopup="dialog"
                    x-bind:aria-expanded="isOpen ? 'true' : 'false'"
                    x-bind:value="textDraft"
                    x-bind:placeholder="category.placeholder || category.label"
                    x-effect="$el.closest('[role=search]').setAttribute('aria-label', category.label)"
                    x-on:click="openMobile()"
                    x-on:keydown.enter.prevent="openMobile()"
                />
            </div>
        @endif
    @endif

    {{-- The bar. Its own scope is the desktop category menu (tediDropdown). --}}
    <div
        class="tedi-category-search__bar"
        data-category-search-part="bar"
        @if ($mobile === true || $hideSearchBar) style="display: none" @endif
        x-data="tediDropdown({ placement: 'bottom-end', offset: -4, matchTriggerWidth: false })"
        x-show="barShown"
    >
        <div
            role="group"
            @if ($disabled) aria-disabled="true" @endif
            @class([
                'tedi-input-group',
                'tedi-input-group--addons',
                'tedi-input-group--has-suffix',
                'tedi-input-group--disabled' => $disabled,
            ])
            x-bind:class="{ 'tedi-input-group--has-suffix': ! isMobile }"
        >
            <div class="tedi-input-group__row">
                <div class="tedi-category-search__main" data-category-search-part="main">
                    @if ($hasText)
                        <div @if (! $selectedText) style="display: none" @endif x-show="textMode">
                            <tedi:search
                                :input-id="$rootId.'-input'"
                                :label="$resolvedLabels['searchInput']"
                                hide-label
                                :aria-label="$selectedText ? $selected['label'] : ($textCategories[0]['label'] ?? null)"
                                :placeholder="$selectedText ? ($selected['placeholder'] ?? '') : ''"
                                :value="$selectedText ? $selected['initialQuery'] : ''"
                                :size="$size"
                                :disabled="$disabled"
                                :button="$searchButton"
                                :button-attributes="array_filter([
                                    'x-on:click' => 'submitSearch()',
                                    'x-show' => $mixedSearchButton ? 'category.showSearchButton' : null,
                                ])"
                                :name="$rootId.'-query'"
                                data-category-search-part="input"
                                x-bind:value="textDraft"
                                x-bind:placeholder="category.placeholder || ''"
                                x-bind:aria-controls="panelVisible ? '{{ $rootId }}-panel' : null"
                                x-effect="$el.closest('[role=search]').setAttribute('aria-label', textMode ? category.label : '')"
                                x-on:input="changeQuery($event.target.value)"
                                x-on:keydown.enter.prevent="submitSearch()"
                                x-on:click="reopen()"
                            />
                        </div>
                    @endif

                    @if ($hasFilters)
                        <div
                            class="tedi-category-search__actions"
                            @if ($selectedText) style="display: none" @endif
                            x-show="! textMode"
                        >
                            <tedi:link
                                :underline="false"
                                :size="$buttonSize"
                                icon-start="tune"
                                :disabled="$disabled"
                                style="align-items: center"
                                data-category-search-part="toggle"
                                x-show="! isMobile || canShowResults"
                                x-bind:aria-expanded="panelVisible ? 'true' : 'false'"
                                x-bind:aria-controls="panelVisible ? '{{ $rootId }}-panel' : null"
                                x-on:click="toggleView()"
                            ><span x-text="toggleLabel">{{ $resolvedLabels['filter'] }}</span></tedi:link>
                            <tedi:link
                                :underline="false"
                                :size="$buttonSize"
                                icon-start="close"
                                :disabled="$disabled"
                                style="display: none; align-items: center"
                                x-show="hasSearch"
                                x-on:click="clearFilter()"
                            >{{ $resolvedLabels['cancelFilter'] }}</tedi:link>
                        </div>
                    @endif
                </div>

                <div
                    class="tedi-input-group__suffix tedi-category-search__suffix"
                    @if ($disabled) aria-disabled="true" @endif
                    x-show="! isMobile"
                >
                    <button
                        type="button"
                        class="no-print"
                        style="{{ $suffixButtonStyle }}"
                        @disabled($disabled)
                        aria-label="{{ $resolvedLabels['category'] }}: {{ $selected['label'] ?? '' }}"
                        x-bind:aria-label="categoryButtonLabel"
                        x-bind:disabled="selectorDisabled"
                        x-ref="trigger"
                        x-on:click="toggle()"
                        x-on:keydown="triggerKeydown($event)"
                        x-on:keyup="triggerKeyup($event)"
                        x-on:focusout="triggerFocusout($event)"
                        x-init="initTrigger($el, { ariaHaspopup: null, containerId: {{ \Illuminate\Support\Js::from($menuId) }} })"
                    >
                        {{-- Hidden labels reserve space for the widest category name. --}}
                        <span class="tedi-category-search__category-label">
                            @foreach ($categoryList as $category)
                                <span
                                    @if ($category['id'] !== ($selected['id'] ?? null)) class="tedi-category-search__category-label--hidden" @endif
                                    aria-hidden="{{ $category['id'] === ($selected['id'] ?? null) ? 'false' : 'true' }}"
                                    x-bind:class="{ 'tedi-category-search__category-label--hidden': ! isActive({{ \Illuminate\Support\Js::from($category['id']) }}) }"
                                    x-bind:aria-hidden="isActive({{ \Illuminate\Support\Js::from($category['id']) }}) ? 'false' : 'true'"
                                >{{ $category['label'] }}</span>
                            @endforeach
                        </span>
                        <tedi:icon name="arrow_drop_down" color="inherit" />
                    </button>
                </div>
            </div>
        </div>

        <div
            @class(['tedi-dropdown__panel', 'tedi-category-search__menu', 'tedi-category-search__menu--'.$size => $size !== 'default'])
            x-ref="panel"
            x-show="open"
            x-cloak
            x-on:keydown="menuKeydown($event)"
            x-bind:data-placement="side"
        >
            <tedi-dropdown-content class="tedi-dropdown-content" role="presentation">
                <ul class="tedi-dropdown-content__list" id="{{ $menuId }}" role="menu" aria-labelledby="{{ $menuId }}_trigger">
                    @foreach ($categoryList as $category)
                        <tedi:dropdown-item
                            @class(['tedi-category-search__menu-item', 'tedi-dropdown-item--selected' => $category['id'] === ($selected['id'] ?? null)])
                            role="menuitemradio"
                            aria-checked="{{ $category['id'] === ($selected['id'] ?? null) ? 'true' : 'false' }}"
                            x-bind:aria-checked="isActive({{ \Illuminate\Support\Js::from($category['id']) }}) ? 'true' : 'false'"
                            x-bind:aria-disabled="selectorDisabled ? 'true' : null"
                            x-bind:class="{ 'tedi-dropdown-item--selected': isActive({{ \Illuminate\Support\Js::from($category['id']) }}) }"
                            x-on:click.capture="selectCategory({{ \Illuminate\Support\Js::from($category['id']) }})"
                        >{{ $category['label'] }}</tedi:dropdown-item>
                    @endforeach
                </ul>
            </tedi-dropdown-content>
        </div>
    </div>

    @if ($hideSearchBar)
        {{-- Hidden desktop bars leave the panel anchored at the component's position. --}}
        <div data-category-search-part="anchor-reference"></div>
    @endif

    <section
        id="{{ $rootId }}-panel"
        class="tedi-category-search__panel"
        tabindex="-1"
        aria-label="{{ ($selected['label'] ?? '').': '.$resolvedLabels['filter'] }}"
        data-category-search-part="panel"
        @if (! $isOpen) style="display: none" @endif
        x-bind:class="{ 'tedi-category-search__panel': ! isMobile }"
        x-bind:aria-label="panelLabel"
        x-show="panelVisible"
    >
        {{ $slot }}
    </section>

    <span
        class="tedi-category-search__sr-only"
        role="status"
        aria-live="polite"
        aria-atomic="true"
        data-category-search-part="status"
        x-text="announcement"
    ></span>

    <span hidden data-category-search-part="anchor"></span>

    <tedi:modal
        position="left"
        width="100vw"
        :size="$size === 'small' ? 'small' : 'default'"
        style="--_tedi-modal-max-width: 100vw; --modal-border-outer: transparent"
        x-effect="open = isMobile && isOpen"
        x-on:tedi-modal-close.self="onModalClose($event)"
    >
        <tedi:modal-header>
            <h3>{{ $resolvedLabels['searchInput'] }}</h3>
        </tedi:modal-header>
        <tedi:modal-content>
            <div
                @class([
                    'tedi-category-search',
                    'tedi-category-search--'.$size => $size !== 'default',
                    'tedi-category-search__mobile-body',
                ])
                data-category-search-part="mobile-body"
            >
                <div
                    class="tedi-category-search__mobile-controls"
                    data-category-search-part="mobile-controls"
                    x-data="tediDropdown({ placement: 'bottom-start', offset: -4, matchTriggerWidth: true })"
                >
                    <tedi:button
                        variant="secondary"
                        :size="$buttonSize"
                        icon-start="menu"
                        :disabled="$disabled"
                        aria-label="{{ $resolvedLabels['category'] }}: {{ $selected['label'] ?? '' }}"
                        x-bind:aria-label="categoryButtonLabel"
                        x-bind:disabled="selectorDisabled"
                        x-ref="trigger"
                        x-on:click="toggle()"
                        x-on:keydown="triggerKeydown($event)"
                        x-on:keyup="triggerKeyup($event)"
                        x-on:focusout="triggerFocusout($event)"
                        x-init="initTrigger($el, { ariaHaspopup: null, containerId: {{ \Illuminate\Support\Js::from($menuId.'-mobile') }} })"
                    >
                        <span class="tedi-category-search__category-label" x-text="category.label">{{ $selected['label'] ?? '' }}</span>
                    </tedi:button>

            <div
                        @class(['tedi-dropdown__panel', 'tedi-category-search__menu', 'tedi-category-search__menu--'.$size => $size !== 'default'])
                        x-ref="panel"
                        x-show="open"
                        x-cloak
                        x-on:keydown="menuKeydown($event)"
                        x-bind:data-placement="side"
                    >
                        <tedi-dropdown-content class="tedi-dropdown-content" role="presentation">
                            <ul class="tedi-dropdown-content__list" id="{{ $menuId.'-mobile' }}" role="menu" aria-labelledby="{{ $menuId.'-mobile' }}_trigger">
                                @foreach ($categoryList as $category)
                                    <tedi:dropdown-item
                                        @class(['tedi-category-search__menu-item', 'tedi-dropdown-item--selected' => $category['id'] === ($selected['id'] ?? null)])
                                        role="menuitemradio"
                                        aria-checked="{{ $category['id'] === ($selected['id'] ?? null) ? 'true' : 'false' }}"
                                        x-bind:aria-checked="isActive({{ \Illuminate\Support\Js::from($category['id']) }}) ? 'true' : 'false'"
                                        x-bind:aria-disabled="selectorDisabled ? 'true' : null"
                                        x-bind:class="{ 'tedi-dropdown-item--selected': isActive({{ \Illuminate\Support\Js::from($category['id']) }}) }"
                                        x-on:click.capture="selectCategory({{ \Illuminate\Support\Js::from($category['id']) }})"
                                    >{{ $category['label'] }}</tedi:dropdown-item>
                                @endforeach
                            </ul>
                        </tedi-dropdown-content>
                    </div>
                </div>
            </div>
        </tedi:modal-content>
    </tedi:modal>
</div>
