<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Class-string parity for `tedi:table-card` and its parts (`-row`, `-group`,
 * `-summary`, `-actions`), ported from @tedi-design-system/angular
 * content/table-card (Angular 10.0.0).
 *
 * Expected class strings and styles come from table-card.component.html,
 * the parts' templates and host bindings, and table-card.utils.ts
 * (`getTableCardRowsClasses()` / `getTableCardRowsStyles()`).
 */
class TableCardComponentsTest extends TestCase
{
    private const ROWS = '<tedi:table-card-row label="Liik" value="Haigusleht" /><tedi:table-card-row label="Hüvitis" value="120.34 €" bold />';

    private function card(string $props = '', string $slots = '', string $rows = self::ROWS): string
    {
        return Blade::render('<tedi:table-card id="tc" '.$props.'>'.$rows.$slots.'</tedi:table-card>');
    }

    /** The `style` attribute of the first element carrying $class. */
    private function styleOf(string $html, string $class): string
    {
        preg_match('/<[a-z0-9-]+\s[^>]*class="[^"]*\b'.preg_quote($class, '/').'\b[^"]*"[^>]*>/s', $html, $tag);
        preg_match('/(?<![-:.\w])style="([^"]*)"/', $tag[0] ?? '', $style);

        return $style[1] ?? '';
    }

    /** The first opening tag carrying $class. */
    private function tagOf(string $html, string $class): string
    {
        preg_match('/<[a-z0-9-]+\s[^>]*class="[^"]*\b'.preg_quote($class, '/').'\b[^"]*"[^>]*>/s', $html, $tag);

        return $tag[0] ?? '';
    }

    private function rowsStyle(int $columns, string $columnGap, string $labelWidth, string $labelGap, string $rowGap): string
    {
        return "--_tedi-table-card-columns: {$columns}; --_tedi-table-card-column-gap: {$columnGap}; "
            ."--_tedi-table-card-label-width: {$labelWidth}; --_tedi-table-card-label-gap: {$labelGap}; "
            ."--_tedi-table-card-row-gap: {$rowGap}";
    }

    // =====================================================================
    // Host and card
    // =====================================================================

    public function test_host_wraps_an_angular_card(): void
    {
        $html = $this->card('class="extra"');

        $this->assertMatchesRegularExpression('/^<tedi-table-card id="tc" class="tedi-table-card extra">/', trim($html));
        $this->assertSame(['tedi-card', 'tedi-table-card__card'], $this->classesOf($html, 'tedi-table-card__card'));
        $this->assertStringNotContainsString('role="group"', $html);
        $this->assertStringNotContainsString('aria-label', $html);
    }

    public function test_aria_label_names_the_card_as_a_group(): void
    {
        $tag = $this->tagOf($this->card('aria-label="Hüvitis"'), 'tedi-table-card__card');

        $this->assertStringContainsString('role="group"', $tag);
        $this->assertStringContainsString('aria-label="Hüvitis"', $tag);
    }

    public function test_ids_are_generated_without_an_id_on_the_host(): void
    {
        $html = Blade::render('<tedi:table-card title="T" :collapsible="true" />');

        $this->assertMatchesRegularExpression('/^<tedi-table-card x-data="[^"]*" class="tedi-table-card">/', trim($html));
        $this->assertMatchesRegularExpression('/id="(tedi-table-card-[0-9a-f]{8})-title-group".*id="\1-body"/s', $html);
    }

    // =====================================================================
    // Rows layout (getTableCardRowsClasses / getTableCardRowsStyles)
    // =====================================================================

    public function test_horizontal_layout_defaults(): void
    {
        $html = $this->card();

        $this->assertSame(
            ['tedi-table-card-rows', 'tedi-table-card-rows--horizontal', 'tedi-table-card-rows--label-align-right', 'tedi-table-card-rows--value-align-right'],
            $this->classesOf($html, 'tedi-table-card-rows')
        );
        $this->assertSame(
            $this->rowsStyle(1, 'var(--layout-grid-gutters-16)', 'var(--text-group-label-width-sm)', 'var(--layout-grid-gutters-16)', '0'),
            $this->styleOf($html, 'tedi-table-card-rows')
        );
    }

