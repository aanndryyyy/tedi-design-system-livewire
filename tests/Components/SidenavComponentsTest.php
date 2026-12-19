<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Class-string parity for layout/sidenav, Angular 11.0.0 (CONVENTIONS.md §10).
 *
 * The unions come straight from the Angular sources:
 *   SideNavDensity = "default" | "medium" | "compact"      (sidenav.component.ts)
 *   SideNavTextSize = "default" | "small"                  (sidenav.component.ts)
 *   SideNavSecondaryTextSize = "default" | "small"         (sidenav-dropdown.component.ts)
 * everything else is boolean.
 */
class SidenavComponentsTest extends TestCase
{
    private const DENSITIES = ['default', 'medium', 'compact'];

    /** An item with a dropdown, inside a nav, as a Blade string. */
    private function nav(string $navAttrs = '', string $itemAttrs = '', string $dropdown = '', string $before = ''): string
    {
        $dropdown = $dropdown ?: '<tedi:sidenav.dropdown-item href="/a">Alam</tedi:sidenav.dropdown-item>';

        return <<<BLADE
        <tedi:sidenav {$navAttrs}>
            <tedi:sidenav.list>
                {$before}
                <tedi:sidenav.item icon="medical_services" {$itemAttrs}>
                    Ravi
                    <x-slot:dropdown>
                        <tedi:sidenav.dropdown>
                            {$dropdown}
                        </tedi:sidenav.dropdown>
                    </x-slot:dropdown>
                </tedi:sidenav.item>
            </tedi:sidenav.list>
        </tedi:sidenav>
        BLADE;
    }

    /** A 3rd-level parent "Raviplaanid" with one child. */
    private function parent(string $attrs = '', string $childAttrs = ''): string
    {
        return <<<BLADE
        <tedi:sidenav.dropdown-item {$attrs}>
            Raviplaanid
            <x-slot:children>
                <tedi:sidenav.dropdown-list>
                    <tedi:sidenav.dropdown-item href="/p/1" {$childAttrs}>Aktiivsed</tedi:sidenav.dropdown-item>
                </tedi:sidenav.dropdown-list>
            </x-slot:children>
        </tedi:sidenav.dropdown-item>
        BLADE;
    }

    /** The opening tag of the first element whose class list holds `$class`. */
    private function tagOf(string $html, string $class): string
    {
        preg_match('/<[a-z-]+\b[^>]*(?<![-:.\w])class="(?:[^"]*\s)?'.preg_quote($class, '/').'(?:\s[^"]*)?"[^>]*>/', $html, $m);

        return $m[0] ?? '';
    }

    // -- sidenav (root) --------------------------------------------------

    public function test_sidenav_renders_the_nav_element_with_the_attribute_selector(): void
    {
        $html = Blade::render('<tedi:sidenav>x</tedi:sidenav>');

        $this->assertMatchesRegularExpression('/<nav\s+tedi-sidenav\s/', $html);
        $this->assertSame(
            ['tedi-sidenav', 'no-print', 'tedi-sidenav--default', 'tedi-sidenav--divided'],
            $this->classesOf($html, 'tedi-sidenav'),
        );
    }

    public function test_sidenav_density_classes(): void
    {
        foreach (self::DENSITIES as $density) {
            $html = Blade::render('<tedi:sidenav density="'.$density.'">x</tedi:sidenav>');

            $this->assertHasClass('tedi-sidenav--'.$density, $html, 'tedi-sidenav');

            foreach (array_diff(self::DENSITIES, [$density]) as $other) {
                $this->assertMissingClass('tedi-sidenav--'.$other, $html, 'tedi-sidenav');
            }
        }
    }

    public function test_the_removed_size_and_dividers_props_emit_no_classes(): void
    {
        $html = Blade::render('<tedi:sidenav density="compact">x</tedi:sidenav>');

        foreach (['tedi-sidenav--large', 'tedi-sidenav--small', 'tedi-sidenav--dividers'] as $old) {
            $this->assertMissingClass($old, $html, 'tedi-sidenav');
        }
    }

    public function test_sidenav_text_size_small_applies_on_desktop_only(): void
    {
        $html = Blade::render('<tedi:sidenav density="medium" text-size="small">x</tedi:sidenav>');
        $this->assertHasClass('tedi-sidenav--text-small', $html, 'tedi-sidenav');

        $html = Blade::render('<tedi:sidenav density="medium" text-size="small" mobile>x</tedi:sidenav>');
        $this->assertMissingClass('tedi-sidenav--text-small', $html, 'tedi-sidenav');
        // The mobile menu has a density of its own.
        $this->assertHasClass('tedi-sidenav--default', $html, 'tedi-sidenav');
        $this->assertMissingClass('tedi-sidenav--medium', $html, 'tedi-sidenav');
    }

