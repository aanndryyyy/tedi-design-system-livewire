@storybook([
    'name' => 'Category search',
    'order' => 2,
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

{{-- Upstream's PeopleAndCitiesSearchExample. Its Full-width switch changes a
     prop of the mounted component, so it is this story's control. Minimize
     all is the application's counter, bound to the component with
     x-bind:data-minimize-counter. onSearch is each category's `tedi:search`
     listener, with upstream's 2-second promises. --}}
@php
    $mobileValue = ['Mobile' => true, 'Desktop' => false][$mobile] ?? null;
    $fieldSize = $size === 'large' ? 'large' : ($size === 'small' ? 'small' : 'default');
@endphp

<div style="width: 30rem; max-width: 100%; min-height: 24rem">
    <div style="min-height: 40rem" x-data="{
        minimizeCounter: 0,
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
        async findPeople(filters, signal) {
            await this.wait(2000);
            if (signal.aborted) return [];
            return this.people.filter((person) => this.matches(person.name, filters.name) && (! filters.activeOnly || person.active));
        },
        async findOrganisations(filters, signal) {
            await this.wait(2000);
            if (signal.aborted) return [];
            return this.organisations.filter((organisation) => this.matches(organisation.name, filters.name) && this.matches(organisation.city, filters.city));
        },
    }">
        <div style="margin-block-end: 1rem">
            <tedi:button size="small" x-on:click="minimizeCounter++">Minimize all</tedi:button>
        </div>

        <tedi:category-search
            default-category-id="people"
            :size="$size"
            :mobile="$mobileValue"
            :disabled="(bool) $disabled"
            :show-count-in-results-panel="(bool) $showCountInResultsPanel"
            :search-bar-width="$searchBarWidth ?: '100%'"
            :max-panel-height="$maxPanelHeight ?: 'min(32rem, 70dvh)'"
            :full-width-filter-panel="(bool) $fullWidthFilterPanel"
            x-bind:data-minimize-counter="minimizeCounter"
            :categories="[
                ['id' => 'cities', 'label' => 'Cities', 'mode' => 'search', 'placeholder' => 'Search cities'],
                ['id' => 'people', 'label' => 'People registered as residents', 'mode' => 'category'],
                ['id' => 'organisations', 'label' => 'Organisations', 'mode' => 'category'],
            ]"
        >
            <tedi:category-search-category category="cities" x-on:tedi:search="$event.detail.respond(findCities($event.detail.value))">
                <x-slot:results>
                    <div>
                        <template x-for="city in result" :key="city">
                            <div><tedi:link :underline="false" x-on:click="selectResult(city)"><span x-text="city"></span></tedi:link></div>
                        </template>
                    </div>
                </x-slot:results>
            </tedi:category-search-category>

            <tedi:category-search-category category="people" x-on:tedi:search="$event.detail.respond(findPeople($event.detail.value, $event.detail.signal))">
                <x-slot:filters>
                    <tedi:form-field :size="$fieldSize">
                        <x-slot:label><tedi:form.label for="category-filters-people-name">Name</tedi:form.label></x-slot:label>
                        <tedi:text-field id="category-filters-people-name" name="name" :disabled="(bool) $disabled" />
                    </tedi:form-field>
                    <tedi:form.label color="primary" class="flex align-items-center gap-2">
                        <tedi:checkbox id="category-filters-people-active" name="activeOnly" value="active" :size="$size === 'large' ? 'large' : 'default'" :disabled="(bool) $disabled" />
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

            <tedi:category-search-category category="organisations" x-on:tedi:search="$event.detail.respond(findOrganisations($event.detail.value, $event.detail.signal))">
                <x-slot:filters>
                    <tedi:form-field :size="$fieldSize">
                        <x-slot:label><tedi:form.label for="category-filters-organisations-name">Name</tedi:form.label></x-slot:label>
                        <tedi:text-field id="category-filters-organisations-name" name="name" :disabled="(bool) $disabled" />
                    </tedi:form-field>
                    <tedi:form-field :size="$fieldSize">
                        <x-slot:label><tedi:form.label for="category-filters-organisations-city">City</tedi:form.label></x-slot:label>
                        <tedi:text-field id="category-filters-organisations-city" name="city" :disabled="(bool) $disabled" />
                    </tedi:form-field>
                </x-slot:filters>
                <x-slot:results>
                    <div>
                        <template x-for="organisation in result" :key="organisation.name">
                            <div x-text="organisation.name + ' — ' + organisation.city"></div>
                        </template>
                    </div>
                </x-slot:results>
            </tedi:category-search-category>
        </tedi:category-search>
    </div>
</div>
