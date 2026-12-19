<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

class NavigationComponentsTest extends TestCase
{
    // -- link -----------------------------------------------------------

    public function test_link_renders_as_button_by_default(): void
    {
        $html = Blade::render('<tedi:link>Go</tedi:link>');

        $this->assertStringContainsString('<button', $html);
        $this->assertStringContainsString('type="button"', $html);
        $this->assertHasClass('tedi-link', $html, 'tedi-link');
    }

    public function test_link_renders_as_anchor_when_href_given(): void
    {
        $html = Blade::render('<tedi:link href="/foo">Go</tedi:link>');

        $this->assertStringContainsString('<a', $html);
        $this->assertStringContainsString('href="/foo"', $html);
    }

    public function test_link_variant_classes(): void
    {
        foreach (['default', 'inverted'] as $variant) {
            $html = Blade::render('<tedi:link variant="'.$variant.'">Go</tedi:link>');

            if ($variant === 'inverted') {
                $this->assertHasClass('tedi-link--inverted', $html, 'tedi-link');
            } else {
                $this->assertMissingClass('tedi-link--inverted', $html, 'tedi-link');
            }
        }
    }

    public function test_link_size_classes(): void
    {
        $html = Blade::render('<tedi:link size="small">Go</tedi:link>');
        $this->assertHasClass('tedi-link--small', $html, 'tedi-link');

        $html = Blade::render('<tedi:link size="default">Go</tedi:link>');
        $this->assertMissingClass('tedi-link--small', $html, 'tedi-link');
    }

    public function test_link_underline_class(): void
    {
        $html = Blade::render('<tedi:link :underline="false">Go</tedi:link>');
        $this->assertHasClass('tedi-link--no-underline', $html, 'tedi-link');

        $html = Blade::render('<tedi:link :underline="true">Go</tedi:link>');
        $this->assertMissingClass('tedi-link--no-underline', $html, 'tedi-link');
    }

    public function test_link_wraps_text_in_a_span(): void
    {
        $html = Blade::render('<tedi:link href="/foo">Go</tedi:link>');

        $this->assertStringContainsString('<span>Go</span>', $html);
    }

    public function test_link_target_blank_adds_sr_only_new_tab_text(): void
    {
        $html = Blade::render('<tedi:link href="/foo" target="_blank">Go</tedi:link>');

        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString(__('tedi::tedi.anchor.new-tab'), $html);
    }

    public function test_link_icon_start_and_end(): void
    {
        $html = Blade::render('<tedi:link href="/foo" icon-start="arrow_back" icon-end="arrow_forward">Go</tedi:link>');

        $this->assertStringContainsString('arrow_back', $html);
        $this->assertStringContainsString('arrow_forward', $html);
    }

    // -- tabs -------------------------------------------------------------

    public function test_tabs_root_has_base_class(): void
    {
        $html = Blade::render('<tedi:tabs default-value="a"></tedi:tabs>');

        $this->assertHasClass('tedi-tabs', $html, 'tedi-tabs');
    }

    public function test_tabs_trigger_selected_state_matches_default_value(): void
    {
        $html = Blade::render(<<<'BLADE'
            <tedi:tabs default-value="a">
                <tedi:tabs.list>
                    <tedi:tabs.trigger id="a">Tab A</tedi:tabs.trigger>
                    <tedi:tabs.trigger id="b">Tab B</tedi:tabs.trigger>
                </tedi:tabs.list>
            </tedi:tabs>
            BLADE);

        $this->assertStringContainsString('id="a"', $html);
        $this->assertStringContainsString('aria-selected="true"', $html);
        $this->assertStringContainsString('aria-selected="false"', $html);
    }