    public function test_sidenav_divided(): void
    {
        $this->assertHasClass('tedi-sidenav--divided', Blade::render('<tedi:sidenav>x</tedi:sidenav>'), 'tedi-sidenav');
        $this->assertMissingClass('tedi-sidenav--divided', Blade::render('<tedi:sidenav :divided="false">x</tedi:sidenav>'), 'tedi-sidenav');
    }

    public function test_sidenav_default_collapsed_needs_collapsible_and_desktop(): void
    {
        $html = Blade::render('<tedi:sidenav default-collapsed>x</tedi:sidenav>');
        $this->assertMissingClass('tedi-sidenav--collapsed', $html, 'tedi-sidenav');

        $html = Blade::render('<tedi:sidenav collapsible default-collapsed collapsed-icons-only>x</tedi:sidenav>');
        $this->assertHasClass('tedi-sidenav--collapsed', $html, 'tedi-sidenav');
        $this->assertHasClass('tedi-sidenav--icons-only', $html, 'tedi-sidenav');

        $html = Blade::render('<tedi:sidenav collapsible default-collapsed mobile>x</tedi:sidenav>');
        $this->assertMissingClass('tedi-sidenav--collapsed', $html, 'tedi-sidenav');
    }

    public function test_icons_only_needs_the_collapsed_rail(): void
    {
        $html = Blade::render('<tedi:sidenav collapsible collapsed-icons-only>x</tedi:sidenav>');
        $this->assertMissingClass('tedi-sidenav--icons-only', $html, 'tedi-sidenav');
    }

    public function test_sidenav_mobile_classes(): void
    {
        $html = Blade::render('<tedi:sidenav mobile>x</tedi:sidenav>');
        $this->assertHasClass('tedi-sidenav--mobile', $html, 'tedi-sidenav');
        $this->assertHasClass('tedi-sidenav--hidden', $html, 'tedi-sidenav');

        $html = Blade::render('<tedi:sidenav mobile mobile-open>x</tedi:sidenav>');
        $this->assertMissingClass('tedi-sidenav--hidden', $html, 'tedi-sidenav');
    }

    public function test_sidenav_passes_aria_label_and_consumer_classes(): void
    {
        $html = Blade::render('<tedi:sidenav aria-label="Peamenüü" class="oma">x</tedi:sidenav>');

        $this->assertStringContainsString('aria-label="Peamenüü"', $html);
        $this->assertHasClass('oma', $html, 'tedi-sidenav');
    }

    public function test_sidenav_no_longer_renders_its_own_list(): void
    {
        $html = Blade::render('<tedi:sidenav>x</tedi:sidenav>');
        $this->assertStringNotContainsString('tedi-sidenav__list', $html);
    }

    public function test_collapse_button_uses_the_collapse_translation(): void
    {
        $html = Blade::render('<tedi:sidenav collapsible>x</tedi:sidenav>');
        $this->assertStringContainsString('aria-label="Collapse menu"', $html);
        $this->assertStringContainsString('>right_panel_open</tedi-icon>', $html);
        $this->assertHasClass('tedi-sidenav__collapse-anchor', $html, 'tedi-sidenav__collapse-anchor');

        $html = Blade::render('<tedi:sidenav collapsible default-collapsed>x</tedi:sidenav>');
        $this->assertStringContainsString('aria-label="Expand menu"', $html);
        $this->assertStringContainsString('>left_panel_open</tedi-icon>', $html);
    }

    public function test_collapse_button_needs_collapsible_desktop(): void
    {
        $this->assertMissingClass('tedi-sidenav__collapse', Blade::render('<tedi:sidenav>x</tedi:sidenav>'), 'tedi-sidenav__collapse');
        $this->assertMissingClass('tedi-sidenav__collapse', Blade::render('<tedi:sidenav collapsible mobile>x</tedi:sidenav>'), 'tedi-sidenav__collapse');
    }

    public function test_floating_collapse_hides_behind_a_header_while_expanded(): void
    {
        $header = '<tedi:sidenav.header>x</tedi:sidenav.header>';

        $html = Blade::render('<tedi:sidenav collapsible>'.$header.'</tedi:sidenav>');
        $this->assertMatchesRegularExpression('/<tedi-tooltip\s+x-show="\(! true \|\| tediSidenavCollapsed\)[^"]*" style="display: none"/', $html);
        $this->assertHasClass('tedi-sidenav-header__collapse', $html, 'tedi-sidenav-header__collapse');

        $html = Blade::render('<tedi:sidenav collapsible default-collapsed>'.$header.'</tedi:sidenav>');
        $this->assertDoesNotMatchRegularExpression('/<tedi-tooltip\s+x-show="\(! true[^"]*" style="display: none"/', $html);
    }

