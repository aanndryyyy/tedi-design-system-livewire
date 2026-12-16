{{--
    Variant matrix for tedi:category-search and tedi:category-search-category,
    ported from @tedi-design-system/react community/components/form/category-search
    (CONVENTIONS.md §13).

    Harvested by IntegrityTest::test_rendered_matrix_classes_exist_in_stylesheet.
    Covers every size × disabled, both validation positions, both mobile
    openers and the hidden bar, with a text and a filter category each.
--}}
@foreach (['small', 'default', 'large'] as $size)
    @foreach ([false, true] as $disabled)
        <tedi:category-search
            :size="$size"
            :disabled="$disabled"
            :categories="[
                ['id' => 'cities', 'label' => 'Cities', 'mode' => 'search', 'placeholder' => 'Search cities'],
                ['id' => 'people', 'label' => 'People', 'mode' => 'category'],
            ]"
        >
            <tedi:category-search-category category="cities"><x-slot:results><p>Rows</p></x-slot:results></tedi:category-search-category>
            <tedi:category-search-category category="people"><x-slot:filters><input name="name"></x-slot:filters> <x-slot:results><p>Rows</p></x-slot:results></tedi:category-search-category>
        </tedi:category-search>
    @endforeach
@endforeach

@foreach (['before', 'after'] as $position)
    @foreach (['search', 'header-button'] as $opener)
        <tedi:category-search
            :validation-position="$position"
            :mobile-opener="$opener"
            :hide-search-bar="$position === 'after'"
            full-width-filter-panel
            :categories="[['id' => 'people', 'label' => 'People', 'mode' => 'category', 'searchOnOpen' => true]]"
        >
            <tedi:category-search-category category="people"><x-slot:validation><p>Message</p></x-slot:validation> <x-slot:filters><input name="name"></x-slot:filters></tedi:category-search-category>
        </tedi:category-search>
    @endforeach
@endforeach
