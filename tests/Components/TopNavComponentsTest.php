<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Parity for `tedi:top-nav` and its parts against
 * angular/src/tedi/components/layout/top-nav (Angular 11.0.0): the host
 * classes, the item's three branches and their ARIA, the open state, the two
 * submenu fits, groups, subitems and the separator.
 */
class TopNavComponentsTest extends TestCase
{
    public function test_root_is_the_angular_element_with_its_host_classes(): void
    {
        $html = Blade::render('<tedi:top-nav aria-label="Peamenüü" class="minu"><tedi:top-nav-item href="/">A</tedi:top-nav-item></tedi:top-nav>');

        $this->assertMatchesRegularExpression('/^\s*<tedi-top-nav\s/', $html);
        $this->assertHasClass('tedi-top-nav', $html, on: 'tedi-top-nav');
        $this->assertHasClass('minu', $html, on: 'tedi-top-nav');
        $this->assertMissingClass('tedi-top-nav--text-small', $html, on: 'tedi-top-nav');
        $this->assertMissingClass('tedi-top-nav--submenu-text-small', $html, on: 'tedi-top-nav');
        $this->assertHasClass('tedi-top-nav__nav', $html, on: 'tedi-top-nav__nav');
        $this->assertMatchesRegularExpression('/<nav\s+class="tedi-top-nav__nav"\s+aria-label="Peamenüü"/', $html);
        $this->assertHasClass('tedi-top-nav__bar', $html, on: 'tedi-top-nav__bar');
        $this->assertHasClass('tedi-top-nav__list', $html, on: 'tedi-top-nav__list');
        $this->assertStringContainsString('tediTopNav(', $html);
    }

    /** host: `[class.tedi-top-nav--text-small]`, `[class.tedi-top-nav--submenu-text-small]`. */
    public function test_text_size_host_classes(): void
    {
        foreach (['default', 'small'] as $textSize) {
            foreach (['default', 'small'] as $submenuTextSize) {
                $html = Blade::render('<tedi:top-nav text-size="'.$textSize.'" submenu-text-size="'.$submenuTextSize.'">x</tedi:top-nav>');

                $textSize === 'small'
                    ? $this->assertHasClass('tedi-top-nav--text-small', $html, on: 'tedi-top-nav')
                    : $this->assertMissingClass('tedi-top-nav--text-small', $html, on: 'tedi-top-nav');
                $submenuTextSize === 'small'
                    ? $this->assertHasClass('tedi-top-nav--submenu-text-small', $html, on: 'tedi-top-nav')
                    : $this->assertMissingClass('tedi-top-nav--submenu-text-small', $html, on: 'tedi-top-nav');
            }
        }
    }

    /** resolvedMaxWidth(): breakpoint name → rem, number → px, none / 0 / xs → nothing. */
    public function test_max_width_resolution(): void
    {
        $widths = ['sm' => '36rem', 'md' => '48rem', 'lg' => '62rem', 'xl' => '75rem', 'xxl' => '87.5rem'];

        foreach ($widths as $name => $length) {
            $this->assertStringContainsString('max-width: '.$length,
                Blade::render('<tedi:top-nav max-width="'.$name.'">x</tedi:top-nav>'));
        }

        $this->assertStringContainsString('max-width: 1440px', Blade::render('<tedi:top-nav :max-width="1440">x</tedi:top-nav>'));
        $this->assertStringContainsString('max-width: 1440px', Blade::render('<tedi:top-nav max-width="1440">x</tedi:top-nav>'));
        $this->assertStringContainsString('max-width: 90rem', Blade::render('<tedi:top-nav max-width="90rem">x</tedi:top-nav>'));

        foreach (['none', 'xs', '0'] as $none) {
            $this->assertStringNotContainsString('max-width', Blade::render('<tedi:top-nav max-width="'.$none.'">x</tedi:top-nav>'));
        }
    }