    public function test_sidenav_state_runs_in_tedi_sidenav(): void
    {
        $html = Blade::render('<tedi:sidenav mobile mobile-open :show-secondary-overlay="false">x</tedi:sidenav>');

        $this->assertMatchesRegularExpression('/x-data="tediSidenav\(\{\s*collapsible: false,\s*collapsed: false,\s*mobile: true,\s*mobileOpen: true,\s*showSecondaryOverlay: false,\s*\}\)"/', $html);
        $this->assertStringContainsString('x-effect="tediSidenavBroadcast()"', $html);
        $this->assertStringContainsString('x-bind:style="{ top: tediSidenavDrawerOpen', $html);
    }

    public function test_back_buttons_exist_only_on_mobile(): void
    {
        $this->assertStringNotContainsString('tedi-sidenav-back', Blade::render('<tedi:sidenav>x</tedi:sidenav>'));

        $html = Blade::render('<tedi:sidenav mobile back-to-main-menu-label="Tagasi" back-to-parent-menu-label="Üles">x</tedi:sidenav>');
        $this->assertSame(2, substr_count($html, 'class="tedi-sidenav-back"'));
        $this->assertStringContainsString('Tagasi', $html);
        $this->assertStringContainsString('Üles', $html);
        $this->assertStringNotContainsString('tedi-sidenav-back__prefix', $html);

        $html = Blade::render('<tedi:sidenav mobile>x</tedi:sidenav>');
        $this->assertStringContainsString('Back to main menu', $html);
        $this->assertStringContainsString('<span class="tedi-sidenav-back__prefix">Back, </span>', $html);
    }

    // -- server-rendered open state (upstream's seeding) -----------------

    public function test_item_opens_when_a_dropdown_item_is_selected(): void
    {
        $html = Blade::render($this->nav('', '', '<tedi:sidenav.dropdown-item href="/a" :selected="true">Alam</tedi:sidenav.dropdown-item>'));

        $this->assertHasClass('tedi-sidenav-dropdown--open', $html, 'tedi-sidenav-dropdown');
        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertMissingClass('tedi-sidenav-item--selected', $html, 'tedi-sidenav-item');
    }

    public function test_item_default_open_wins_over_selected(): void
    {
        $html = Blade::render($this->nav('', ':selected="true" :default-open="false"'));
        $this->assertMissingClass('tedi-sidenav-dropdown--open', $html, 'tedi-sidenav-dropdown');
        $this->assertHasClass('tedi-sidenav-item--selected', $html, 'tedi-sidenav-item');

        $html = Blade::render($this->nav('', ':default-open="true"'));
        $this->assertHasClass('tedi-sidenav-dropdown--open', $html, 'tedi-sidenav-dropdown');
    }

    public function test_item_stays_closed_on_the_collapsed_rail(): void
    {
        $html = Blade::render($this->nav('collapsible default-collapsed', ':selected="true"'));
        $this->assertMissingClass('tedi-sidenav-dropdown--open', $html, 'tedi-sidenav-dropdown');
    }

    public function test_open_drawer_drills_down_to_the_current_page(): void
    {
        $dropdown = '<tedi:sidenav.dropdown-item href="/a">A</tedi:sidenav.dropdown-item>'
            .$this->parent('', ':selected="true"');
        $before = '<tedi:sidenav.item href="/h">Avaleht</tedi:sidenav.item>';

        $html = Blade::render($this->nav('mobile mobile-open', '', $dropdown, $before));

        $nav = $this->classesOf($html, 'tedi-sidenav');
        $this->assertContains('tedi-sidenav--mobile-item-open', $nav);
        $this->assertContains('tedi-sidenav--mobile-dropdown-item-open', $nav);
        $this->assertHasClass('tedi-sidenav-dropdown--open', $html, 'tedi-sidenav-dropdown');
        $this->assertHasClass('tedi-sidenav-dropdown-parent--open', $html, 'tedi-sidenav-dropdown-parent');
        // The item rendered before the open one is hidden, filled in by the nav.
        $this->assertSame(['tedi-sidenav-item', 'tedi-sidenav-item--hidden'], $this->classesOf($html, 'tedi-sidenav-item'));
        $this->assertStringNotContainsString('__TEDI_SIDENAV_', $html);
        $this->assertStringNotContainsString('<!--tedi-sidenav-', $html);
        // The back-to-parent button names the open item.
        $this->assertMatchesRegularExpression('/x-text="tediSidenavOpenItemText">Ravi</', $html);
    }

    public function test_closed_drawer_opens_nothing(): void
    {
        $html = Blade::render($this->nav('mobile', '', '<tedi:sidenav.dropdown-item href="/a" :selected="true">A</tedi:sidenav.dropdown-item>'));

        $this->assertMissingClass('tedi-sidenav-dropdown--open', $html, 'tedi-sidenav-dropdown');
        $this->assertMissingClass('tedi-sidenav--mobile-item-open', $html, 'tedi-sidenav');
        $this->assertSame(['tedi-sidenav-item'], $this->classesOf($html, 'tedi-sidenav-item'));
    }