    /** Vertical rows always align left, and `row-align` applies to horizontal rows only. */
    public function test_vertical_layout_ignores_alignment(): void
    {
        $html = $this->card('layout="vertical" label-align="right" value-align="right" row-align="center"');

        $this->assertSame(['tedi-table-card-rows'], $this->classesOf($html, 'tedi-table-card-rows'));
        $this->assertSame(
            $this->rowsStyle(1, 'var(--layout-grid-gutters-16)', 'auto', 'var(--layout-grid-gutters-08)', 'var(--layout-grid-gutters-16)'),
            $this->styleOf($html, 'tedi-table-card-rows')
        );
    }

    public function test_alignment_union(): void
    {
        foreach (['left', 'right'] as $label) {
            foreach (['left', 'right'] as $value) {
                $html = $this->card('label-align="'.$label.'" value-align="'.$value.'"');
                $classes = $this->classesOf($html, 'tedi-table-card-rows');

                $this->assertSame($label === 'right', in_array('tedi-table-card-rows--label-align-right', $classes, true));
                $this->assertSame($value === 'right', in_array('tedi-table-card-rows--value-align-right', $classes, true));
            }
        }
    }

    public function test_row_align_center(): void
    {
        $this->assertHasClass('tedi-table-card-rows--row-align-center', $this->card('row-align="center"'), 'tedi-table-card-rows');
        $this->assertMissingClass('tedi-table-card-rows--row-align-center', $this->card(), 'tedi-table-card-rows');
    }

    public function test_columns_and_their_gap(): void
    {
        $this->assertMissingClass('tedi-table-card-rows--columns', $this->card(), 'tedi-table-card-rows');

        $two = $this->card('layout="vertical" :columns="2"');
        $this->assertHasClass('tedi-table-card-rows--columns', $two, 'tedi-table-card-rows');
        $this->assertStringContainsString('--_tedi-table-card-columns: 2; --_tedi-table-card-column-gap: var(--layout-grid-gutters-16)', $this->styleOf($two, 'tedi-table-card-rows'));

        $three = $this->card('layout="vertical" :columns="3"');
        $this->assertStringContainsString('--_tedi-table-card-columns: 3; --_tedi-table-card-column-gap: var(--layout-grid-gutters-08)', $this->styleOf($three, 'tedi-table-card-rows'));
    }

    /** A numeric label width is pixels and a numeric row gap rems (resolveLabelWidth / resolveRowGap). */
    public function test_numeric_label_width_is_pixels_and_row_gap_is_rem(): void
    {
        $this->assertSame(
            $this->rowsStyle(1, 'var(--layout-grid-gutters-16)', '120px', 'var(--layout-grid-gutters-16)', '0.5rem'),
            $this->styleOf($this->card(':label-width="120" :row-gap="0.5"'), 'tedi-table-card-rows')
        );
        $this->assertSame(
            $this->rowsStyle(1, 'var(--layout-grid-gutters-16)', 'auto', 'var(--layout-grid-gutters-08)', '4px'),
            $this->styleOf($this->card('label-width="auto" row-gap="4px"'), 'tedi-table-card-rows')
        );
    }

    // =====================================================================
    // Row
    // =====================================================================

    public function test_row_markup(): void
    {
        $html = $this->card();

        $this->assertMatchesRegularExpression('/<div tedi-table-card-row class="tedi-table-card-row">\s*<dt class="tedi-table-card-row__label">\s*<span class="tedi-label tedi-label--secondary">\s*Liik\s*<\/span>\s*<\/dt>\s*<dd class="tedi-table-card-row__value">\s*Haigusleht\s*<\/dd>/', $html);
        $this->assertStringContainsString('<div tedi-table-card-row class="tedi-table-card-row tedi-table-card-row--bold">', $html);
    }

    public function test_row_label_for_and_id(): void
    {
        $html = $this->card('', '', '<tedi:table-card-row label="Kellaaeg" label-for="time" label-id="time-label"><input id="time"></tedi:table-card-row>');

        $this->assertMatchesRegularExpression('/<label class="tedi-label tedi-label--secondary" for="time" id="time-label">\s*Kellaaeg/', $html);
        $this->assertStringContainsString('<input id="time">', $html);
    }

    public function test_row_label_slot_value_and_slot(): void
    {
        $html = $this->card('', '', '<tedi:table-card-row value="<i>V</i>"><x-slot:label><b>Märgis</b></x-slot:label><em>lisa</em></tedi:table-card-row>');

        $this->assertMatchesRegularExpression('/<dt class="tedi-table-card-row__label">\s*<b>Märgis<\/b>\s*<\/dt>/', $html);
        $this->assertMatchesRegularExpression('/&lt;i&gt;V&lt;\/i&gt;\s*<em>lisa<\/em>/', $html);
    }

