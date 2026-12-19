{{--
    One category of tedi:category-search (React community `form/category-search`).

    Upstream defines a category as an object of callbacks
    (`defineCategorySearchCategory`); Blade has no render props, so the
    callbacks that render become this component's slots and the callbacks that
    compute become DOM events (see resources/js/src/category-search.js):

      `filters` slot       renderFilters — the fields only; this component
                           supplies the form, its fieldset and the actions.
                           Give each field a `name`: the submitted value is the
                           form's FormData as an object.
      `validation` slot    validationMessage — application content, usually a
                           tedi:alert, placed by the root's
                           `validation-position`. Whatever it renders counts as
                           a message, so render it conditionally (`x-if`,
                           `@if`), not with `x-show`.
      `results` slot       renderResults. The scope exposes `result`, `query`
                           (text) / `filters` (category), `validation` and
                           `selectResult(text)`.
      `tedi:search`        onSearch; `tedi:validate-filters`: validateFilters.
                           Both bubble from this element with `detail`
                           `{ category, value, signal, respond(result, getResultCount?) }`.

    Divergences: the fieldset's single column is `minmax(0, 1fr)` inline (see
    below); the Search button's loading state while validateFilters is pending
    is drawn inline, since tedi:button has none; the loading spinner is
    React's size 36; the error message
    is inserted with x-if so its `role="alert"` announces. validateFilters'
    result is not rendered for you, unlike React, which renders it in the fieldset: show
    `validation` in the `validation` slot, or nothing appears while the form
    stays up.

    It reads its definition (label, mode) from the root's `categories` by
    `category` id, and the root's size, labels and options through @aware
    (the same defaults as the root, CONVENTIONS.md §3). Its markup is the
    panel content upstream renders for the category: the filter form, then the
    results view (spinner, error, results with their notices, footer). Only
    the selected category's is shown.
--}}
@aware([
    'categories' => [],
    'size' => 'default',
    'disabled' => false,
    'labels' => [],
    'validationPosition' => 'before',
    'showCountInResultsPanel' => true,
])

@props([
    /** Id of the category in the root's `categories`. Required. */
    'category' => null,
])

@php
    $definition = collect($categories)->first(fn ($item) => (string) ($item['id'] ?? '') === (string) $category)
        ?? ['id' => (string) $category, 'label' => (string) $category, 'mode' => 'search'];
    $categoryId = (string) ($definition['id'] ?? $category);
    $categoryLabel = (string) ($definition['label'] ?? $categoryId);
    $textMode = ($definition['mode'] ?? 'search') !== 'category';
    $resolvedLabels = \Tedi\Livewire\Tedi::categorySearchLabels($labels);
    $buttonSize = $size === 'small' ? 'small' : 'default';
    $idJs = \Illuminate\Support\Js::from($categoryId);
    $loadingDescriptionId = \Tedi\Livewire\Tedi::id('tedi-category-search-loading');
@endphp

<div
    {{ $attributes->merge(['data-category-search-category' => $categoryId]) }}
    x-data="tediCategorySearchCategory({{ $idJs }})"
    x-show="isActive({{ $idJs }})"
>
    @unless ($textMode)
        <form x-show="panelView === 'filters'" x-on:submit.prevent.stop="submitFilters($event)">
            {{-- minmax(0, 1fr): the port's form-field has a min-content width
                 (its input is not width: 100%, as React's TextField is), which
                 an auto column would grow to and overflow a narrow panel. --}}
            <fieldset
                class="tedi-category-search__fields"
                style="grid-template-columns: minmax(0, 1fr)"
                @disabled($disabled)
                x-on:input="filtersEdited({{ $idJs }})"
                x-on:change="filtersEdited({{ $idJs }})"
            >
                <legend class="tedi-category-search__sr-only">{{ $categoryLabel }}</legend>
                @if ($validationPosition !== 'after')
                    <div data-category-search-validation style="display: contents">{{ $validation ?? '' }}</div>
                @endif
                {{ $filters ?? '' }}
                @if ($validationPosition === 'after')
                    <div data-category-search-validation style="display: contents">{{ $validation ?? '' }}</div>
                @endif
            </fieldset>
            <div @class(['tedi-category-search__footer', 'tedi-category-search__footer--large' => $size === 'large'])>
                <tedi:link :underline="false" style="align-items: center" :size="$buttonSize" x-on:click="closePanel()">{{ $resolvedLabels['close'] }}</tedi:link>
                <tedi:button variant="secondary" :size="$buttonSize" :disabled="$disabled" x-on:click="clearSearch()">{{ $resolvedLabels['clear'] }}</tedi:button>
                {{-- React's isLoading Button while validateFilters is pending:
                     still focusable and submittable (submitFilters swallows the
                     submit), aria-disabled, the label hidden behind an 18px
                     spinner and, since React 22 (#1110), no aria-busy but a
                     description: the visually hidden `button.loading` text.
                     The assertive announcement on the switch into loading is
                     not ported. tedi:button has no loading state, so its
                     disabled colours are applied inline. --}}
                <tedi:button
                    type="submit"
                    :size="$buttonSize"
                    :disabled="$disabled"
                    x-bind:aria-disabled="validatingFilters ? 'true' : null"
                    x-bind:aria-describedby="validatingFilters ? '{{ $loadingDescriptionId }}' : null"
                    x-bind:style="validatingFilters ? 'position: relative; color: var(--button-main-disabled-general-text); background: var(--button-main-disabled-general-background); border-color: var(--button-main-disabled-general-border)' : ''"
                >
                    <span x-bind:style="validatingFilters ? 'visibility: hidden' : ''">{{ $resolvedLabels['search'] }}</span>
                    <tedi:spinner :size="18" x-show="validatingFilters" style="display: none; position: absolute; inset: 0; margin: auto; stroke: currentcolor" />
                    <template x-if="validatingFilters"><span id="{{ $loadingDescriptionId }}" aria-hidden="true" class="sr-only">{{ __('tedi::tedi.button.loading') }}</span></template>
                </tedi:button>
            </div>
        </form>
    @endunless

    <div x-show="panelView === 'results'">
        <tedi:spinner :size="36" :label="$resolvedLabels['loading']" class="tedi-category-search__loading" x-show="loading" style="display: none" />
        {{-- Inserted, not shown: a live region announces content added to the page. --}}
        <template x-if="hasError"><p role="alert">{{ $resolvedLabels['searchError'] }}</p></template>
        <div aria-label="{{ $resolvedLabels['results'] }}" x-show="showResults" style="display: none">
            @unless ($textMode)
                <p x-show="filtersChanged" style="display: none">{{ $resolvedLabels['filtersChanged'] }}</p>
                @if ($showCountInResultsPanel)
                    <p x-show="count !== undefined && count > 0" style="display: none" x-text="resultCountLabel(count)"></p>
                @endif
            @endunless
            <tedi:empty-state type="inside" x-show="showEmptyState" style="display: none">{{ $resolvedLabels['noResults'] }}</tedi:empty-state>
            <div x-show="count !== 0">{{ $results ?? '' }}</div>
        </div>
        <div @class(['tedi-category-search__footer', 'tedi-category-search__footer--large' => $size === 'large'])>
            <tedi:link :underline="false" style="align-items: center" :size="$buttonSize" x-on:click="closePanel()">{{ $resolvedLabels['close'] }}</tedi:link>
            @if ($textMode)
                <tedi:button :size="$buttonSize" :disabled="$disabled" x-show="hasError" style="display: none" x-on:click="submitSearch()">{{ $resolvedLabels['search'] }}</tedi:button>
            @endif
        </div>
    </div>
</div>