    // -- sidenav.list ------------------------------------------------------

    public function test_list_renders_the_attribute_selector(): void
    {
        $html = Blade::render('<tedi:sidenav.list class="oma">x</tedi:sidenav.list>');

        $this->assertMatchesRegularExpression('/<ul tedi-sidenav-list class="tedi-sidenav-list oma">/', $html);
    }

    // -- sidenav.item ------------------------------------------------------

    public function test_item_is_an_li_with_the_attribute_selector(): void
    {
        $html = Blade::render('<tedi:sidenav.item href="#" class="oma">A</tedi:sidenav.item>');

        $this->assertMatchesRegularExpression('/<li\s+tedi-sidenav-item\s/', $html);
        $this->assertStringNotContainsString('<tedi-sidenav-item', $html);
        $this->assertSame(['tedi-sidenav-item', 'oma'], $this->classesOf($html, 'tedi-sidenav-item'));
    }

    public function test_item_selected_class_and_aria_current(): void
    {
        $html = Blade::render('<tedi:sidenav.item href="/x" selected>A</tedi:sidenav.item>');

        $this->assertHasClass('tedi-sidenav-item--selected', $html, 'tedi-sidenav-item');
        $this->assertStringContainsString('aria-current="page"', $html);
    }

    public function test_item_link_route_target_and_rel(): void
    {
        $html = Blade::render('<tedi:sidenav.item href="/h" route="/r" target="_blank">A</tedi:sidenav.item>');

        $title = $this->tagOf($html, 'tedi-sidenav-item__title');
        $this->assertStringStartsWith('<a', $title);
        $this->assertStringContainsString('href="/r"', $title);
        $this->assertStringContainsString('target="_blank"', $title);
        $this->assertStringContainsString('rel="noopener noreferrer"', $title);

        $html = Blade::render('<tedi:sidenav.item href="/h" target="_blank" rel="external">A</tedi:sidenav.item>');
        $this->assertStringContainsString('rel="external"', $html);
    }

    public function test_item_without_a_link_is_a_button(): void
    {
        $html = Blade::render('<tedi:sidenav.item icon="home">A</tedi:sidenav.item>');

        $this->assertStringStartsWith('<button', $this->tagOf($html, 'tedi-sidenav-item__title'));
        $this->assertStringNotContainsString('aria-expanded', $this->tagOf($html, 'tedi-sidenav-item__title'));
        $this->assertHasClass('tedi-sidenav-item__icon', $html, 'tedi-sidenav-item__icon');
        $this->assertHasClass('tedi-sidenav-item__text', $html, 'tedi-sidenav-item__text');
    }

    public function test_item_collapsed_label(): void
    {
        $html = Blade::render('<tedi:sidenav.item href="#" collapsed-label="Töölaud">Minu töölaud</tedi:sidenav.item>');
        $this->assertMatchesRegularExpression('/<span class="tedi-sidenav-item__collapsed-label"\s*aria-hidden="true"\s*>Töölaud<\/span>/', $html);

        $html = Blade::render('<tedi:sidenav.item href="#" collapsed-label="Kodu">Minu töölaud</tedi:sidenav.item>');
        $this->assertMatchesRegularExpression('/<span class="tedi-sidenav-item__collapsed-label"\s*>Kodu<\/span>/', $html);
    }

    public function test_linked_item_with_a_dropdown_gets_a_caret_button_on_the_expanded_nav(): void
    {
        $html = Blade::render($this->nav('', 'href="/r"'));

        $this->assertStringStartsWith('<a', $this->tagOf($html, 'tedi-sidenav-item__title'));
        $this->assertHasClass('tedi-sidenav-item__caret-button', $html, 'tedi-sidenav-item__caret-button');
        $this->assertStringContainsString('<span class="sr-only">Ravi submenu</span>', $html);
        $this->assertStringNotContainsString('<tedi-tooltip', $html);
    }

    public function test_linked_item_with_a_dropdown_is_a_button_on_mobile(): void
    {
        $html = Blade::render($this->nav('mobile', 'href="/r"'));

        $this->assertStringStartsWith('<button', $this->tagOf($html, 'tedi-sidenav-item__title'));
        $this->assertStringNotContainsString('tedi-sidenav-item__caret-button', $html);
        // The heading it becomes once drilled open, hidden until then.
        $this->assertMatchesRegularExpression('/<a\s+class="tedi-sidenav-item__link"[^>]*style="display: none"/', $html);
    }