    public function test_tabs_trigger_selected_class(): void
    {
        $html = Blade::render(<<<'BLADE'
            <tedi:tabs default-value="a">
                <tedi:tabs.trigger id="a">Tab A</tedi:tabs.trigger>
            </tedi:tabs>
            BLADE);
        $this->assertHasClass('tedi-tabs-trigger--selected', $html, 'tedi-tabs-trigger');

        $html = Blade::render(<<<'BLADE'
            <tedi:tabs default-value="a">
                <tedi:tabs.trigger id="b">Tab B</tedi:tabs.trigger>
            </tedi:tabs>
            BLADE);
        $this->assertMissingClass('tedi-tabs-trigger--selected', $html, 'tedi-tabs-trigger');
    }

    public function test_tabs_list_base_classes(): void
    {
        $html = Blade::render('<tedi:tabs.list></tedi:tabs.list>');

        $this->assertHasClass('tedi-tabs-list', $html, 'tedi-tabs-list');
        $this->assertHasClass('tedi-tabs-list__items', $html, 'tedi-tabs-list__items');
        $this->assertStringContainsString('role="tablist"', $html);
    }

    public function test_tabs_list_print_visibility(): void
    {
        $html = Blade::render('<tedi:tabs.list></tedi:tabs.list>');
        $this->assertMissingClass('no-print', $html, 'tedi-tabs-list');

        $html = Blade::render('<tedi:tabs.list print-visibility="hide"></tedi:tabs.list>');
        $this->assertHasClass('no-print', $html, 'tedi-tabs-list');
    }

    public function test_tabs_list_overflow_mode_scroll_class(): void
    {
        $html = Blade::render('<tedi:tabs.list overflow-mode="scroll"></tedi:tabs.list>');
        $this->assertHasClass('tedi-tabs-list__items--scroll', $html, 'tedi-tabs-list__items');

        $html = Blade::render('<tedi:tabs.list></tedi:tabs.list>');
        $this->assertMissingClass('tedi-tabs-list__items--scroll', $html, 'tedi-tabs-list__items');
    }