    public function test_row_without_label_renders_an_empty_term(): void
    {
        $html = $this->card('', '', '<tedi:table-card-row value="Tähtaeg" />');

        $this->assertMatchesRegularExpression('/<dt class="tedi-table-card-row__label">\s*<\/dt>/', $html);
    }

    public function test_row_label_size_comes_from_the_card(): void
    {
        $this->assertSame(['tedi-label', 'tedi-label--secondary', 'tedi-label--small'], $this->classesOf($this->card('label-size="small"'), 'tedi-label'));
        $this->assertSame(['tedi-label', 'tedi-label--secondary'], $this->classesOf($this->card(), 'tedi-label'));
    }

    /** gridColumn(): clamped to the columns in force, nothing in a single column. */
    public function test_col_span_is_clamped_to_the_columns(): void
    {
        $row = '<tedi:table-card-row label="A" value="1" :col-span="5" />';

        $this->assertMatchesRegularExpression('/<div tedi-table-card-row style="grid-column: span 2;" class="tedi-table-card-row">/', $this->card(':columns="2"', '', $row));
        $this->assertStringNotContainsString('grid-column', $this->card('', '', $row));
    }

    public function test_a_standalone_row_falls_back_to_the_card_defaults(): void
    {
        $html = Blade::render('<tedi:table-card-row label="A" value="1" :col-span="2" />');

        $this->assertSame(['tedi-label', 'tedi-label--secondary'], $this->classesOf($html, 'tedi-label'));
        $this->assertStringNotContainsString('grid-column', $html);
    }

    // =====================================================================
    // Body
    // =====================================================================

    public function test_body_and_rows_content(): void
    {
        $html = $this->card();

        $this->assertSame(['tedi-table-card__body'], $this->classesOf($html, 'tedi-table-card__body'));
        $this->assertMatchesRegularExpression('/class="tedi-table-card__body"\s+id="tc-body"\s*>/', $html);
        $this->assertSame(
            ['tedi-card-content', 'tedi-card-content--background--primary', 'tedi-table-card__rows-content'],
            $this->classesOf($html, 'tedi-table-card__rows-content')
        );
        $this->assertStringNotContainsString('hidden', $this->tagOf($html, 'tedi-table-card__rows-content'));
        $this->assertSame(
            '--card-content-padding-top: 1rem; --card-content-padding-right: 1rem; --card-content-padding-bottom: 1rem; --card-content-padding-left: 1rem',
            $this->styleOf($html, 'tedi-table-card__rows-content')
        );
    }

    public function test_a_body_of_groups_only_hides_the_rows_content(): void
    {
        $html = $this->card('', '<x-slot:groups><tedi:table-card-group>'.self::ROWS.'</tedi:table-card-group></x-slot:groups>', '');

        $this->assertSame(['tedi-table-card__body', 'tedi-table-card__body--no-rows'], $this->classesOf($html, 'tedi-table-card__body'));
        $this->assertStringContainsString('hidden', $this->tagOf($html, 'tedi-table-card__rows-content'));
    }

    public function test_card_padding_reaches_the_rows_content(): void
    {
        $html = $this->card(':padding="[\'vertical\' => 0.5, \'horizontal\' => 2]"');

        $this->assertSame(
            '--card-content-padding-top: 0.5rem; --card-content-padding-right: 2rem; --card-content-padding-bottom: 0.5rem; --card-content-padding-left: 2rem',
            $this->styleOf($html, 'tedi-table-card__rows-content')
        );
    }

    // =====================================================================
    // Header
    // =====================================================================

    public function test_no_header_without_header_content(): void
    {
        $this->assertStringNotContainsString('tedi-table-card__header', $this->card());
    }

    public function test_header_drops_its_bottom_padding_unless_collapsible(): void
    {
        $html = $this->card('title="ID kaart" subtitle="Dokument"', '<x-slot:end-slot>Kehtiv</x-slot:end-slot>');

        $this->assertSame(
            ['tedi-card-content', 'tedi-card-content--background--primary', 'tedi-table-card__header'],
            $this->classesOf($html, 'tedi-table-card__header')
        );
        $this->assertSame(
            '--card-content-padding-top: 1rem; --card-content-padding-right: 1rem; --card-content-padding-bottom: 0rem; --card-content-padding-left: 1rem',
            $this->styleOf($html, 'tedi-table-card__header')
        );
        $this->assertStringContainsString('--card-content-padding-bottom: 1rem', $this->styleOf($this->card('title="T" :collapsible="true"'), 'tedi-table-card__header'));
    }