    public function test_mobile_heading_without_a_link_is_a_group_title(): void
    {
        $html = Blade::render($this->nav('mobile show-mobile-heading-icon'));

        $this->assertHasClass('tedi-sidenav-group-title', $html, 'tedi-sidenav-group-title');
        $this->assertHasClass('tedi-sidenav-group-title__icon', $html, 'tedi-sidenav-group-title__icon');
    }

    public function test_collapsible_nav_renders_both_triggers(): void
    {
        $html = Blade::render($this->nav('collapsible', 'href="/r"'));

        // Expanded branch: link + caret button, shown.
        $this->assertMatchesRegularExpression('/<div\s+class="tedi-sidenav-item__trigger"\s+x-show="! \$data.tediSidenavCollapsed"\s*>/', $html);
        $this->assertHasClass('tedi-sidenav-item__caret-button', $html, 'tedi-sidenav-item__caret-button');
        // Collapsed branch: tooltip around a button, hidden.
        $this->assertMatchesRegularExpression('/<tedi-tooltip\s+x-show="\$data.tediSidenavCollapsed"[^>]*style="display: none"/', $html);
        $this->assertHasClass('tedi-sidenav-item__tooltip-trigger', $html, 'tedi-sidenav-item__tooltip-trigger');
        $this->assertMatchesRegularExpression('/<button[^>]*class="tedi-sidenav-item__title"[^>]*aria-controls="tedi-sidenav-item-panel-/s', $html);
        // The collapsed dropdown's link to the item's own page, hidden while expanded.
        $this->assertHasClass('tedi-sidenav-dropdown-item--parent', $html, 'tedi-sidenav-dropdown-item--parent');
        $this->assertMatchesRegularExpression('/tedi-sidenav-dropdown-item--parent"[^>]*style="display: none/', $html);
    }

    public function test_non_collapsible_nav_renders_the_expanded_markup_only(): void
    {
        $html = Blade::render($this->nav('', 'href="/r"'));

        $this->assertStringNotContainsString('tedi-sidenav-item__tooltip-trigger', $html);
        $this->assertStringNotContainsString('tedi-sidenav-dropdown-item--parent', $html);
        $this->assertStringNotContainsString('tedi-sidenav-item__panel-header', $html);
        $this->assertStringNotContainsString('x-show', $this->tagOf($html, 'tedi-sidenav-item__trigger'));
    }

    public function test_collapsed_rail_markup(): void
    {
        $html = Blade::render($this->nav('collapsible default-collapsed tooltip-delay="100"', 'href="/r" :open="true"'));

        $this->assertSame(['tedi-sidenav-item', 'tedi-sidenav-item--selected'], $this->classesOf($html, 'tedi-sidenav-item'));
        $this->assertSame(
            ['tedi-sidenav-dropdown-wrapper', 'tedi-sidenav-dropdown-wrapper--secondary', 'tedi-sidenav-dropdown-wrapper--open'],
            $this->classesOf($html, 'tedi-sidenav-dropdown-wrapper'),
        );
        $wrapper = $this->tagOf($html, 'tedi-sidenav-dropdown-wrapper');
        $this->assertMatchesRegularExpression('/id="(tedi-sidenav-item-panel-\w+)"\s+role="group"\s+aria-labelledby="\1-title"/', $wrapper);
        $this->assertMatchesRegularExpression('/<span class="tedi-sidenav-item__panel-title" id="tedi-sidenav-item-panel-\w+-title"\s*>Ravi<\/span>/', $html);
        $this->assertHasClass('tedi-closing-button--small', $html, 'tedi-closing-button');
        $this->assertStringContainsString('showDelay: 100', $html);
        // The parent link takes the item's text.
        $this->assertMatchesRegularExpression('/tedi-sidenav-dropdown-item--parent"[^>]*>\s*<a\s+href="\/r"[^>]*>Ravi<\/a>/s', $html);
    }

    public function test_show_title_false_hides_the_panel_title(): void
    {
        $html = Blade::render(str_replace('<tedi:sidenav.dropdown>', '<tedi:sidenav.dropdown :show-title="false">', $this->nav('collapsible default-collapsed')));

        $this->assertMatchesRegularExpression('/class="tedi-sidenav-item__panel-title"[^>]*hidden/', $html);
    }

    public function test_item_aware_defaults_match_the_sidenav_props(): void
    {
        $implicit = Blade::render($this->nav());
        $explicit = Blade::render($this->nav(':collapsible="false" :default-collapsed="false" :mobile="false" :mobile-open="false" :show-mobile-heading-icon="false" :tooltip-delay="300"'));

        foreach (['tedi-sidenav-item', 'tedi-sidenav-dropdown', 'tedi-sidenav-dropdown-wrapper'] as $class) {
            $this->assertSame($this->classesOf($implicit, $class), $this->classesOf($explicit, $class));
        }
    }

    // -- sidenav.dropdown --------------------------------------------------

