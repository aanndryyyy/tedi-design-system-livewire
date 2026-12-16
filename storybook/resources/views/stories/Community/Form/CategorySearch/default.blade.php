@storybook([
    'name' => 'Search',
    'order' => 1,
    'status' => 'subset',
    'args' => [
        'size' => 'default',
        'mobile' => 'Automatic',
        'disabled' => false,
        'showCountInResultsPanel' => true,
        'searchBarWidth' => '30rem',
        'textResultsPanelWidth' => '48rem',
        'maxPanelHeight' => 'min(32rem, 70dvh)',
        'showSearchButton' => true,
        'extraSmallSearchIcon' => false,
        'id' => '',
        'className' => '',
    ],
    'argTypes' => [
        'size' => ['control' => 'inline-radio', 'options' => ['small', 'default', 'large'], 'description' => 'Control size, also passed to renderFilters.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => 'default']]],
        'mobile' => ['control' => 'inline-radio', 'options' => ['Automatic', 'Mobile', 'Desktop'], 'description' => 'Automatic follows the below-md breakpoint; Mobile and Desktop override it.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => 'Automatic (below md)']]],
        'disabled' => ['control' => 'boolean', 'description' => 'Disables category selection, filter fields, searching and clearing. The panel can still be closed.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Interaction', 'defaultValue' => ['summary' => 'false']]],
        'showCountInResultsPanel' => ['control' => 'boolean', 'description' => 'Show the count above filter results. Does not affect the count in the Show results button.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Text', 'defaultValue' => ['summary' => 'true']]],
        'searchBarWidth' => ['control' => 'text', 'description' => 'Whole search-bar width, including the category dropdown. Use a CSS length such as 480px.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => '100%']]],
        'textResultsPanelWidth' => ['control' => 'text', 'description' => 'Desktop text-results width. Use a CSS length such as 480px in this text control.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => '100%']]],
        'maxPanelHeight' => ['control' => 'text', 'description' => 'Maximum desktop panel height; longer content scrolls inside it. Also limited by the space below the bar.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => 'min(32rem, 70dvh)']]],
        'showSearchButton' => ['control' => 'boolean', 'description' => 'The example\'s Show search button switch: the text category\'s `showSearchButton`.', 'table' => ['category' => 'Example']],
        'extraSmallSearchIcon' => ['control' => 'boolean', 'description' => 'The example\'s Extra small search icon switch: `search-button-icon-size` 12 when on, TEDI default when off.', 'table' => ['category' => 'Example']],
        'id' => ['control' => 'text', 'description' => 'DOM ID prefix for the component, input and panel. Use unique IDs when rendering several instances.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Accessibility', 'defaultValue' => ['summary' => 'Generated unique ID']]],
        'className' => ['control' => 'text', 'description' => 'Additional CSS class on the outer component element.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout']],
    ],
])

{{-- Upstream's AddressSearchExample. Its two in-story switches change props of
     a mounted component, which a server-rendered one cannot take in place, so
     they are this story's controls (as is its size button group: use `size`).
     onSearch is the category's `tedi:search` listener; its 2-second promise is
     upstream's. --}}
@php
    $mobileValue = ['Mobile' => true, 'Desktop' => false][$mobile] ?? null;
@endphp

<div style="width: 30rem; max-width: 100%; min-height: 24rem">
    <div x-data="{
        addresses: [
            'Kasevälja tee 127, Rohelise küla, Näidise vald, Harju maakond, 12345',
            'Kasevälja tee 129a, Rohelise küla, Näidise vald, Harju maakond, 12345',
            'Männimetsa põik 42, Päikeseküla, Näidise vald, Tartu maakond, 54321',
        ],
        findAddresses(query) {
            return new Promise((resolve) => setTimeout(() => resolve(
                this.addresses.filter((address) => address.toLowerCase().includes(query.trim().toLowerCase()))
            ), 2000));
        },
    }">
        <tedi:category-search
            :id="$id ?: null"
            :class="$className ?: null"
            :size="$size"
            :mobile="$mobileValue"
            :disabled="(bool) $disabled"
            :show-count-in-results-panel="(bool) $showCountInResultsPanel"
            :search-bar-width="$searchBarWidth ?: '100%'"
            :text-results-panel-width="$textResultsPanelWidth ?: '100%'"
            :max-panel-height="$maxPanelHeight ?: 'min(32rem, 70dvh)'"
            :search-button-icon-size="$extraSmallSearchIcon ? 12 : null"
            :categories="[
                ['id' => 'addresses', 'label' => 'Addresses', 'mode' => 'search', 'placeholder' => 'Search addresses', 'minQueryLength' => 3, 'showSearchButton' => (bool) $showSearchButton],
            ]"
        >
            <tedi:category-search-category category="addresses" x-on:tedi:search="$event.detail.respond(findAddresses($event.detail.value))">
                <x-slot:results>
                    <div>
                        <template x-for="address in result" :key="address">
                            <div><tedi:link :underline="false" x-on:click="selectResult(address)"><span x-text="address"></span></tedi:link></div>
                        </template>
                    </div>
                </x-slot:results>
            </tedi:category-search-category>
        </tedi:category-search>
    </div>
</div>