    public function test_title_group_and_end_slot(): void
    {
        $html = $this->card('title="ID kaart" subtitle="Dokument"', '<x-slot:end-slot>Kehtiv</x-slot:end-slot>');

        $this->assertMatchesRegularExpression(
            '/<div class="tedi-table-card__header-main">\s*<h3 class="tedi-table-card__heading">\s*<span class="tedi-table-card__title-group" id="tc-title-group">\s*'
            .'<span class="tedi-text--primary tedi-table-card__title tedi-table-card__title--body" id="tc-title">ID kaart<\/span>\s*'
            .'<span class="tedi-text--secondary text-small">Dokument<\/span>\s*<\/span>\s*<\/h3>\s*'
            .'<span class="tedi-table-card__end-slot">Kehtiv<\/span>/',
            $html
        );
    }

    /** The end slot is always rendered; its `:empty` rule hides it. */
    public function test_end_slot_alone_makes_a_header_and_an_empty_one_is_empty(): void
    {
        $this->assertStringContainsString('<span class="tedi-table-card__end-slot">Kehtiv</span>', $this->card('', '<x-slot:end-slot>Kehtiv</x-slot:end-slot>'));
        $this->assertStringContainsString('<span class="tedi-table-card__end-slot"></span>', $this->card('title="T"'));
    }

    public function test_title_element_union(): void
    {
        foreach (['h2', 'h3', 'h4', 'h5', 'h6'] as $element) {
            $this->assertStringContainsString('<'.$element.' class="tedi-table-card__heading">', $this->card('title="T" title-element="'.$element.'"'));
        }
    }

    public function test_title_modifiers_replace_the_body_look(): void
    {
        $this->assertSame(
            ['tedi-text--primary', 'tedi-text--h4', 'tedi-table-card__title'],
            $this->classesOf($this->card('title="Pass" title-modifiers="h4"'), 'tedi-table-card__title')
        );
        $this->assertSame(
            ['tedi-text--primary', 'text-small', 'text-bold', 'tedi-table-card__title'],
            $this->classesOf($this->card('title="Pass" :title-modifiers="[\'small\', \'bold\']"'), 'tedi-table-card__title')
        );
    }

    /** titleColor(): secondary only for a collapsible card without a subtitle. */
    public function test_title_color(): void
    {
        $this->assertHasClass('tedi-text--secondary', $this->card('title="T" :collapsible="true"'), 'tedi-table-card__title');
        $this->assertHasClass('tedi-text--primary', $this->card('title="T" subtitle="S" :collapsible="true"'), 'tedi-table-card__title');
        $this->assertHasClass('tedi-text--primary', $this->card('title="T"'), 'tedi-table-card__title');
    }

    public function test_title_and_subtitle_slots(): void
    {
        $html = $this->card('', '<x-slot:title><b>Maksu</b></x-slot:title><x-slot:subtitle>Amet</x-slot:subtitle>');

        $this->assertStringContainsString('id="tc-title"><b>Maksu</b></span>', $html);
        $this->assertStringContainsString('<span class="tedi-text--secondary text-small">Amet</span>', $html);
    }

    public function test_title_is_escaped(): void
    {
        $this->assertStringContainsString('&lt;b&gt;T&lt;/b&gt;', $this->card('title="<b>T</b>"'));
    }

    // =====================================================================
    // Selection
    // =====================================================================

    /** titleLabelsSelection(): the title labels the checkbox when it is not the toggle. */
    public function test_selectable_title_labels_the_checkbox(): void
    {
        $html = $this->card('title="Meelis Mägi" title-modifiers="h6" :selectable="true"');

        $this->assertMatchesRegularExpression('/<input\s+type="checkbox"\s+tedi-checkbox\s+name="tc-select"\s+value="selected"\s+id="tc-select"\s+class="tedi-table-card__select"\s*\/>/', $html);
        $this->assertStringContainsString('<label class="tedi-text--primary tedi-text--h6 tedi-table-card__title" id="tc-title" for="tc-select">Meelis Mägi</label>', $html);
        $this->assertStringNotContainsString('aria-describedby', $html);
    }