    /** A plain item with `href` is a link; `selected` adds the class and aria-current="page". */
    public function test_link_item(): void
    {
        $html = Blade::render('<tedi:top-nav-item href="/x">A</tedi:top-nav-item>');
        $this->assertHasClass('tedi-top-nav__item', $html, on: 'tedi-top-nav__item');
        $this->assertStringContainsString('<a', $html);
        $this->assertStringContainsString('href="/x"', $html);
        $this->assertHasClass('tedi-top-nav__link', $html, on: 'tedi-top-nav__link');
        $this->assertMissingClass('tedi-top-nav__link--selected', $html, on: 'tedi-top-nav__link');
        $this->assertStringNotContainsString('aria-current', $html);
        $this->assertStringNotContainsString('keyboard_arrow_down', $html);

        $selected = Blade::render('<tedi:top-nav-item href="/x" selected>A</tedi:top-nav-item>');
        $this->assertHasClass('tedi-top-nav__link--selected', $selected, on: 'tedi-top-nav__link');
        $this->assertStringContainsString('aria-current="page"', $selected);

        // React's name for it still works.
        $active = Blade::render('<tedi:top-nav-item href="/x" is-active>A</tedi:top-nav-item>');
        $this->assertHasClass('tedi-top-nav__link--selected', $active, on: 'tedi-top-nav__link');
    }

    /** Without href and submenu the item is a button; selected → aria-current="true". */
    public function test_button_item(): void
    {
        $html = Blade::render('<tedi:top-nav-item selected>A</tedi:top-nav-item>');

        $this->assertMatchesRegularExpression('/<button\s+type="button"/', $html);
        $this->assertHasClass('tedi-top-nav__link--selected', $html, on: 'tedi-top-nav__link');
        $this->assertStringContainsString('aria-current="true"', $html);
        $this->assertStringNotContainsString('aria-expanded', $html);
    }

    /**
     * An item with a submenu is a button whatever `href` says, with the
     * chevron, aria-expanded, and aria-controls only while open.
     */
    public function test_submenu_item_is_a_button_even_with_href(): void
    {
        $html = Blade::render('<tedi:top-nav-item key="a" href="/x">A</tedi:top-nav-item>');

        $this->assertStringContainsString('<button', $html);
        $this->assertStringNotContainsString('href=', $html);
        $this->assertStringContainsString('aria-expanded="false"', $html);
        $this->assertStringNotContainsString(' aria-controls=', $html);
        $this->assertStringContainsString('x-bind:aria-controls', $html);
        $this->assertStringContainsString('keyboard_arrow_down', $html);
        $this->assertHasClass('tedi-top-nav__chevron', $html, on: 'tedi-top-nav__chevron');
        $this->assertMissingClass('tedi-top-nav__chevron--open', $html, on: 'tedi-top-nav__chevron');
        $this->assertStringNotContainsString('aria-haspopup', $html);
    }

    /** A selected submenu item starts open: --selected, aria-expanded, aria-controls, aria-current="true". */
    public function test_selected_submenu_item_starts_open(): void
    {
        $html = Blade::render('<tedi:top-nav-item key="a" selected>A</tedi:top-nav-item>');

        $this->assertHasClass('tedi-top-nav__link--selected', $html, on: 'tedi-top-nav__link');
        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertStringContainsString('aria-controls="top-nav-submenu-a"', $html);
        $this->assertStringContainsString('aria-current="true"', $html);
        $this->assertHasClass('tedi-top-nav__chevron--open', $html, on: 'tedi-top-nav__chevron');
        $this->assertStringContainsString('data-top-nav-selected', $html);
    }

    /** The nav's open-key reaches the item and the panel, and decides over `selected`. */
    public function test_open_key_opens_its_item_and_panel(): void
    {
        $html = Blade::render(
            '<tedi:top-nav open-key="b">'
            .'<tedi:top-nav-item key="a" selected>A</tedi:top-nav-item>'
            .'<tedi:top-nav-item key="b">B</tedi:top-nav-item>'
            .'<x-slot:submenu><tedi:top-nav-submenu for="a">pa</tedi:top-nav-submenu><tedi:top-nav-submenu for="b">pb</tedi:top-nav-submenu></x-slot:submenu> '
            .'</tedi:top-nav>'
        );

        $this->assertSame(1, substr_count($html, 'aria-expanded="true"'));
        $this->assertStringContainsString('aria-controls="top-nav-submenu-b"', $html);
        $this->assertMatchesRegularExpression('/id="top-nav-submenu-a"[^>]*x-cloak/s', $html);
        $this->assertDoesNotMatchRegularExpression('/id="top-nav-submenu-b"[^>]*x-cloak/s', $html);
    }

