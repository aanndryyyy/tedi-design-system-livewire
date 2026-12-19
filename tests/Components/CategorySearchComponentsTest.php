<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Markup, props and ARIA of the React community category search
 * (react/src/community/components/form/category-search, CONVENTIONS.md §13):
 * tedi:category-search and tedi:category-search-category. The behaviour is
 * tediCategorySearch; these pin the server markup it drives.
 */
class CategorySearchComponentsTest extends TestCase
{
    private const CATEGORIES = "[
        ['id' => 'cities', 'label' => 'Cities', 'mode' => 'search', 'placeholder' => 'Search cities'],
        ['id' => 'people', 'label' => 'People', 'mode' => 'category'],
    ]";

    private function render(string $attributes = '', ?string $slot = null): string
    {
        $slot ??= '<tedi:category-search-category category="cities"><x-slot:results><p>City rows</p></x-slot:results></tedi:category-search-category>'
            .' <tedi:category-search-category category="people">'
            .'<x-slot:validation><p>Message</p></x-slot:validation> '
            .'<x-slot:filters><input name="name"></x-slot:filters> '
            .'<x-slot:results><p>People rows</p></x-slot:results>'
            .'</tedi:category-search-category>';

        return Blade::render('<tedi:category-search id="cs" :categories="'.self::CATEGORIES.'" '.$attributes.'>'.$slot.'</tedi:category-search>');
    }

    /** The opening tag of the first element whose attributes match. */
    private function tag(string $html, string $pattern): string
    {
        $this->assertSame(1, preg_match('/<[a-z0-9-]+\b(?=[^>]*'.$pattern.')[^>]*>/s', $html, $match), 'No element matches '.$pattern);

        return $match[0];
    }

    public function test_root_classes_style_and_behaviour(): void
    {
        foreach (['small', 'default', 'large'] as $size) {
            $html = $this->render('size="'.$size.'" class="mine"');
            $root = $this->tag($html, 'id="cs"');

            // No rule styles --default, so it is not emitted (CONVENTIONS.md §4).
            $expected = $size === 'default' ? 'tedi-category-search mine' : 'tedi-category-search tedi-category-search--'.$size.' mine';
            $this->assertStringContainsString('class="'.$expected.'"', $root);
            $this->assertStringContainsString('x-data="tediCategorySearch(', $root);
            $this->assertStringContainsString('x-on:keydown="onKeydown($event)"', $root);
        }

        $root = $this->tag($this->render(), 'id="cs"');
        $this->assertStringContainsString('style="width: 100%; --category-search-text-results-panel-width: 100%; --category-search-panel-max-height: min(32rem, 70dvh);"', $root);
    }

    public function test_widths_take_pixel_numbers_and_lengths(): void
    {
        $root = $this->tag($this->render('search-bar-width="30rem" :text-results-panel-width="480" :max-panel-height="320"'), 'id="cs"');

        $this->assertStringContainsString('width: 30rem; --category-search-text-results-panel-width: 480px; --category-search-panel-max-height: 320px;', $root);
    }

    public function test_max_panel_height_rejects_css_keywords(): void
    {
        // React 22 (#1237): the value is combined with min()/max(), where a keyword invalidates it.
        foreach (['calc(100vh - 4rem)', 'clamp(10rem, 50vh, 40rem)', 'var(--h)', '60%', '.5em'] as $value) {
            $this->assertStringContainsString('--category-search-panel-max-height: '.$value.';', $this->render('max-panel-height="'.$value.'"'));
        }

        $this->expectException(\Throwable::class);
        $this->render('max-panel-height="none"');
    }

    public function test_category_ids_must_be_unique(): void
    {
        $this->expectException(\Throwable::class);
        Blade::render('<tedi:category-search :categories="[[\'id\' => \'a\', \'label\' => \'A\'], [\'id\' => \'a\', \'label\' => \'B\']]" />');
    }

    public function test_input_group_carries_the_react_suffix_class(): void
    {
        $html = $this->render();

        $this->assertSame(['tedi-input-group', 'tedi-input-group--addons', 'tedi-input-group--has-suffix'], $this->classesOf($html, 'tedi-input-group'));
        $this->assertSame(['tedi-input-group__suffix', 'tedi-category-search__suffix'], $this->classesOf($html, 'tedi-input-group__suffix'));
        $this->assertSame(['tedi-category-search__main'], $this->classesOf($html, 'tedi-category-search__main'));
        $this->assertSame(['tedi-category-search__actions'], $this->classesOf($html, 'tedi-category-search__actions'));
    }

    public function test_category_selector_names_the_selected_category_and_reserves_every_label(): void
    {
        $html = $this->render('default-category-id="people"');
        $trigger = $this->tag($html, 'x-ref="trigger"');

        $this->assertStringContainsString('aria-label="Search category: People"', $trigger);
        $this->assertStringContainsString('initTrigger($el', $trigger);
        $this->assertMatchesRegularExpression('#<span\s+class="tedi-category-search__category-label--hidden"\s+aria-hidden="true"[^>]*>Cities</span>#', $html);
        $this->assertMatchesRegularExpression('#<span\s+aria-hidden="false"[^>]*>People</span>#', $html);
    }

    public function test_menu_items_are_checked_radios(): void
    {
        $html = $this->render('default-category-id="people"');

        $this->assertStringContainsString('id="cs-menu" role="menu" aria-labelledby="cs-menu_trigger"', $html);
        // The desktop menu and the mobile modal's menu.
        $this->assertSame(4, preg_match_all('#<li\s+tedi-dropdown-item[^>]*role="menuitemradio"#', $html));
        $this->assertStringContainsString('id="cs-menu-mobile" role="menu" aria-labelledby="cs-menu-mobile_trigger"', $html);
        $this->assertMatchesRegularExpression('#class="tedi-category-search__menu-item tedi-dropdown-item--selected"[^>]*aria-checked="true"#s', $html);
        $this->assertMatchesRegularExpression('#class="tedi-category-search__menu-item"[^>]*aria-checked="false"#s', $html);
        $this->assertSame(['tedi-dropdown__panel', 'tedi-category-search__menu'], $this->classesOf($html, 'tedi-category-search__menu'));
    }

    public function test_text_category_renders_the_search_field(): void
    {
        $html = $this->render();
        $input = $this->tag($html, 'id="cs-input"');

        $this->assertStringContainsString('role="searchbox"', $input);
        $this->assertStringContainsString('placeholder="Search cities"', $input);
        $this->assertStringContainsString('name="cs-query"', $input);
        $this->assertStringContainsString('x-on:input="changeQuery($event.target.value)"', $input);
        $this->assertMatchesRegularExpression('#<label[^>]*for="cs-input"[^>]*>\s*Search\s*</label>#', $html);
        $this->assertStringContainsString('aria-label="Search"', $this->tag($html, 'tedi-search__button'));
    }

    public function test_search_button_can_be_hidden_and_resized(): void
    {
        $without = Blade::render('<tedi:category-search :categories="[[\'id\' => \'a\', \'label\' => \'A\', \'showSearchButton\' => false]]" />');
        $this->assertSame([], $this->classesOf($without, 'tedi-search__button'));

        $small = $this->render(':search-button-icon-size="12"');
        $this->assertMatchesRegularExpression('#tedi-search__button.*?style="--_tedi-icon-size: var\(--icon-01\)".*?>search</tedi-icon>#s', $small);
        $this->assertDoesNotMatchRegularExpression('#tedi-search__button.*?--icon-01.*?>search</tedi-icon>#s', $this->render());
    }

    public function test_panel_and_live_region(): void
    {
        $html = $this->render();
        $panel = $this->tag($html, 'id="cs-panel"');

        $this->assertStringContainsString('class="tedi-category-search__panel"', $panel);
        $this->assertStringContainsString('tabindex="-1"', $panel);
        $this->assertStringContainsString('aria-label="Cities: Filter"', $panel);
        $this->assertStringContainsString('x-show="panelVisible"', $panel);

        $status = $this->tag($html, 'data-category-search-part="status"');
        $this->assertStringContainsString('role="status"', $status);
        $this->assertStringContainsString('aria-live="polite"', $status);
        $this->assertStringContainsString('aria-atomic="true"', $status);
    }

    public function test_filter_category_renders_form_legend_and_footer(): void
    {
        $html = $this->render();

        $this->assertMatchesRegularExpression('#<legend class="tedi-category-search__sr-only">People</legend>#', $html);
        $this->assertSame(1, preg_match_all('#<fieldset\s+class="tedi-category-search__fields"#', $html));
        $this->assertStringContainsString('<input name="name">', $html);
        $this->assertMatchesRegularExpression('#<button[^>]*type="submit"[^>]*>#', $html);
        // Validation content goes before the fields by default.
        $this->assertLessThan(strpos($html, '<input name="name">'), strpos($html, '<p>Message</p>'));

        $after = $this->render('validation-position="after"');
        $this->assertGreaterThan(strpos($after, '<input name="name">'), strpos($after, '<p>Message</p>'));
    }

    /** React 22 (#1110, #1265): no aria-busy; aria-disabled and a loading description while validating. */
    public function test_search_button_loading_state_is_described_not_busy(): void
    {
        $html = $this->render();

        $this->assertMatchesRegularExpression('#<button[^>]*type="submit"[^>]*x-bind:aria-disabled="validatingFilters \? \'true\' : null"#s', $html);
        $this->assertStringNotContainsString('aria-busy', $html);
        $this->assertStringContainsString('x-id="[\'category-search-loading\']"', $html);
        $this->assertStringContainsString('x-bind:aria-describedby="validatingFilters ? $id(\'category-search-loading\') : null"', $html);
        $this->assertStringContainsString('<template x-if="validatingFilters"><span x-bind:id="$id(\'category-search-loading\')" aria-hidden="true" class="sr-only">Loading</span></template>', $html);
    }

    public function test_text_category_has_no_form(): void
    {
        $html = Blade::render('<tedi:category-search :categories="[[\'id\' => \'a\', \'label\' => \'A\']]"><tedi:category-search-category category="a"><x-slot:results>R</x-slot:results></tedi:category-search-category></tedi:category-search>');

        $this->assertStringNotContainsString('<form', $html);
        $this->assertSame([], $this->classesOf($html, 'tedi-category-search__actions'));
        $this->assertStringContainsString('data-category-search-category="a"', $html);
        $this->assertStringContainsString('x-data="tediCategorySearchCategory(\'a\')"', $html);
    }

    public function test_footer_large_modifier(): void
    {
        $this->assertHasClass('tedi-category-search__footer--large', $this->render('size="large"'), 'tedi-category-search__footer');
        $this->assertMissingClass('tedi-category-search__footer--large', $this->render(), 'tedi-category-search__footer');
    }

    public function test_labels_can_be_overridden(): void
    {
        $html = $this->render(':labels="[\'filter\' => \'Filtreeri\', \'category\' => \'Kategooria\', \'close\' => \'Sulge\']"');

        $this->assertStringContainsString('aria-label="Kategooria: Cities"', $html);
        $this->assertStringContainsString('Filtreeri', $html);
        $this->assertStringContainsString('Sulge', $html);
        $this->assertStringContainsString('\\u0022resultCount\\u0022:\\u0022:count results\\u0022', $html);
    }

    public function test_controlled_state_attributes(): void
    {
        $root = $this->tag($this->render('category-id="people" :open="true" :minimize-counter="2"'), 'id="cs"');

        $this->assertStringContainsString('data-open="true"', $root);
        $this->assertStringContainsString('data-category-id="people"', $root);
        $this->assertStringContainsString('data-minimize-counter="2"', $root);

        $uncontrolled = $this->tag($this->render(), 'id="cs"');
        $this->assertStringNotContainsString('data-open', $uncontrolled);
        $this->assertStringNotContainsString('data-category-id', $uncontrolled);
    }

    public function test_disabled(): void
    {
        $html = $this->render('disabled');

        $this->assertHasClass('tedi-input-group--disabled', $html, 'tedi-input-group');
        $this->assertMatchesRegularExpression('#<fieldset\s+class="tedi-category-search__fields"[^>]*\sdisabled#', $html);
        $this->assertMatchesRegularExpression('/\sdisabled[\s>]/', $this->tag($html, 'x-ref="trigger"'));
        $this->assertDoesNotMatchRegularExpression('/\sdisabled[\s>]/', $this->tag($this->render(), 'x-ref="trigger"'));
    }

    public function test_mobile_openers(): void
    {
        $search = $this->render();
        $opener = $this->tag($search, 'id="cs-opener"');
        $this->assertStringContainsString('readonly', $opener);
        $this->assertStringContainsString('aria-haspopup="dialog"', $opener);

        $header = $this->render('mobile-opener="header-button"');
        $this->assertStringNotContainsString('id="cs-opener"', $header);
        $button = $this->tag($header, 'tedi-header-mobile-button');
        $this->assertStringContainsString('aria-haspopup="dialog"', $button);
        $this->assertStringContainsString('x-on:click="openMobile()"', $button);

        // A filter category leaves showSearchButton unset, which shows the opener's button.
        $filtersOnly = Blade::render('<tedi:category-search :categories="[[\'id\' => \'p\', \'label\' => \'P\', \'mode\' => \'category\']]" />');
        $this->assertNotSame([], $this->classesOf($filtersOnly, 'tedi-search__button'));

        $hidden = $this->render('hide-search-bar');
        $this->assertStringNotContainsString('id="cs-opener"', $hidden);
        $this->assertStringContainsString('data-category-search-part="anchor-reference"', $hidden);
    }

    public function test_mobile_modal(): void
    {
        $html = $this->render();

        $this->assertHasClass('tedi-modal--left', $html, 'tedi-modal');
        $this->assertStringContainsString('x-effect="open = isMobile && isOpen"', $html);
        $this->assertStringContainsString('x-on:tedi-modal-close.self="onModalClose($event)"', $html);
        $this->assertMatchesRegularExpression('#<h3>\s*Search\s*</h3>#', $html);
        $this->assertSame(['tedi-category-search', 'tedi-category-search__mobile-body'], $this->classesOf($html, 'tedi-category-search__mobile-body'));
        $this->assertSame(['tedi-category-search__mobile-controls'], $this->classesOf($html, 'tedi-category-search__mobile-controls'));
    }

    public function test_category_reads_the_root_through_aware(): void
    {
        $html = $this->render('size="small" validation-position="after" :show-count-in-results-panel="false"');

        $this->assertMissingClass('tedi-category-search__footer--large', $html, 'tedi-category-search__footer');
        $this->assertStringNotContainsString('resultCountLabel(count)', $html);
        $this->assertGreaterThan(strpos($html, '<input name="name">'), strpos($html, '<p>Message</p>'));
    }

    public function test_category_renders_standalone(): void
    {
        $html = Blade::render('<tedi:category-search-category category="x"><x-slot:results>R</x-slot:results></tedi:category-search-category>');

        $this->assertStringContainsString('data-category-search-category="x"', $html);
        $this->assertStringContainsString('R', $html);
    }
}