    public function test_selectable_without_title_uses_the_selection_label(): void
    {
        $html = $this->card(':selectable="true"');

        $this->assertMatchesRegularExpression('/<input[^>]*tedi-checkbox[^>]*aria-label="'.preg_quote(__('tedi::tedi.table-card.select-row'), '/').'"/s', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*aria-label="Vali Meelis"/s', $this->card(':selectable="true" selection-label="Vali Meelis"'));
    }

    /** A collapsible card's title is the toggle's name, so the checkbox only refers to it. */
    public function test_selectable_collapsible_describes_the_checkbox_by_the_title(): void
    {
        $html = $this->card('title="Meelis" :selectable="true" :collapsible="true"');

        $this->assertMatchesRegularExpression('/<input[^>]*aria-label="[^"]+"[^>]*aria-describedby="tc-title"/s', $html);
        $this->assertStringContainsString('<span class="tedi-text--secondary tedi-table-card__title tedi-table-card__title--body" id="tc-title">Meelis</span>', $html);
    }

    public function test_selected_initial_state_and_its_alias(): void
    {
        $checked = '/<input[^>]*tedi-checkbox[^>]*checked/s';

        $this->assertDoesNotMatchRegularExpression($checked, $this->card(':selectable="true"'));
        $this->assertMatchesRegularExpression($checked, $this->card(':selectable="true" :selected="true"'));
        $this->assertMatchesRegularExpression($checked, $this->card(':selectable="true" :default-selected="true"'));
        $this->assertDoesNotMatchRegularExpression($checked, $this->card(':selectable="true" :selected="false" :default-selected="true"'));
    }

    // =====================================================================
    // Collapsible
    // =====================================================================

    public function test_collapsible_open(): void
    {
        $html = $this->card('title="Hambaarst" :collapsible="true"');

        $this->assertStringContainsString('x-data="{ tediTableCardOpen: true }"', $html);
        $this->assertSame(['tedi-table-card__body', 'tedi-table-card__body--separator'], $this->classesOf($html, 'tedi-table-card__body'));
        $this->assertStringContainsString('x-bind:hidden="! tediTableCardOpen"', $html);
        $this->assertDoesNotMatchRegularExpression('/id="tc-body"\s+hidden/', $html);
        $this->assertStringContainsString('[role=button], [role=combobox], [role=link]', $this->tagOf($html, 'tedi-table-card__collapse-row'));

        $button = $this->tagOf($html, 'tedi-collapse-button');
        $this->assertStringContainsString('aria-expanded="true"', $button);
        $this->assertStringContainsString('aria-controls="tc-body"', $button);
        $this->assertStringContainsString('aria-labelledby="tc-title-group"', $button);
        $this->assertStringContainsString('x-on:click="tediTableCardOpen = ! tediTableCardOpen"', $button);
        $this->assertSame(
            ['tedi-collapse-button', 'no-print', 'tedi-collapse-button--open', 'tedi-collapse-button--small', 'tedi-collapse-button--icon-only', 'tedi-collapse-button--neutral'],
            $this->classesOf($html, 'tedi-collapse-button')
        );
    }

    /** The collapse button sits in the collapse row, after the header main. */
    public function test_collapse_row_wraps_the_header_main_and_the_button(): void
    {
        $html = $this->card('title="H" :collapsible="true"');

        $this->assertMatchesRegularExpression('/class="tedi-table-card__collapse-row".*class="tedi-table-card__header-main".*<button\s+tedi-collapse-button.*<\/button>\s*<\/div>\s*<\/div>\s*<div\s+class="tedi-table-card__body/s', $html);
    }

    public function test_collapsible_closed(): void
    {
        $html = $this->card('title="Hambaarst" :collapsible="true" :open="false" arrow-type="secondary"');

        $this->assertStringContainsString('x-data="{ tediTableCardOpen: false }"', $html);
        $this->assertMatchesRegularExpression('/id="tc-body"\s+hidden\s/', $html);
        $this->assertSame(
            ['tedi-collapse-button', 'no-print', 'tedi-collapse-button--icon-only', 'tedi-collapse-button--secondary'],
            $this->classesOf($html, 'tedi-collapse-button')
        );
    }

    public function test_default_open_is_an_alias_and_open_wins(): void
    {
        $this->assertStringContainsString('tediTableCardOpen: false', $this->card('title="H" :collapsible="true" :default-open="false"'));
        $this->assertStringContainsString('tediTableCardOpen: true', $this->card('title="H" :collapsible="true" :open="true" :default-open="false"'));
    }

    public function test_open_is_ignored_unless_collapsible(): void
    {
        $html = $this->card(':open="false"');

        $this->assertStringNotContainsString('hidden', $this->tagOf($html, 'tedi-table-card__body'));
        $this->assertStringNotContainsString('x-data', $html);
    }

    public function test_collapsible_without_title_is_named_by_aria_label(): void
    {
        $button = $this->tagOf($this->card(':collapsible="true" aria-label="Kaart"'), 'tedi-collapse-button');

        $this->assertStringContainsString('aria-label="Kaart"', $button);
        $this->assertStringNotContainsString('aria-labelledby', $button);
    }

    public function test_subtitle_alone_names_the_toggle(): void
    {
        $button = $this->tagOf($this->card('subtitle="14.04" :collapsible="true"'), 'tedi-collapse-button');

        $this->assertStringContainsString('aria-labelledby="tc-title-group"', $button);
    }

    // =====================================================================
    // Group
    // =====================================================================

    private function group(string $cardProps = '', string $groupProps = '', string $groupSlots = ''): string
    {
        return $this->card($cardProps, '<x-slot:groups><tedi:table-card-group '.$groupProps.'>'.self::ROWS.$groupSlots.'</tedi:table-card-group></x-slot:groups>');
    }

    public function test_group_defaults(): void
    {
        $html = $this->group();

        $this->assertMatchesRegularExpression('/<\/dl>\s*<\/div>\s*<tedi-table-card-group class="tedi-table-card-group">/', $html);
        $this->assertSame(
            ['tedi-card-content', 'tedi-card-content--background--tertiary', 'tedi-table-card-group__rows-content'],
            $this->classesOf($html, 'tedi-table-card-group__rows-content')
        );
        $this->assertStringContainsString('--card-content-padding-top: 1rem', $this->styleOf($html, 'tedi-table-card-group__rows-content'));
        $this->assertMatchesRegularExpression('/tedi-table-card-group__rows-content"\s*>\s*<dl class="tedi-table-card-rows tedi-table-card-rows--horizontal tedi-table-card-rows--label-align-right tedi-table-card-rows--value-align-right"/', $html);
    }

    public function test_group_background_union(): void
    {
        $this->assertHasClass('tedi-card-content--background--primary', $this->group('', 'background="primary"'), 'tedi-table-card-group__rows-content');
    }

    /** breakpointInputs(): the card's layout unless the group sets its own. */
    public function test_group_inherits_the_card_layout(): void
    {
        $html = $this->group('layout="vertical" :columns="2" label-size="small" :padding="2"');

        $groupHtml = substr($html, strpos($html, '<tedi-table-card-group'));
        $this->assertSame(['tedi-table-card-rows', 'tedi-table-card-rows--columns'], $this->classesOf($groupHtml, 'tedi-table-card-rows'));
        $this->assertStringContainsString('--card-content-padding-top: 2rem', $this->styleOf($groupHtml, 'tedi-table-card-group__rows-content'));
        $this->assertHasClass('tedi-label--small', $groupHtml, 'tedi-label');
    }

    public function test_group_own_layout_wins(): void
    {
        $html = $this->group('layout="vertical" label-size="small"', 'layout="horizontal" label-align="left" value-align="left" label-width="auto" row-align="center" label-size="default" :columns="2"', '');
        $groupHtml = substr($html, strpos($html, '<tedi-table-card-group'));

        $this->assertSame(
            ['tedi-table-card-rows', 'tedi-table-card-rows--horizontal', 'tedi-table-card-rows--columns', 'tedi-table-card-rows--row-align-center'],
            $this->classesOf($groupHtml, 'tedi-table-card-rows')
        );
        $this->assertStringContainsString('--_tedi-table-card-label-width: auto', $this->styleOf($groupHtml, 'tedi-table-card-rows'));
        $this->assertMissingClass('tedi-label--small', $groupHtml, 'tedi-label');
    }

    /** A row's colSpan clamps to the group's columns, not the card's. */
    public function test_group_rows_read_the_group_columns(): void
    {
        $html = $this->card(':columns="1"', '<x-slot:groups><tedi:table-card-group :columns="3"><tedi:table-card-row label="A" value="1" :col-span="2" /></tedi:table-card-group></x-slot:groups>');

        $this->assertStringContainsString('style="grid-column: span 2;"', $html);
    }

    public function test_group_actions(): void
    {
        $html = $this->group(':padding="2"', 'background="primary"', '<x-slot:actions>Vaata</x-slot:actions>');

        $this->assertMatchesRegularExpression('/<\/dl>\s*<\/div>\s*<tedi-table-card-actions class="tedi-table-card-actions tedi-table-card-actions--in-group">/', $html);
        $this->assertSame(
            ['tedi-card-content', 'tedi-card-content--background--primary', 'tedi-table-card-actions__content'],
            $this->classesOf($html, 'tedi-table-card-actions__content')
        );
        $this->assertSame(
            '--card-content-padding-top: 0.5rem; --card-content-padding-right: 2rem; --card-content-padding-bottom: 0.5rem; --card-content-padding-left: 2rem',
            $this->styleOf($html, 'tedi-table-card-actions__content')
        );
    }

    public function test_a_standalone_group_falls_back_to_the_card_defaults(): void
    {
        $html = Blade::render('<tedi:table-card-group>'.self::ROWS.'</tedi:table-card-group>');

        $this->assertSame(
            ['tedi-table-card-rows', 'tedi-table-card-rows--horizontal', 'tedi-table-card-rows--label-align-right', 'tedi-table-card-rows--value-align-right'],
            $this->classesOf($html, 'tedi-table-card-rows')
        );
        $this->assertStringContainsString('--card-content-padding-top: 1rem', $this->styleOf($html, 'tedi-table-card-group__rows-content'));
    }

    // =====================================================================
    // Summary
    // =====================================================================

    private function summary(string $cardProps = '', string $summaryProps = 'label="Kokku"'): string
    {
        return $this->card($cardProps, '<x-slot:summary><tedi:table-card-summary '.$summaryProps.'>0.00 €</tedi:table-card-summary></x-slot:summary>');
    }

    public function test_summary_markup(): void
    {
        $html = $this->summary();

        $this->assertMatchesRegularExpression('/<tedi-table-card-summary class="tedi-table-card-summary">\s*<div\s+style="[^"]*"\s+class="tedi-card-content tedi-card-content--background--tertiary tedi-table-card-summary__content"\s*>/', $html);
        $this->assertMatchesRegularExpression('/<div class="tedi-table-card-row tedi-table-card-row--bold">\s*<dt class="tedi-table-card-row__label">\s*<span class="tedi-label tedi-label--secondary">\s*Kokku\s*<\/span>\s*<\/dt>\s*<dd class="tedi-table-card-row__value">\s*0.00 €\s*<\/dd>/', $html);
        // The summary follows the body's groups, inside the body.
        $this->assertMatchesRegularExpression('/id="tc-body".*<tedi-table-card-summary.*<\/tedi-table-card-summary>\s*<\/div>\s*<\/div>\s*<\/tedi-table-card>/s', $html);
    }

    /** rowsInputs(): the card's layout in one column, the value pushed right when horizontal. */
    public function test_summary_borrows_the_card_layout(): void
    {
        $summaryHtml = fn ($html) => substr($html, strpos($html, '<tedi-table-card-summary'));

        $horizontal = $summaryHtml($this->summary('label-align="left" value-align="left" :columns="2"'));
        $this->assertSame(['tedi-table-card-rows', 'tedi-table-card-rows--horizontal', 'tedi-table-card-rows--value-align-right'], $this->classesOf($horizontal, 'tedi-table-card-rows'));
        $this->assertStringContainsString('--_tedi-table-card-columns: 1;', $this->styleOf($horizontal, 'tedi-table-card-rows'));

        $vertical = $summaryHtml($this->summary('layout="vertical"'));
        $this->assertSame(['tedi-table-card-rows'], $this->classesOf($vertical, 'tedi-table-card-rows'));
    }

    public function test_summary_label_size_and_padding(): void
    {
        $inherited = $this->summary('label-size="small" :padding="2"');
        $this->assertHasClass('tedi-label--small', substr($inherited, strpos($inherited, '<tedi-table-card-summary')), 'tedi-label');
        $this->assertStringContainsString('--card-content-padding-top: 2rem', $this->styleOf($inherited, 'tedi-table-card-summary__content'));

        $own = $this->summary('label-size="small" :padding="2"', 'label="Kokku" label-size="default" :padding="0.5"');
        $this->assertMissingClass('tedi-label--small', substr($own, strpos($own, '<tedi-table-card-summary')), 'tedi-label');
        $this->assertStringContainsString('--card-content-padding-top: 0.5rem', $this->styleOf($own, 'tedi-table-card-summary__content'));
    }

    // =====================================================================
    // Actions
    // =====================================================================

    public function test_actions_footer(): void
    {
        $html = $this->card('', '<x-slot:actions>Muuda</x-slot:actions>');

        $this->assertMatchesRegularExpression('/id="tc-body".*<\/div>\s*<tedi-table-card-actions class="tedi-table-card-actions">.*Muuda.*<\/tedi-table-card-actions>\s*<\/div>\s*<\/tedi-table-card>/s', $html);
        $this->assertSame(
            ['tedi-card-content', 'tedi-card-content--background--primary', 'tedi-table-card-actions__content'],
            $this->classesOf($html, 'tedi-table-card-actions__content')
        );
        $this->assertSame(
            '--card-content-padding-top: 0.5rem; --card-content-padding-right: 1rem; --card-content-padding-bottom: 0.5rem; --card-content-padding-left: 1rem',
            $this->styleOf($html, 'tedi-table-card-actions__content')
        );
    }

    public function test_actions_keep_the_card_horizontal_padding(): void
    {
        $html = $this->card(':padding="[\'top\' => 2, \'left\' => 3]"', '<x-slot:actions>Muuda</x-slot:actions>');

        $this->assertSame(
            '--card-content-padding-top: 0.5rem; --card-content-padding-right: 0rem; --card-content-padding-bottom: 0.5rem; --card-content-padding-left: 3rem',
            $this->styleOf($html, 'tedi-table-card-actions__content')
        );
    }

    // =====================================================================
    // Deprecated React API
    // =====================================================================

    public function test_rows_data_become_rows_before_the_slot(): void
    {
        $html = Blade::render(
            '<tedi:table-card :columns="2" label-size="small" :rows="[[\'label\' => \'Periood\', \'value\' => \'<i>x</i>\', \'colSpan\' => 2], [\'label\' => \'Hüvitis\', \'value\' => \'120 €\', \'bold\' => true]]">'
            .'<tedi:table-card-row label="Liik" value="Haigusleht" />'
            .'</tedi:table-card>'
        );

        $this->assertMatchesRegularExpression('/<div tedi-table-card-row style="grid-column: span 2;" class="tedi-table-card-row">.*Periood.*&lt;i&gt;x&lt;\/i&gt;.*Hüvitis.*Liik/s', $html);
        $this->assertStringContainsString('class="tedi-table-card-row tedi-table-card-row--bold"', $html);
        $this->assertHasClass('tedi-label--small', $html, 'tedi-label');
    }

    public function test_summary_array_becomes_a_summary_with_the_card_values(): void
    {
        // Rendered inside the card's own `tedi:card` (padding 0): the card's values must still reach it.
        $html = $this->card('label-size="small" :summary="[\'label\' => \'Kokku\', \'value\' => \'1 €\']"');
        $summaryHtml = substr($html, strpos($html, '<tedi-table-card-summary'));

        $this->assertMatchesRegularExpression('/<tedi-table-card-summary class="tedi-table-card-summary">.*Kokku.*1 €.*<\/tedi-table-card-summary>/s', $summaryHtml);
        $this->assertStringContainsString('--card-content-padding-top: 1rem', $this->styleOf($summaryHtml, 'tedi-table-card-summary__content'));
        $this->assertHasClass('tedi-label--small', $summaryHtml, 'tedi-label');
    }

    public function test_no_summary_by_default(): void
    {
        $this->assertStringNotContainsString('tedi-table-card-summary', $this->card());
    }

    public function test_stack_host_projects_cards_as_direct_children(): void
    {
        // table-card-stack.component.spec.ts: block class on the host, cards projected as direct children.
        $html = Blade::render(
            '<tedi:table-card-stack class="extra"><tedi:table-card title="Meelis Mägi" selectable>'.self::ROWS.'</tedi:table-card>'
            .'<tedi:table-card title="Madis Tamm" selectable>'.self::ROWS.'</tedi:table-card></tedi:table-card-stack>'
        );

        $this->assertMatchesRegularExpression('/^<tedi-table-card-stack class="tedi-table-card-stack extra"><tedi-table-card\b/', trim($html));
        $this->assertMatchesRegularExpression('/<\/tedi-table-card>\s*<tedi-table-card\b.*<\/tedi-table-card>\s*<\/tedi-table-card-stack>$/s', trim($html));
        $this->assertSame(2, substr_count($html, '<tedi-table-card '));
    }
}