    public function test_dropdown_is_a_ul_with_the_attribute_selector(): void
    {
        $html = Blade::render('<tedi:sidenav.dropdown text-size="small" divided>x</tedi:sidenav.dropdown>');

        $this->assertMatchesRegularExpression('/<ul\s+tedi-sidenav-dropdown\s/', $html);
        $this->assertSame(
            ['tedi-sidenav-dropdown', 'tedi-sidenav-dropdown--small', 'tedi-sidenav-dropdown--divided'],
            $this->classesOf($html, 'tedi-sidenav-dropdown'),
        );
        $this->assertStringNotContainsString('<tedi-sidenav-dropdown', $html);
    }

    // -- sidenav.dropdown-item / dropdown-list -----------------------------

    public function test_dropdown_item_is_an_li_with_the_attribute_selector(): void
    {
        $html = Blade::render('<tedi:sidenav.dropdown-item href="/x" selected>A</tedi:sidenav.dropdown-item>');

        $this->assertMatchesRegularExpression('/<li\s+tedi-sidenav-dropdown-item\s/', $html);
        $this->assertSame(['tedi-sidenav-dropdown-item', 'tedi-sidenav-dropdown-item--selected'], $this->classesOf($html, 'tedi-sidenav-dropdown-item'));
        $this->assertMatchesRegularExpression('/<a\s+href="\/x"\s+class="tedi-sidenav-dropdown-item__trigger"\s+aria-current="page"/', $html);
    }

    public function test_dropdown_item_without_a_link_has_a_div_trigger(): void
    {
        $html = Blade::render('<tedi:sidenav.dropdown-item>A</tedi:sidenav.dropdown-item>');

        $this->assertStringContainsString('<div class="tedi-sidenav-dropdown-item__trigger">A</div>', $html);
    }

    public function test_dropdown_list_classes(): void
    {
        $html = Blade::render('<tedi:sidenav.dropdown-list text-size="small" divided>x</tedi:sidenav.dropdown-list>');

        $this->assertMatchesRegularExpression('/<ul\s+tedi-sidenav-dropdown-list\s/', $html);
        $this->assertSame(
            ['tedi-sidenav-dropdown-list', 'tedi-sidenav-dropdown-list--small', 'tedi-sidenav-dropdown-list--divided'],
            $this->classesOf($html, 'tedi-sidenav-dropdown-list'),
        );
    }

    public function test_plain_parent_on_the_expanded_nav_opens_a_secondary_sidenav(): void
    {
        $html = Blade::render($this->nav('', ':default-open="true"', $this->parent()));

        $this->assertSame(
            ['tedi-sidenav-dropdown-parent', 'tedi-sidenav-dropdown-parent--plain', 'tedi-sidenav-dropdown-parent--secondary'],
            $this->classesOf($html, 'tedi-sidenav-dropdown-parent'),
        );
        $row = $this->tagOf($html, 'tedi-sidenav-dropdown-parent__row');
        $this->assertStringStartsWith('<button', $row);
        $this->assertSame(
            ['tedi-sidenav-dropdown-item', 'tedi-sidenav-dropdown-parent__row', 'tedi-sidenav-dropdown-parent__row--trigger', 'tedi-sidenav-dropdown-parent__row--secondary'],
            $this->classesOf($html, 'tedi-sidenav-dropdown-parent__row'),
        );
        $this->assertMatchesRegularExpression('/aria-controls="tedi-sidenav-secondary-\w+"/', $row);
        $this->assertStringContainsString('<span class="tedi-sidenav-dropdown-item__trigger">', $html);
        $this->assertSame(
            ['tedi-sidenav-dropdown-parent__panel', 'tedi-sidenav-dropdown-parent__panel--secondary'],
            $this->classesOf($html, 'tedi-sidenav-dropdown-parent__panel'),
        );
        $this->assertHasClass('tedi-sidenav-dropdown-parent__panel-header', $html, 'tedi-sidenav-dropdown-parent__panel-header');
        $this->assertStringContainsString('>chevron_right</tedi-icon>', $html);
    }

    public function test_link_parent_holding_the_current_page(): void
    {
        $html = Blade::render($this->nav('', '', $this->parent('href="/p"', ':selected="true"')));

        $this->assertStringNotContainsString('tedi-sidenav-dropdown-parent--plain', $html);
        $this->assertStringStartsWith('<div', $this->tagOf($html, 'tedi-sidenav-dropdown-parent__row'));
        $this->assertHasClass('tedi-sidenav-dropdown-item--selected', $html, 'tedi-sidenav-dropdown-parent__row');
        $this->assertMatchesRegularExpression('/<a\s+href="\/p"[^>]*class="tedi-sidenav-dropdown-item__trigger"\s+aria-current="true"/', $html);
        $this->assertMatchesRegularExpression('/class="tedi-sidenav-dropdown-parent__toggle"[^>]*aria-label="Raviplaanid submenu"/s', $html);
        // The item opens, as its section holds the current page.
        $this->assertHasClass('tedi-sidenav-dropdown--open', $html, 'tedi-sidenav-dropdown');
    }