    public function test_icons_and_slots_in_upstream_order(): void
    {
        $html = Blade::render(
            '<tedi:top-nav-item href="/x" icon-left="home" icon-right="arrow_outward">'
            .'<x-slot:start><b>S</b></x-slot:start> Label <x-slot:end><i>E</i></x-slot:end> '
            .'</tedi:top-nav-item>'
        );

        $order = array_map(fn ($needle) => strpos($html, $needle), ['<b>S</b>', '>home<', 'Label', '>arrow_outward<', '<i>E</i>']);
        $this->assertNotContains(false, $order, $html);
        $sorted = $order;
        sort($sorted);
        $this->assertSame($sorted, $order);
        $this->assertSame(2, substr_count($html, 'tedi-top-nav__icon'));
        $this->assertStringNotContainsString('tedi-top-nav__label', $html);
    }

    /** A new-tab link says so to screen readers and gets the safe rel. */
    public function test_new_tab_link(): void
    {
        $html = Blade::render('<tedi:top-nav-item href="https://x" target="_blank">A</tedi:top-nav-item>');

        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
        $this->assertStringContainsString('<span class="sr-only">'.__('tedi::tedi.anchor.new-tab').'</span>', $html);

        $own = Blade::render('<tedi:top-nav-item href="https://x" target="_blank" rel="external">A</tedi:top-nav-item>');
        $this->assertStringContainsString('rel="external"', $own);
    }

    /** React-only `disabled`: a link loses href and gets aria-disabled; a button is disabled. */
    public function test_disabled_item(): void
    {
        $link = Blade::render('<tedi:top-nav-item href="/x" disabled>A</tedi:top-nav-item>');
        $this->assertStringContainsString('aria-disabled="true"', $link);
        $this->assertStringNotContainsString('href=', $link);

        $toggle = Blade::render('<tedi:top-nav-item key="a" disabled>A</tedi:top-nav-item>');
        $this->assertMatchesRegularExpression('/<button[^>]*\sdisabled/s', $toggle);
    }

    /** A consumer's x-on:click runs after the item's own handler instead of replacing it. */
    public function test_consumer_click_joins_the_items_own(): void
    {
        $html = Blade::render('<tedi:top-nav-item key="a" x-on:click="opened = true">A</tedi:top-nav-item>');

        $this->assertStringContainsString('x-on:click="toggleSubmenu(&#039;a&#039;); opened = true"', $html);
        $this->assertSame(1, substr_count($html, 'x-on:click='));
    }

    public function test_full_width_panel(): void
    {
        $html = Blade::render(
            '<tedi:top-nav panel-id="pea" max-width="lg"><tedi:top-nav-item key="a">A</tedi:top-nav-item>'
            .'<x-slot:submenu><tedi:top-nav-submenu for="a">panel</tedi:top-nav-submenu></x-slot:submenu> </tedi:top-nav>'
        );

        $this->assertHasClass('tedi-top-nav__submenu', $html, on: 'tedi-top-nav__submenu');
        $this->assertMissingClass('tedi-top-nav__submenu--inline', $html, on: 'tedi-top-nav__submenu');
        $this->assertHasClass('tedi-top-nav__submenu-inner', $html, on: 'tedi-top-nav__submenu-inner');
        $this->assertStringContainsString('id="pea-a"', $html);
        $this->assertStringContainsString("x-bind:aria-controls=\"isOpen('a') ? 'pea-a' : null\"", $html);
        $this->assertStringContainsString("x-show=\"isOpen('a')\"", $html);
        // The list and the panel's inner share the max width.
        $this->assertSame(2, substr_count($html, 'max-width: 62rem'));
        // The panel is a sibling of the bar inside the nav, not inside the item.
        $this->assertMatchesRegularExpression('/<\/ul>\s*<\/div>\s*<div\s+id="pea-a"/', $html);
    }

