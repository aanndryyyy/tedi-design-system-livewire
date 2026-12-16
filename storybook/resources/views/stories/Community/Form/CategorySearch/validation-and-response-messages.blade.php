@storybook([
    'name' => 'Category search with validateFilters and response messages',
    'order' => 8,
    'status' => 'subset',
    'args' => [
        'size' => 'default',
        'mobile' => 'Automatic',
        'disabled' => false,
        'showCountInResultsPanel' => true,
        'searchBarWidth' => '30rem',
        'maxPanelHeight' => 'min(32rem, 70dvh)',
        'fullWidthFilterPanel' => false,
    ],
    'argTypes' => [
        'size' => ['control' => 'inline-radio', 'options' => ['small', 'default', 'large'], 'description' => 'Control size, also passed to renderFilters.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => 'default']]],
        'mobile' => ['control' => 'inline-radio', 'options' => ['Automatic', 'Mobile', 'Desktop'], 'description' => 'Automatic follows the below-md breakpoint; Mobile and Desktop override it.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => 'Automatic (below md)']]],
        'disabled' => ['control' => 'boolean', 'description' => 'Disables category selection, filter fields, searching and clearing. The panel can still be closed.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Interaction', 'defaultValue' => ['summary' => 'false']]],
        'showCountInResultsPanel' => ['control' => 'boolean', 'description' => 'Show the count above filter results. Does not affect the count in the Show results button.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Text', 'defaultValue' => ['summary' => 'true']]],
        'searchBarWidth' => ['control' => 'text', 'description' => 'Whole search-bar width, including the category dropdown. Use a CSS length such as 480px.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => '100%']]],
        'maxPanelHeight' => ['control' => 'text', 'description' => 'Maximum desktop panel height; longer content scrolls inside it. Also limited by the space below the bar.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => 'min(32rem, 70dvh)']]],
        'fullWidthFilterPanel' => ['control' => 'boolean', 'description' => 'The example\'s Full-width filter and results panel switch: make desktop filter forms and results match the full bar, including the dropdown.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => 'false']]],
    ],
])

{{-- Upstream's ValidationAndResponseMessagesExample. validateFilters rejects an empty Name before searching; onSearch clears the application's own message, then sets a warning when more than one person matches. The `validation` slot shows the application's message when there is one, otherwise validateFilters' result, as upstream prefers validationMessage. --}}
@php
    $mobileValue = ['Mobile' => true, 'Desktop' => false][$mobile] ?? null;
    $fieldSize = $size === 'large' ? 'large' : ($size === 'small' ? 'small' : 'default');
@endphp

<div style="width: 30rem; max-width: 100%; min-height: 24rem">
    <div style="min-height: 40rem" x-data="{
        cities: ['Tallinn', 'Tartu', 'Pärnu'],
        people: [
            { name: 'Anna Kask', active: true },
            { name: 'Karl Tamm', active: true },
            { name: 'Mari Saar', active: false },
        ],
        organisations: [
            { name: 'Example School', city: 'Tallinn' },
            { name: 'Example Library', city: 'Tartu' },
        ],
        wait(ms) { return new Promise((resolve) => setTimeout(resolve, ms)); },
        matches(value, query) { return value.toLowerCase().includes((query || '').trim().toLowerCase()); },
        findCities(query) { return this.cities.filter((city) => this.matches(city, query)); },
        matchingPeople(filters) { return this.people.filter((person) => this.matches(person.name, filters.name) && (! filters.activeOnly || person.active)); },
        async findAllOrganisations(filters, signal) {
            await this.wait(1000);
            if (signal.aborted) return [];
            return this.organisations.filter((organisation) => this.matches(organisation.name, filters.name) && this.matches(organisation.city, filters.city));
        },
        message: null,
        async checkPeopleName(filters) {
            await this.wait(1000);
            return (filters.name || '').trim() ? null : 'Enter a name to search for people.';
        },
        async findPeople(filters, signal) {
            this.message = null;
            await this.wait(1000);
            if (signal.aborted) return [];
            const matches = this.matchingPeople(filters);
            if (matches.length > 1) {
                this.message = matches.length + ' people match. Enter more of the name.';
                return [];
            }
            return matches;
        },
    }">
        <tedi:category-search
            :size="$size"
            :mobile="$mobileValue"
            :disabled="(bool) $disabled"
            :show-count-in-results-panel="(bool) $showCountInResultsPanel"
            :search-bar-width="$searchBarWidth ?: '100%'"
            :max-panel-height="$maxPanelHeight ?: 'min(32rem, 70dvh)'"
            :full-width-filter-panel="(bool) $fullWidthFilterPanel"
            :categories="[
                ['id' => 'people', 'label' => 'People registered as residents', 'mode' => 'category'],
                ['id' => 'cities', 'label' => 'Cities', 'mode' => 'search', 'placeholder' => 'Search cities'],
            ]"
        >
            <tedi:category-search-category
                category="people"
                x-on:tedi:validate-filters="$event.detail.respond(checkPeopleName($event.detail.value))"
                x-on:tedi:search="$event.detail.respond(findPeople($event.detail.value, $event.detail.signal))"
            >
                <x-slot:validation>
                    <template x-if="message">
                        <tedi:alert type="warning" show-close :close-attributes="['x-on:click' => 'message = null']"><span x-text="message"></span></tedi:alert>
                    </template>
                    <template x-if="! message && validation">
                        <tedi:alert type="danger"><span x-text="validation"></span></tedi:alert>
                    </template>
                </x-slot:validation>
                <x-slot:filters>
                    <tedi:form-field :size="$fieldSize">
                        <x-slot:label><tedi:form.label for="validation-and-response-messages-people-name">Name</tedi:form.label></x-slot:label>
                        <tedi:text-field id="validation-and-response-messages-people-name" name="name" :disabled="(bool) $disabled" />
                    </tedi:form-field>
                    <tedi:form.label color="primary" class="flex align-items-center gap-2">
                        <tedi:checkbox id="validation-and-response-messages-people-active" name="activeOnly" value="active" :size="$size === 'large' ? 'large' : 'default'" :disabled="(bool) $disabled" />
                        Active only
                    </tedi:form.label>
                </x-slot:filters>
                <x-slot:results>
                    <div>
                        <template x-for="person in result" :key="person.name">
                            <div x-text="person.name + ' — ' + (person.active ? 'Active' : 'Inactive')"></div>
                        </template>
                    </div>
                </x-slot:results>
            </tedi:category-search-category>

            <tedi:category-search-category category="cities" x-on:tedi:search="$event.detail.respond(findCities($event.detail.value))">
                <x-slot:results>
                    <div>
                        <template x-for="city in result" :key="city">
                            <div><tedi:link :underline="false" x-on:click="selectResult(city)"><span x-text="city"></span></tedi:link></div>
                        </template>
                    </div>
                </x-slot:results>
            </tedi:category-search-category>
        </tedi:category-search>
    </div>
</div>