    public function test_parent_on_the_collapsed_rail_expands_inline(): void
    {
        $html = Blade::render($this->nav('collapsible default-collapsed', ':open="true"', $this->parent('href="/p" :open="true"')));

        $this->assertSame(
            ['tedi-sidenav-dropdown-parent', 'tedi-sidenav-dropdown-parent--open'],
            $this->classesOf($html, 'tedi-sidenav-dropdown-parent'),
        );
        $this->assertHasClass('tedi-sidenav-dropdown-parent__row--inline', $html, 'tedi-sidenav-dropdown-parent__row');
        $this->assertMatchesRegularExpression('/data-open="true"[^>]*>expand_more<\/tedi-icon>/s', $html);
        $this->assertSame(['tedi-sidenav-dropdown-parent__panel'], $this->classesOf($html, 'tedi-sidenav-dropdown-parent__panel'));
        $this->assertMatchesRegularExpression('/class="tedi-sidenav-dropdown-parent__panel-header"\s+x-show="sidenavDdSecondary"\s+style="display: none"/', $html);
    }

    public function test_parent_on_mobile_drills_from_its_row(): void
    {
        $html = Blade::render($this->nav('mobile', '', $this->parent('href="/p"')));

        $this->assertMatchesRegularExpression('/<button\s+type="button"\s+class="tedi-sidenav-dropdown-item tedi-sidenav-dropdown-parent__row tedi-sidenav-dropdown-parent__row--trigger tedi-sidenav-dropdown-parent__row--drillable"/', $html);
        $this->assertMatchesRegularExpression('/<div\s+class="tedi-sidenav-dropdown-item tedi-sidenav-dropdown-parent__row tedi-sidenav-dropdown-parent__row--drillable"\s+x-show="sidenavDdOpen"\s+style="display: none"/', $html);
        $this->assertStringNotContainsString('tedi-sidenav-dropdown-parent__panel-header', $html);
        $this->assertStringNotContainsString('tedi-sidenav-dropdown-parent__toggle', $html);
    }

    public function test_dropdown_list_show_title_reaches_the_parent(): void
    {
        $html = Blade::render($this->nav('', '', str_replace('<tedi:sidenav.dropdown-list>', '<tedi:sidenav.dropdown-list :show-title="false">', $this->parent())));

        $this->assertMatchesRegularExpression('/class="tedi-sidenav-dropdown-parent__panel-title"[^>]*hidden/', $html);
    }

    // -- group title -------------------------------------------------------

    public function test_group_title_li_and_div_forms(): void
    {
        $html = Blade::render('<tedi:sidenav.group-title icon="stethoscope">Tervis</tedi:sidenav.group-title>');
        $this->assertMatchesRegularExpression('/<li tedi-sidenav-group-title class="tedi-sidenav-group-title">/', $html);
        $this->assertHasClass('tedi-sidenav-group-title__text', $html, 'tedi-sidenav-group-title__text');
        $this->assertHasClass('tedi-sidenav-group-title__icon', $html, 'tedi-sidenav-group-title__icon');

        $html = Blade::render('<tedi:sidenav.group-title as="div">Halda</tedi:sidenav.group-title>');
        $this->assertMatchesRegularExpression('/<div tedi-sidenav-group-title class="tedi-sidenav-group-title">/', $html);
        $this->assertStringNotContainsString('tedi-sidenav-group-title__icon', $html);
    }

    // -- header / footer ---------------------------------------------------

    public function test_header_classes_logo_and_collapse_button(): void
    {
        $html = Blade::render('<tedi:sidenav collapsible><tedi:sidenav.header :separator="false"><x-slot:logo><tedi:sidenav.header-logo src="/l.svg" alt="L" /></x-slot:logo> Org</tedi:sidenav.header></tedi:sidenav>');

        $this->assertMatchesRegularExpression('/<div\s+tedi-sidenav-header\s+class="tedi-sidenav-header tedi-sidenav-header--no-separator"/', $html);
        $this->assertMatchesRegularExpression('/<img tedi-sidenav-header-logo class="tedi-sidenav-header__logo" src="\/l.svg" alt="L" \/>/', $html);
        $this->assertHasClass('tedi-button--icon-only', $html, 'tedi-sidenav-header__collapse');
        $this->assertStringContainsString('>left_panel_close</tedi-icon>', $html);
        $this->assertHasClass('tedi-sidenav-header__collapse-anchor', $html, 'tedi-sidenav-header__collapse-anchor');

        $html = Blade::render('<tedi:sidenav.header>Org</tedi:sidenav.header>');
        $this->assertStringNotContainsString('tedi-sidenav-header__collapse', $html);
        $this->assertSame(['tedi-sidenav-header'], $this->classesOf($html, 'tedi-sidenav-header'));
    }