    public function test_tabs_list_renders_the_more_dropdown_in_dropdown_mode(): void
    {
        $html = Blade::render('
            <tedi:tabs default-value="a">
                <tedi:tabs.list aria-label="Tabs">
                    <tedi:tabs.trigger id="a">Tab A</tedi:tabs.trigger>
                    <tedi:tabs.trigger id="b">Tab B</tedi:tabs.trigger>
                </tedi:tabs.list>
            </tedi:tabs>
        ');

        $this->assertStringContainsString('x-data="tediTabsList({ overflowMode: \'dropdown\' })"', $html);
        // The tablist collapses through the vendored --overflow class, bound to the measurement.
        $this->assertStringContainsString("x-bind:class=\"{ 'tedi-tabs-list__items--overflow': tediShowMore() }\"", $html);
        $this->assertHasClass('tedi-tabs-list__more', $html, 'tedi-tabs-list__more');
        $this->assertHasClass('tedi-tabs-list__more-btn', $html, 'tedi-tabs-list__more-btn');
        // Absent until measured, as upstream's @if (showMore()).
        $this->assertMatchesRegularExpression('/class="tedi-tabs-list__more"\s+x-show="tediShowMore\(\)"\s+x-cloak/', $html);
        // Upstream: <tedi-dropdown position="bottom-end">, a menu, the `more` label and an expand_more icon.
        $this->assertStringContainsString("placement: 'bottom-end'", $html);
        $this->assertMatchesRegularExpression('/<ul[^>]*role="menu"/', $html);
        $this->assertStringContainsString(__('tedi::tedi.more'), $html);
        $this->assertStringContainsString('expand_more', $html);
        $this->assertMatchesRegularExpression('/<template x-for="item in tediMoreItems\(\)" x-bind:key="item.id \+ .\|. \+ item.label">\s*<li/', $html);
        $this->assertStringContainsString('x-bind:aria-label="item.label"', $html);
        $this->assertStringContainsString("x-bind:aria-disabled=\"item.disabled ? 'true' : null\"", $html);
        // The client-built items survive a Livewire morph.
        $this->assertMatchesRegularExpression('/<tedi-dropdown-content[^>]*wire:ignore/', $html);
        // Upstream's generated dropdown id pairs the trigger and the menu.
        $this->assertMatchesRegularExpression('/<ul[^>]*id="tedi-dropdown-[0-9a-f]{8}"[^>]*aria-labelledby="tedi-dropdown-[0-9a-f]{8}_trigger"/', $html);
    }

    public function test_tabs_list_dropdown_label_overrides_the_translation(): void
    {
        $html = Blade::render('<tedi:tabs default-value="a"><tedi:tabs.list dropdown-label="Muu"></tedi:tabs.list></tedi:tabs>');

        $this->assertMatchesRegularExpression('/class="tedi-tabs-list__more-btn">\s*Muu\s*</', $html);
    }

    public function test_tabs_list_scroll_mode_has_no_more_dropdown(): void
    {
        $html = Blade::render('<tedi:tabs default-value="a"><tedi:tabs.list overflow-mode="scroll"></tedi:tabs.list></tedi:tabs>');

        $this->assertStringContainsString('x-data="tediTabsList({ overflowMode: \'scroll\' })"', $html);
        $this->assertStringNotContainsString('tedi-tabs-list__more', $html);
        $this->assertStringContainsString("'tedi-tabs-list--fade-start': tediOverflowMode === 'scroll' && tediCanScrollStart", $html);
        $this->assertStringContainsString("'tedi-tabs-list--fade-end': tediOverflowMode === 'scroll' && tediCanScrollEnd", $html);
    }

    public function test_tabs_content_base_class(): void
    {
        $html = Blade::render('<tedi:tabs.content id="a">Panel</tedi:tabs.content>');

        $this->assertHasClass('tedi-tabs-content', $html, 'tedi-tabs-content');
        $this->assertStringContainsString('role="tabpanel"', $html);
    }

    public function test_tabs_trigger_disabled_state(): void
    {
        $html = Blade::render('<tedi:tabs.trigger id="a" :disabled="true">Tab A</tedi:tabs.trigger>');

        $this->assertHasClass('tedi-tabs-trigger--disabled', $html, 'tedi-tabs-trigger');
        $this->assertStringContainsString('disabled', $html);
        $this->assertStringContainsString('tabindex="-1"', $html);
    }

    public function test_tabs_trigger_renders_as_anchor_when_href_given(): void
    {
        $html = Blade::render('<tedi:tabs.trigger id="a" href="/foo">Tab A</tedi:tabs.trigger>');

        $this->assertStringContainsString('<a', $html);
        $this->assertStringContainsString('href="/foo"', $html);
    }

    public function test_tabs_content_hidden_when_not_active(): void
    {
        $html = Blade::render(<<<'BLADE'
            <tedi:tabs default-value="a">
                <tedi:tabs.content id="a">Panel A</tedi:tabs.content>
                <tedi:tabs.content id="b">Panel B</tedi:tabs.content>
            </tedi:tabs>
            BLADE);

        $this->assertStringContainsString('Panel A', $html);
        $this->assertStringContainsString('Panel B', $html);

        // Panel B (inactive) carries the `hidden` attribute; panel A doesn't.
        $panelB = substr($html, strpos($html, 'id="b-panel"') - 200, 250);
        $this->assertStringContainsString('hidden', $panelB);
    }

    public function test_tabs_content_always_active_without_id(): void
    {
        $html = Blade::render('<tedi:tabs.content>Always visible</tedi:tabs.content>');

        $this->assertDoesNotMatchRegularExpression('/(?<!x-bind:)\bhidden\b(?!=)/', $html);
        $this->assertStringContainsString('Always visible', $html);
    }

    // -- pagination ---------------------------------------------------------

    public function test_pagination_renders_pager_and_page_links(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="5" :page="2" :page-url="fn (int $p) => \'?page=\'.$p" />');

        $this->assertHasClass('tedi-pagination', $html, 'tedi-pagination');
        $this->assertStringContainsString('href="?page=1"', $html);
        $this->assertStringContainsString('href="?page=3"', $html);
        $this->assertHasClass('tedi-pagination__page--selected', $html, 'tedi-pagination__page--selected');
    }

    /** @return array<string, mixed> the tediPagination config on the root, plus the page picker's rows */
    private function paginationConfig(string $html): array
    {
        $this->assertMatchesRegularExpression('/x-data="tediPagination\(JSON\.parse\(&#039;(.*?)&#039;\)\)"/', $html);
        preg_match('/x-data="tediPagination\(JSON\.parse\(&#039;(.*?)&#039;\)\)"/', $html, $m);
        $config = json_decode(json_decode('"'.$m[1].'"'), true);

        $config['picker'] = preg_match('/data-tedi-pagination-picker="([^"]*)"/', $html, $p)
            ? json_decode(html_entity_decode($p[1]), true)
            : null;

        return $config;
    }

    private function tagOf(string $pattern, string $html): string
    {
        $this->assertMatchesRegularExpression($pattern, $html);
        preg_match($pattern, $html, $m);

        return $m[0];
    }

    /**
     * useCompactPicker(): the list and the `current / total` trigger both
     * render, x-shown off `compact`; the trigger stays x-cloaked without JS.
     */
    public function test_pagination_renders_the_compact_page_trigger(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="10" :page="3" :page-url="fn (int $p) => \'?page=\'.$p" />');

        $this->assertStringContainsString('x-show="! compact"', $this->tagOf('/<ul class="tedi-pagination__list"[^>]*>/', $html));

        $trigger = $this->tagOf('/<button\s+type="button"\s+class="tedi-pagination__mobile-trigger"[^>]*>/s', $html);
        foreach ([
            'aria-haspopup="dialog"',
            'aria-expanded="false"',
            'aria-label="3 / 10, Pages"',
            'x-show="compact"',
            'x-cloak',
        ] as $attribute) {
            $this->assertStringContainsString($attribute, $trigger);
        }
        // tediSheetTrigger: the sheet owns the trigger's aria-expanded.
        $this->assertStringNotContainsString('x-bind:aria-expanded', $trigger);
        $this->assertMatchesRegularExpression('/<span\s+data-tedi-contents data-tedi-sheet-trigger x-ref="trigger" x-on:click="activateFromTrigger\(true\)">\s*<button\s+type="button"\s+class="tedi-pagination__mobile-trigger"/', $html);
        $this->assertMatchesRegularExpression('/<span class="tedi-pagination__mobile-trigger-label" aria-hidden="true"><strong>3<\/strong><span>\/<\/span><span>10<\/span><\/span>/', $html);
    }

    /** The page picker: a sheet labelled like the nav (Angular 11, #977), its rows built in the browser. */
    public function test_pagination_page_picker_sheet(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="10" :page="3" :page-url="fn (int $p) => \'/list?page=\'.$p" />');

        $sheet = $this->tagOf('/<div\s+class="tedi-sheet"[^>]*>/s', $html);
        // Closes when its trigger goes away above md; tells the pager when it opens and closes.
        $this->assertStringContainsString('x-effect="if (! compact) open = false"', $sheet);
        $this->assertStringContainsString("x-init=\"\$watch('open', (value) => value ? pickerShown(\$el, 'page') : pickerHidden())\"", $html);

        $panel = $this->tagOf('/<div\s[^>]*role="dialog"[^>]*>/s', $html);
        // The title names the sheet; the aria-label is upstream's fallback.
        $this->assertMatchesRegularExpression('/aria-labelledby="tedi-sheet-title-[^"]+"/', $panel);
        $this->assertMatchesRegularExpression('/<h3[^>]*class="tedi-text--inherit tedi-text--h6 tedi-sheet-header__title"[^>]*>\s*Select page\s*<\/h3>/', $html);
        $this->assertHasClass('tedi-sheet-header__close', $html, on: 'tedi-closing-button');
        $this->assertSame(['tedi-sheet-body', 'tedi-sheet-body--no-padding', 'tedi-pagination__picker-body'], $this->classesOf($html, 'tedi-sheet-body'));
        $this->assertStringContainsString('<tedi-pagination-option-picker class="tedi-pagination-option-picker">', $html);
        $this->assertStringContainsString('--_tedi-pagination-option-picker-count: 10;', $html);
        $this->assertStringContainsString("'tedi-pagination-option-picker__item--selected': row === pickerPage", $html);
        $this->assertStringNotContainsString('tedi-modal', $html);
        $this->assertStringNotContainsString('option-picker-modal', $html);

        $sentinel = (string) PHP_INT_MAX;
        $this->assertSame([
            'sentinel' => $sentinel,
            'page' => 3,
            'pageCount' => 10,
            'hrefTemplate' => '/list?page='.$sentinel,
            'hrefs' => null,
            'pageLabel' => 'Page '.$sentinel,
            'currentPageLabel' => 'Page '.$sentinel,
        ], $this->paginationConfig($html)['picker']);

        // Without a title the sheet is named by the nav label.
        $untitled = Blade::render('<tedi:pagination :page-count="10" :show-modal-title="false" />');
        $this->assertStringContainsString('aria-label="Pages"', $this->tagOf('/<div\s[^>]*role="dialog"[^>]*>/s', $untitled));
    }

    /** A page-url that does not echo the page back verbatim is called for every page instead. */
    public function test_pagination_page_picker_falls_back_to_every_href(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="4" :page="1" :page-url="fn (int $p) => \'?offset=\'.(($p - 1) * 10)" />');
        $picker = $this->paginationConfig($html)['picker'];

        $this->assertNull($picker['hrefTemplate']);
        $this->assertSame(['?offset=0', '?offset=10', '?offset=20', '?offset=30'], $picker['hrefs']);

        // A label closure that does not echo the page verbatim: rows are named by their number.
        $html = Blade::render('<tedi:pagination :page-count="4" :labels="[\'pageAriaLabel\' => fn (int $p) => \'Page \'.number_format($p)]" />');
        $this->assertNull($this->paginationConfig($html)['picker']['pageLabel']);

        // No page-url: inert rows, as the list's are.
        $picker = $this->paginationConfig(Blade::render('<tedi:pagination :page-count="4" />'))['picker'];
        $this->assertNull($picker['hrefTemplate']);
        $this->assertNull($picker['hrefs']);
    }

    public function test_pagination_page_size_compact_trigger_and_sheet(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="10" :page="1" :page-size="50" :page-size-options="[10, 25, 50, [\'value\' => 97, \'label\' => \'Kuva kõik\']]" />');

        $this->assertStringContainsString('x-show="! compact"', $this->tagOf('/<div class="tedi-pagination__page-size-select tedi-select"[^>]*>/', $html));
        $trigger = $this->tagOf('/<button\s+type="button"\s+class="tedi-pagination__page-size-trigger"[^>]*>/s', $html);
        $this->assertStringContainsString('aria-label="50, Show per page"', $trigger);
        $this->assertStringContainsString('x-cloak', $trigger);
        $this->assertSame('50', $this->paginationConfig($html)['pageSizeLabel']);

        // The second sheet: labelled by the page-size label, one row per option.
        preg_match_all('/<div\s+class="tedi-sheet"[^>]*>/s', $html, $sheets);
        $this->assertCount(2, $sheets[0]);
        $this->assertStringContainsString("pickerShown(\$el, 'pageSize')", $html);
        $this->assertMatchesRegularExpression('/>\s*Results per page\s*<\/h3>/', $html);
        $this->assertMatchesRegularExpression('/<span\s+data-tedi-contents data-tedi-sheet-trigger x-ref="trigger" x-on:click="activateFromTrigger\(true\)">\s*<button\s+type="button"\s+class="tedi-pagination__page-size-trigger"/', $html);

        preg_match_all('/<button\s+type="button"\s+class="tedi-pagination-option-picker__item[^"]*"[^>]*>/s', $html, $rows);
        $this->assertCount(4, $rows[0]);
        $this->assertSame(['tedi-pagination-option-picker__item', 'tedi-pagination-option-picker__item--selected'], $this->classesOf($rows[0][2]));
        $this->assertStringContainsString('aria-current="true"', $rows[0][2]);
        $this->assertStringContainsString('aria-label="Show per page, 50"', $rows[0][2]);
        $this->assertStringContainsString('aria-label="Show per page, Kuva kõik"', $rows[0][3]);
        $this->assertSame(['tedi-pagination-option-picker__item', 'tedi-pagination-option-picker__item--last'], $this->classesOf($rows[0][3]));
        // selectPageSize(), then the sheet closes (upstream's selectPageSize()).
        $this->assertStringContainsString("selectPageSize('97', 'Kuva kõik'); close()", $html);
        $this->assertStringContainsString('data-tedi-pagination-page-size', $html);
    }

    /** showModalTitle drops the titles; hidden slots render no sheet. */
    public function test_pagination_picker_sheets_follow_the_slots(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="10" :page-size="10" :page-size-options="[10, 25]" :show-modal-title="false" />');
        $this->assertStringNotContainsString('tedi-sheet-header__title', $html);

        $sheets = fn (string $html) => preg_match_all('/<div\s+class="tedi-sheet"/', $html);
        $this->assertSame(0, $sheets(Blade::render('<tedi:pagination :page-count="1" />')));
        $this->assertSame(0, $sheets(Blade::render('<tedi:pagination :page-count="10" :hide-pager="true" />')));
        $this->assertSame(1, $sheets(Blade::render('<tedi:pagination :page-count="10" :page-size="10" :page-size-options="[10, 25]" :hide-pager="true" />')));
    }

    public function test_pagination_background_classes(): void
    {
        foreach (['white', 'transparent'] as $background) {
            $html = Blade::render('<tedi:pagination :page-count="3" background-color="'.$background.'" />');
            $this->assertHasClass('tedi-pagination--bg-'.$background, $html, 'tedi-pagination');
        }
    }

    public function test_pagination_divider_position_classes(): void
    {
        foreach (['top', 'bottom'] as $position) {
            $html = Blade::render('<tedi:pagination :page-count="3" divider-position="'.$position.'" />');
            $this->assertHasClass('tedi-pagination--divider-'.$position, $html, 'tedi-pagination');
        }
    }

    public function test_pagination_align_classes(): void
    {
        // PaginationAlign = "between" | "left" | "right"; `between` has no rule
        // in the vendored SCSS and is dropped (§4).
        foreach (['left', 'right'] as $align) {
            $html = Blade::render('<tedi:pagination :page-count="3" align="'.$align.'" />');
            $this->assertHasClass('tedi-pagination--align-'.$align, $html, 'tedi-pagination');
        }

        $between = Blade::render('<tedi:pagination :page-count="3" />');
        $this->assertSame(
            [],
            array_values(array_filter($this->classesOf($between, 'tedi-pagination'), fn ($c) => str_starts_with($c, 'tedi-pagination--align-'))),
        );
    }

    public function test_pagination_arrow_labels_class_follows_show_arrow_labels(): void
    {
        $on = Blade::render('<tedi:pagination :page-count="3" :show-arrow-labels="true" />');
        $this->assertHasClass('tedi-pagination--arrow-labels', $on, 'tedi-pagination');

        $off = Blade::render('<tedi:pagination :page-count="3" />');
        $this->assertMissingClass('tedi-pagination--arrow-labels', $off, 'tedi-pagination');
    }

    public function test_pagination_divider_none_emits_no_dead_class(): void
    {
        // Angular emits `tedi-pagination--divider-none` unconditionally too,
        // but the vendored SCSS has no rule for it — omitting it here still
        // renders identically (neither --divider-top nor --divider-bottom
        // matches), just without a class that would style nothing.
        $html = Blade::render('<tedi:pagination :page-count="3" divider-position="none" />');

        $this->assertMissingClass('tedi-pagination--divider-none', $html, 'tedi-pagination');
        $this->assertMissingClass('tedi-pagination--divider-top', $html, 'tedi-pagination');
        $this->assertMissingClass('tedi-pagination--divider-bottom', $html, 'tedi-pagination');
    }

    public function test_pagination_status_text_interpolates_without_digit_collision(): void
    {
        // Regression: a naive sequential str_replace(['true', '0'], [$page, $total], ...)
        // re-scans its own output, so page=10/total=20 would corrupt to "120 of 20".
        $html = Blade::render('<tedi:pagination :page-count="20" :page="10" />');

        $this->assertStringContainsString('Page 10 of 20', $html);
    }

    public function test_pagination_no_pager_when_single_page(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="1" />');

        $this->assertHasClass('tedi-pagination--no-pager', $html, 'tedi-pagination');
    }

    public function test_pagination_hide_flags(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="5" :hide-pager="true" :hide-results="true" :hide-page-size="true" :hide-arrows="true" :total-items="100" :page-size-options="[10, 20]" />');

        $this->assertHasClass('tedi-pagination--no-pager', $html, 'tedi-pagination');
        $this->assertHasClass('tedi-pagination--no-results', $html, 'tedi-pagination');
        $this->assertHasClass('tedi-pagination--no-page-size', $html, 'tedi-pagination');
    }

    public function test_pagination_results_label_when_total_items_set(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="3" :total-items="42" />');

        $this->assertStringContainsString('42', $html);
        $this->assertMissingClass('tedi-pagination--no-results', $html, 'tedi-pagination');
    }

    public function test_pagination_results_slot_overrides_default(): void
    {
        $html = Blade::render(<<<'BLADE'
            <tedi:pagination :page-count="3">
                <x-slot:results>1000+ results</x-slot:results>
            </tedi:pagination>
            BLADE);

        $this->assertStringContainsString('1000+ results', $html);
    }

    public function test_pagination_accepts_show_modal_title_without_error(): void
    {
        // Inert: the mobile page-jump/page-size modal it would title isn't ported (§7).
        $html = Blade::render('<tedi:pagination :page-count="3" :show-modal-title="false" />');

        $this->assertHasClass('tedi-pagination', $html, 'tedi-pagination');
    }

    public function test_pagination_page_size_select_renders_options(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="3" :page-size="20" :page-size-options="[10, 20, 50]" />');

        $this->assertStringContainsString('<select', $html);
        $this->assertStringContainsString('value="10"', $html);
        $this->assertStringContainsString('value="20" selected', $html);
        $this->assertStringContainsString('value="50"', $html);
    }

    public function test_pagination_disable_arrows_at_boundary_keeps_disabled_button(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="5" :page="1" :disable-arrows-at-boundary="true" />');

        $this->assertHasClass('tedi-pagination__nav-button--previous', $html, 'tedi-pagination__nav-button--previous');
        $this->assertStringContainsString('disabled', $html);
    }

    public function test_pagination_arrow_variant(): void
    {
        $html = Blade::render('<tedi:pagination :page-count="5" arrow-variant="primary" />');

        $this->assertHasClass('tedi-button--primary', $html, 'tedi-button--primary');
    }

    // -- variant matrix smoke test ------------------------------------------

    public function test_navigation_matrix_renders(): void
    {
        $path = __DIR__.'/../fixtures/matrices/navigation.blade.php';
        $out = Blade::render(file_get_contents($path));

        $this->assertHasClass('tedi-link', $out, 'tedi-link');
        $this->assertHasClass('tedi-tabs', $out, 'tedi-tabs');
        $this->assertHasClass('tedi-pagination', $out, 'tedi-pagination');
    }
}