    public function test_content_width_panel_renders_inside_its_item(): void
    {
        $item = '<tedi:top-nav-item key="a"%s>A<x-slot:submenu>panel</x-slot:submenu> </tedi:top-nav-item>';

        $closed = Blade::render('<tedi:top-nav submenu-fit="content">'.sprintf($item, '').'</tedi:top-nav>');
        $this->assertHasClass('tedi-top-nav__submenu--inline', $closed, on: 'tedi-top-nav__submenu');
        $this->assertHasClass('tedi-top-nav__submenu-inner', $closed, on: 'tedi-top-nav__submenu-inner');
        $this->assertMissingClass('tedi-top-nav__submenu-inner--inline', $closed, on: 'tedi-top-nav__submenu-inner');
        // Upstream adds the item modifier only while its submenu is open.
        $this->assertMissingClass('tedi-top-nav__item--has-inline-submenu', $closed, on: 'tedi-top-nav__item');
        $this->assertStringContainsString("'tedi-top-nav__item--has-inline-submenu': isOpen(", html_entity_decode($closed, ENT_QUOTES));

        $open = Blade::render('<tedi:top-nav submenu-fit="content">'.sprintf($item, ' selected').'</tedi:top-nav>');
        $this->assertHasClass('tedi-top-nav__item--has-inline-submenu', $open, on: 'tedi-top-nav__item');
        $this->assertMatchesRegularExpression('/<li[^>]*tedi-top-nav__item--has-inline-submenu.*<\/button>\s*<div\s+id="top-nav-submenu-a"/s', $open);

        // The full fit leaves the item's own slot unrendered.
        $full = Blade::render('<tedi:top-nav>'.sprintf($item, ' selected').'</tedi:top-nav>');
        $this->assertStringNotContainsString('tedi-top-nav__submenu', $full);
    }

    public function test_group_with_and_without_title(): void
    {
        $titled = Blade::render('<tedi:top-nav-group title="Rühm" icon="folder">x</tedi:top-nav-group>');
        $this->assertMatchesRegularExpression('/^\s*<div class="tedi-top-nav__group">/', $titled);
        $this->assertMatchesRegularExpression('/<p class="tedi-top-nav__group-title" id="(tedi-top-nav-group-title-[^"]+)">/', $titled);
        preg_match('/id="(tedi-top-nav-group-title-[^"]+)"/', $titled, $id);
        $this->assertStringContainsString('aria-labelledby="'.$id[1].'"', $titled);
        $this->assertHasClass('tedi-top-nav__group-icon', $titled, on: 'tedi-top-nav__group-icon');
        // size 18 → --icon-03, as upstream's [size]="18".
        $this->assertStringContainsString('var(--icon-03)', $titled);

        $untitled = Blade::render('<tedi:top-nav-group icon="folder">x</tedi:top-nav-group>');
        $this->assertStringNotContainsString('tedi-top-nav__group-title', $untitled);
        $this->assertStringNotContainsString('tedi-top-nav__group-icon', $untitled);
        $this->assertStringNotContainsString('aria-labelledby', $untitled);
        $this->assertHasClass('tedi-top-nav__group-list', $untitled, on: 'tedi-top-nav__group-list');

        // React-only heading level.
        $heading = Blade::render('<tedi:top-nav-group title="Rühm" heading-level="h2">x</tedi:top-nav-group>');
        $this->assertStringContainsString('<h2 class="tedi-top-nav__group-title"', $heading);
    }

    public function test_subitem_link_and_button(): void
    {
        $link = Blade::render('<tedi:top-nav-subitem href="/x" selected>A</tedi:top-nav-subitem>');
        $this->assertHasClass('tedi-top-nav__subitem', $link, on: 'tedi-top-nav__subitem');
        $this->assertHasClass('tedi-top-nav__subitem-link--selected', $link, on: 'tedi-top-nav__subitem-link');
        $this->assertStringContainsString('aria-current="page"', $link);
        $this->assertStringContainsString('activateSubitem()', $link);

        $button = Blade::render('<tedi:top-nav-subitem selected>A</tedi:top-nav-subitem>');
        $this->assertMatchesRegularExpression('/<button\s[^>]*type="button"/', $button);
        $this->assertHasClass('tedi-top-nav__subitem-link--selected', $button, on: 'tedi-top-nav__subitem-link');
        $this->assertStringContainsString('aria-current="true"', $button);

        $newTab = Blade::render('<tedi:top-nav-subitem href="https://x" target="_blank">A</tedi:top-nav-subitem>');
        $this->assertStringContainsString('rel="noopener noreferrer"', $newTab);
        $this->assertStringContainsString(__('tedi::tedi.anchor.new-tab'), $newTab);
    }

    /** Angular 11 (and React 22) hide the separator from screen readers. */
    public function test_separator_is_hidden_from_screen_readers(): void
    {
        $html = Blade::render('<tedi:top-nav-separator />');

        $this->assertSame(
            '<li aria-hidden="true" class="tedi-top-nav__separator"><span class="tedi-top-nav__separator-line"></span></li>',
            trim($html)
        );
    }
}