    public function test_footer_and_collapsed_item(): void
    {
        $html = Blade::render('<tedi:sidenav.footer>x</tedi:sidenav.footer>');
        $this->assertMatchesRegularExpression('/<div\s+tedi-sidenav-footer\s+class="tedi-sidenav-footer tedi-sidenav-footer--sticky"/', $html);
        $this->assertSame(['tedi-sidenav-footer'], $this->classesOf(Blade::render('<tedi:sidenav.footer :sticky="false">x</tedi:sidenav.footer>'), 'tedi-sidenav-footer'));

        $html = Blade::render('<tedi:sidenav.footer-collapsed icon="account_circle" caret aria-label="Mari Maasikas">Mari</tedi:sidenav.footer-collapsed>');
        $this->assertMatchesRegularExpression('/<button\s+type="button"\s+tedi-sidenav-footer-collapsed\s+class="tedi-sidenav-footer-collapsed" aria-label="Mari Maasikas"/', $html);
        $this->assertHasClass('tedi-sidenav-footer-collapsed__caret', $html, 'tedi-sidenav-footer-collapsed__caret');
        $this->assertStringContainsString('<span class="tedi-sidenav-footer-collapsed__text">Mari</span>', $html);

        $html = Blade::render('<tedi:sidenav.footer-collapsed icon="login" href="/login">Sisene</tedi:sidenav.footer-collapsed>');
        $this->assertMatchesRegularExpression('/<a\s+href="\/login"\s+tedi-sidenav-footer-collapsed/', $html);
        $this->assertStringNotContainsString('__caret', $html);
    }

    // -- overlay -----------------------------------------------------------

    public function test_overlay_classes_and_state_event(): void
    {
        $this->assertSame(['tedi-sidenav-overlay'], $this->classesOf(Blade::render('<tedi:sidenav.overlay />'), 'tedi-sidenav-overlay'));
        $this->assertSame(['tedi-sidenav-overlay'], $this->classesOf(Blade::render('<tedi:sidenav.overlay mobile-open />'), 'tedi-sidenav-overlay'));

        $html = Blade::render('<tedi:sidenav.overlay mobile mobile-open />');
        $this->assertSame(['tedi-sidenav-overlay', 'tedi-sidenav-overlay--visible'], $this->classesOf($html, 'tedi-sidenav-overlay'));
        $this->assertStringContainsString('x-on:tedi-sidenav:state.window', $html);
        $this->assertStringContainsString("\$dispatch('tedi-sidenav:overlay-click')", $html);
    }

    // -- toggle ------------------------------------------------------------

    public function test_toggle_classes_and_label(): void
    {
        $html = Blade::render('<tedi:sidenav.toggle />');
        $this->assertMatchesRegularExpression('/<button\s+type="button"\s+tedi-sidenav-toggle\s/', $html);
        $this->assertSame(['tedi-sidenav-toggle', 'tedi-sidenav-toggle--hidden'], $this->classesOf($html, 'tedi-sidenav-toggle'));
        $this->assertStringContainsString('aria-label="Menu"', $html);
        $this->assertStringContainsString('aria-expanded="false"', $html);

        $html = Blade::render('<tedi:sidenav.toggle mobile mobile-open />');
        $this->assertSame(['tedi-sidenav-toggle', 'tedi-sidenav-toggle--open'], $this->classesOf($html, 'tedi-sidenav-toggle'));
        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertStringContainsString('>close</tedi-icon>', $html);
    }

    public function test_toggle_custom_and_visible_label(): void
    {
        $html = Blade::render('<tedi:sidenav.toggle mobile label="Peamenüü" />');
        $this->assertStringContainsString('aria-label="Peamenüü"', $html);

        $html = Blade::render('<tedi:sidenav.toggle mobile show-label />');
        $this->assertHasClass('tedi-sidenav-toggle--with-label', $html, 'tedi-sidenav-toggle');
        $this->assertStringNotContainsString('aria-label=', $this->tagOf($html, 'tedi-sidenav-toggle'));
        $this->assertStringContainsString('<span class="tedi-sidenav-toggle__label">Menu</span>', $html);
    }

    public function test_toggle_uses_the_estonian_translation(): void
    {
        app()->setLocale('et');

        $this->assertStringContainsString('aria-label="Menüü"', Blade::render('<tedi:sidenav.toggle mobile />'));
        $this->assertStringContainsString('Peamenüüsse', Blade::render('<tedi:sidenav mobile>x</tedi:sidenav>'));
    }
}
