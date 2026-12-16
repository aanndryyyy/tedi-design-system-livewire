<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Class-string parity for the components ported from @tedi-design-system/react
 * (CONVENTIONS.md §13).
 *
 * The unions come from the React `export type` / prop declarations, and the
 * expected class strings from each component's `cn(styles[…])` call — which is
 * the authority here the same way `classes()` is for an Angular port.
 *
 * Two React-specific things get their own cases, because they are where a
 * React port goes wrong in a way an Angular port cannot:
 *
 *  - `styles[…]` returns undefined for a name the stylesheet does not define,
 *    so upstream silently drops it. `tedi-affix--sticky` is the live example.
 *  - React emits classes for rules that were never written
 *    (`tedi-multi-value-field`), which CONVENTIONS.md
 *    §4 says to drop. Those are pinned as absences so a future re-sync has to
 *    make the decision again deliberately.
 */
class ReactComponentsTest extends TestCase
{
    // =====================================================================
    // Content / Section
    // =====================================================================

    public function test_section_element_union(): void
    {
        foreach (['section', 'article', 'aside', 'div'] as $as) {
            $html = Blade::render('<tedi:section as="'.$as.'">x</tedi:section>');

            $this->assertStringContainsString('<'.$as.' ', $html);
            $this->assertHasClass('tedi-section', $html);
        }
    }

    // =====================================================================
    // Helpers / StretchContent
    // =====================================================================

    public function test_stretch_content_direction_union(): void
    {
        foreach (['both', 'horizontal', 'vertical'] as $direction) {
            $html = Blade::render('<tedi:stretch-content direction="'.$direction.'">x</tedi:stretch-content>');

            $this->assertHasClass('tedi-stretch-content--'.$direction, $html);
        }
    }

    /**
     * Upstream emits ONLY the directional modifier. A base class would be an
     * invention (CONVENTIONS.md §4), and the stylesheet defines no such rule.
     */
    public function test_stretch_content_emits_no_base_class(): void
    {
        $html = Blade::render('<tedi:stretch-content>x</tedi:stretch-content>');

        $this->assertMissingClass('tedi-stretch-content', $html);
        $this->assertHasClass('tedi-stretch-content--both', $html);
    }

    // =====================================================================
    // Helpers / Affix
    // =====================================================================

    /**
     * `styles['tedi-affix--sticky']` is undefined upstream, so cn() drops it.
     * The default position therefore emits the base class alone.
     */
    public function test_affix_sticky_emits_no_position_modifier(): void
    {
        $html = Blade::render('<tedi:affix>x</tedi:affix>');

        $this->assertHasClass('tedi-affix', $html);
        $this->assertMissingClass('tedi-affix--sticky', $html);
        $this->assertMissingClass('tedi-affix--fixed', $html);
    }

    /**
     * The `top` modifier is guarded by `position === 'fixed'` upstream; the
     * other three sides are not. This asymmetry is the component.
     */
    public function test_affix_top_modifier_is_fixed_mode_only(): void
    {
        $sticky = Blade::render('<tedi:affix :top="1">x</tedi:affix>');
        $this->assertMissingClass('tedi-affix--top-1', $sticky);

        $fixed = Blade::render('<tedi:affix position="fixed" :top="1">x</tedi:affix>');
        $this->assertHasClass('tedi-affix--top-1', $fixed);

        $stickyBottom = Blade::render('<tedi:affix :bottom="1">x</tedi:affix>');
        $this->assertHasClass('tedi-affix--bottom-1', $stickyBottom);
    }

    public function test_affix_offset_scale_including_the_decimal_spelling(): void
    {
        $expected = ['0' => '0', '0.5' => '0-5', '1' => '1', '1.5' => '1-5', '2' => '2', 'unset' => 'unset'];

        foreach ($expected as $value => $suffix) {
            foreach (['top', 'bottom', 'left', 'right'] as $side) {
                $html = Blade::render('<tedi:affix position="fixed" '.$side.'="'.$value.'">x</tedi:affix>');

                $this->assertHasClass('tedi-affix--'.$side.'-'.$suffix, $html);
            }
        }
    }

    /**
     * A value off the scale has no rule, so emitting it would be dead markup.
     */
    public function test_affix_rejects_an_offset_outside_the_scale(): void
    {
        $html = Blade::render('<tedi:affix position="fixed" :top="3">x</tedi:affix>');

        $this->assertMissingClass('tedi-affix--top-3', $html);
    }

    public function test_affix_writes_the_sticky_position_inline_and_fixed_mode_does_not(): void
    {
        $sticky = Blade::render('<tedi:affix :top="1.5">x</tedi:affix>');
        $this->assertStringContainsString('position: sticky', $sticky);
        $this->assertStringContainsString('top: 1.5rem', $sticky);

        $fixed = Blade::render('<tedi:affix position="fixed">x</tedi:affix>');
        $this->assertStringNotContainsString('position: sticky', $fixed);
        $this->assertStringNotContainsString('style=""', $fixed);
    }

    /** 20.x writes the offsets as px custom properties on the sticky box. */
    public function test_affix_sticky_exposes_its_offsets_as_custom_properties(): void
    {
        $sticky = Blade::render('<tedi:affix :top="1.5" :bottom="0.5">x</tedi:affix>');
        $this->assertStringContainsString('--tedi-affix-offset-top: 24px', $sticky);
        $this->assertStringContainsString('--tedi-affix-offset-bottom: 8px', $sticky);

        // A non-numeric offset ('unset', or bottom not set) counts as 0.
        $unset = Blade::render('<tedi:affix top="unset">x</tedi:affix>');
        $this->assertStringContainsString('--tedi-affix-offset-top: 0px', $unset);
        $this->assertStringContainsString('--tedi-affix-offset-bottom: 0px', $unset);

        $fixed = Blade::render('<tedi:affix position="fixed">x</tedi:affix>');
        $this->assertStringNotContainsString('--tedi-affix-offset', $fixed);
    }

    // =====================================================================
    // Helpers / ScrollVisibility
    // =====================================================================

    public function test_scroll_visibility_animation_direction_union(): void
    {
        foreach (['left', 'right', 'up', 'down', 'center'] as $direction) {
            $html = Blade::render('<tedi:scroll-visibility animation-direction="'.$direction.'">x</tedi:scroll-visibility>');

            $this->assertHasClass('tedi-scroll-visibility', $html);
            $this->assertHasClass('tedi-scroll-visibility--'.$direction, $html);
        }
    }

    /**
     * CONVENTIONS.md §8: the hidden state is a bound class, never a
     * server-rendered one — the static markup must be visible.
     */
    public function test_scroll_visibility_is_not_hidden_on_the_server(): void
    {
        $html = Blade::render('<tedi:scroll-visibility>x</tedi:scroll-visibility>');

        $this->assertMissingClass('tedi-scroll-visibility--hidden', $html);
        $this->assertStringContainsString('tediScrollVisibility(', $html);
    }

    // =====================================================================
    // Navigation / HashTrigger
    // =====================================================================

    public function test_hash_trigger_puts_the_id_on_the_root_and_wires_the_behaviour(): void
    {
        $html = Blade::render('<tedi:hash-trigger id="ptk-1">x</tedi:hash-trigger>');

        $this->assertStringContainsString('id="ptk-1"', $html);
        $this->assertStringContainsString('tediHashTrigger(', $html);
    }

    // =====================================================================
    // Layout / TopNav
    // =====================================================================

    public function test_top_nav_structure_and_landmark(): void
    {
        $html = Blade::render('<tedi:top-nav aria-label="Peamenüü"><tedi:top-nav-item href="/">A</tedi:top-nav-item></tedi:top-nav>');

        $this->assertHasClass('tedi-top-nav', $html);
        $this->assertHasClass('tedi-top-nav__bar', $html, on: 'tedi-top-nav__bar');
        $this->assertHasClass('tedi-top-nav__list', $html, on: 'tedi-top-nav__list');
        $this->assertStringContainsString('aria-label="Peamenüü"', $html);
    }

    /**
     * Upstream resolves a breakpoint NAME to that breakpoint's min-width, a
     * bare number to px, and 'none'/0 to no constraint at all.
     */
    public function test_top_nav_max_width_resolution(): void
    {
        $widths = ['sm' => '36rem', 'md' => '48rem', 'lg' => '62rem', 'xl' => '75rem', 'xxl' => '87.5rem'];

        foreach ($widths as $name => $length) {
            $this->assertStringContainsString('max-width: '.$length,
                Blade::render('<tedi:top-nav max-width="'.$name.'">x</tedi:top-nav>'));
        }

        $this->assertStringContainsString('max-width: 1440px',
            Blade::render('<tedi:top-nav :max-width="1440">x</tedi:top-nav>'));

        $this->assertStringContainsString('max-width: 90rem',
            Blade::render('<tedi:top-nav max-width="90rem">x</tedi:top-nav>'));

        $this->assertStringNotContainsString('max-width',
            Blade::render('<tedi:top-nav max-width="none">x</tedi:top-nav>'));
    }

    /**
     * `isToggle = !href && hasSubmenu` — the branch decides the element AND
     * the whole ARIA set.
     */
    public function test_top_nav_item_renders_a_link_or_a_toggle(): void
    {
        $link = Blade::render('<tedi:top-nav-item href="/x">A</tedi:top-nav-item>');
        $this->assertStringContainsString('<a', $link);
        $this->assertStringNotContainsString('aria-haspopup', $link);

        $toggle = Blade::render('<tedi:top-nav-item key="a">A</tedi:top-nav-item>');
        $this->assertStringContainsString('<button', $toggle);
        // Upstream 20.x dropped aria-haspopup: the panel is a disclosure.
        $this->assertStringNotContainsString('aria-haspopup', $toggle);
        $this->assertStringContainsString('aria-expanded="false"', $toggle);
        $this->assertStringContainsString('aria-controls="top-nav-submenu-a"', $toggle);
    }

    /**
     * An item with BOTH href and a submenu stays a link — upstream's `!href`.
     */
    public function test_top_nav_item_with_href_and_submenu_stays_a_link(): void
    {
        $html = Blade::render('<tedi:top-nav-item href="/x" key="a">A</tedi:top-nav-item>');

        $this->assertStringContainsString('<a', $html);
        $this->assertStringNotContainsString('aria-haspopup', $html);
        // …and still gets the chevron, because it has a submenu.
        $this->assertStringContainsString('keyboard_arrow_down', $html);
    }

    public function test_top_nav_item_active_and_disabled_states(): void
    {
        $active = Blade::render('<tedi:top-nav-item href="/x" is-active>A</tedi:top-nav-item>');
        $this->assertHasClass('tedi-top-nav__link--active', $active, on: 'tedi-top-nav__link');
        $this->assertStringContainsString('aria-current="page"', $active);

        $disabled = Blade::render('<tedi:top-nav-item href="/x" disabled>A</tedi:top-nav-item>');
        $this->assertStringContainsString('aria-disabled="true"', $disabled);
        $this->assertStringNotContainsString('href=', $disabled);

        $disabledToggle = Blade::render('<tedi:top-nav-item key="a" disabled>A</tedi:top-nav-item>');
        $this->assertStringContainsString('disabled', $disabledToggle);
    }

    public function test_top_nav_inline_submenu_only_renders_under_the_content_fit(): void
    {
        $content = Blade::render(
            '<tedi:top-nav submenu-fit="content"><tedi:top-nav-item key="a">A'
            .'<x-slot:submenu>panel</x-slot:submenu> </tedi:top-nav-item></tedi:top-nav>'
        );
        $this->assertHasClass('tedi-top-nav__item--has-inline-submenu', $content, on: 'tedi-top-nav__item');
        $this->assertHasClass('tedi-top-nav__submenu--inline', $content, on: 'tedi-top-nav__submenu');

        $full = Blade::render(
            '<tedi:top-nav><tedi:top-nav-item key="a">A'
            .'<x-slot:submenu>panel</x-slot:submenu> </tedi:top-nav-item></tedi:top-nav>'
        );
        $this->assertMissingClass('tedi-top-nav__item--has-inline-submenu', $full, on: 'tedi-top-nav__item');
    }

    /**
     * The panel is in the DOM with its real class list while closed
     * (CONVENTIONS.md §8) — x-show, never x-if.
     */
    public function test_top_nav_submenu_panel_exists_while_closed(): void
    {
        $html = Blade::render(
            '<tedi:top-nav><x-slot:submenu><tedi:top-nav-submenu for="a">panel</tedi:top-nav-submenu></x-slot:submenu> </tedi:top-nav>'
        );

        $this->assertHasClass('tedi-top-nav__submenu', $html, on: 'tedi-top-nav__submenu');
        $this->assertHasClass('tedi-top-nav__submenu-inner', $html, on: 'tedi-top-nav__submenu-inner');
        $this->assertStringContainsString('x-show="openKey === \'a\'"', $html);
        $this->assertStringContainsString('x-cloak', $html);
    }

    /**
     * The panel id and the trigger's aria-controls must be built the same way,
     * from the shared `panelId` prefix and the item's key.
     */
    public function test_top_nav_panel_id_matches_the_trigger_aria_controls(): void
    {
        $html = Blade::render(
            '<tedi:top-nav panel-id="peamenüü"><tedi:top-nav-item key="a">A</tedi:top-nav-item>'
            .'<x-slot:submenu><tedi:top-nav-submenu for="a">panel</tedi:top-nav-submenu></x-slot:submenu> </tedi:top-nav>'
        );

        $this->assertStringContainsString('aria-controls="peamenüü-a"', $html);
        $this->assertStringContainsString('id="peamenüü-a"', $html);
    }

    public function test_top_nav_group_omits_the_heading_and_its_icon_when_untitled(): void
    {
        $titled = Blade::render('<tedi:top-nav-group title="Rühm" icon="folder" heading-level="h2">x</tedi:top-nav-group>');
        $this->assertStringContainsString('<h2', $titled);
        $this->assertHasClass('tedi-top-nav__group-title', $titled, on: 'tedi-top-nav__group-title');
        $this->assertHasClass('tedi-top-nav__group-icon', $titled, on: 'tedi-top-nav__group-icon');

        $untitled = Blade::render('<tedi:top-nav-group icon="folder">x</tedi:top-nav-group>');
        $this->assertStringNotContainsString('tedi-top-nav__group-title', $untitled);
        $this->assertStringNotContainsString('tedi-top-nav__group-icon', $untitled);
        $this->assertHasClass('tedi-top-nav__group-list', $untitled, on: 'tedi-top-nav__group-list');
    }

    public function test_top_nav_subitem_active_state(): void
    {
        $html = Blade::render('<tedi:top-nav-subitem href="/x" is-active>A</tedi:top-nav-subitem>');

        $this->assertHasClass('tedi-top-nav__subitem', $html, on: 'tedi-top-nav__subitem');
        $this->assertHasClass('tedi-top-nav__subitem-link--active', $html, on: 'tedi-top-nav__subitem-link');
        $this->assertStringContainsString('aria-current="page"', $html);
    }

    /**
     * 20.x moved the separator role off the `<li>` onto the line span (#823),
     * so the list item keeps its list semantics.
     */
    public function test_top_nav_separator_role_sits_on_the_line_not_the_list_item(): void
    {
        $html = Blade::render('<tedi:top-nav-separator />');

        $this->assertHasClass('tedi-top-nav__separator', $html, on: 'tedi-top-nav__separator');
        $this->assertHasClass('tedi-top-nav__separator-line', $html, on: 'tedi-top-nav__separator-line');
        $this->assertMatchesRegularExpression('/<li class="tedi-top-nav__separator">/', $html);
        $this->assertMatchesRegularExpression(
            '/<span role="separator" aria-orientation="vertical" class="tedi-top-nav__separator-line"><\/span>/',
            $html
        );
        $this->assertStringNotContainsString('aria-hidden', $html);
    }

    // =====================================================================
    // Form / MultiValueField
    // =====================================================================

    public function test_multi_value_field_row_modifiers(): void
    {
        $stack = Blade::render('<tedi:multi-value-field :values="[\'a\']" />');
        $this->assertHasClass('tedi-multi-value-field__inner', $stack, on: 'tedi-multi-value-field__inner');
        $this->assertMissingClass('tedi-multi-value-field__inner--row', $stack, on: 'tedi-multi-value-field__inner');

        $row = Blade::render('<tedi:multi-value-field :values="[\'a\']" tags-direction="row" />');
        $this->assertHasClass('tedi-multi-value-field__inner--row', $row, on: 'tedi-multi-value-field__inner');
        $this->assertHasClass('tedi-multi-value-field__tags--row', $row, on: 'tedi-multi-value-field__tags');
    }

    /**
     * The overflow counter is driven by the explicit visible-count prop, since
     * upstream measures it with a ResizeObserver (CONVENTIONS.md §13.5).
     */
    public function test_multi_value_field_overflow_counter(): void
    {
        $measured = Blade::render('<tedi:multi-value-field :values="[\'a\',\'b\',\'c\']" tags-direction="row" :visible-count="2" />');
        $this->assertHasClass('tedi-multi-value-field__overflow-tag', $measured, on: 'tedi-multi-value-field__overflow-tag');
        $this->assertStringContainsString('+1', $measured);
        $this->assertStringContainsString('1 more', $measured);

        // Unmeasured: every tag renders and there is no counter — upstream's
        // pre-measurement paint.
        $unmeasured = Blade::render('<tedi:multi-value-field :values="[\'a\',\'b\',\'c\']" tags-direction="row" />');
        $this->assertStringNotContainsString('tedi-multi-value-field__overflow-tag', $unmeasured);

        // Stack mode never counts, even with a visible-count.
        $stack = Blade::render('<tedi:multi-value-field :values="[\'a\',\'b\',\'c\']" :visible-count="2" />');
        $this->assertStringNotContainsString('tedi-multi-value-field__overflow-tag', $stack);
    }

    public function test_multi_value_field_icon_renders_as_a_button_only_when_asked(): void
    {
        $div = Blade::render('<tedi:multi-value-field :values="[\'a\']" icon="expand_more" />');
        $this->assertMatchesRegularExpression('/<div class="tedi-multi-value-field__icon-wrapper"/', $div);

        $button = Blade::render('<tedi:multi-value-field :values="[\'a\']" icon="expand_more" icon-is-button :icon-button-attributes="[\'aria-expanded\' => \'false\']" />');
        $this->assertMatchesRegularExpression('/<button[^>]*class="tedi-multi-value-field__icon-wrapper"/', $button);
        $this->assertStringContainsString('aria-expanded="false"', $button);
    }

    /**
     * Upstream serialises to JSON, and to an EMPTY STRING — not "[]" — when
     * there are no values.
     */
    public function test_multi_value_field_hidden_input_serialisation(): void
    {
        $filled = Blade::render('<tedi:multi-value-field name="v" :values="[\'a\',\'b\']" />');
        $this->assertStringContainsString('value="[&quot;a&quot;,&quot;b&quot;]"', $filled);

        $empty = Blade::render('<tedi:multi-value-field name="v" :values="[]" />');
        $this->assertStringContainsString('value=""', $empty);

        $unnamed = Blade::render('<tedi:multi-value-field :values="[\'a\']" />');
        $this->assertStringNotContainsString('type="hidden"', $unnamed);
    }

    public function test_multi_value_field_right_area_only_renders_when_it_has_content(): void
    {
        $bare = Blade::render('<tedi:multi-value-field :values="[\'a\']" :is-clearable="false" />');
        $this->assertStringNotContainsString('tedi-multi-value-field__right-area', $bare);

        $clearable = Blade::render('<tedi:multi-value-field :values="[\'a\']" />');
        $this->assertHasClass('tedi-multi-value-field__right-area', $clearable, on: 'tedi-multi-value-field__right-area');

        // No values means nothing to clear, so no right area either.
        $empty = Blade::render('<tedi:multi-value-field :values="[]" />');
        $this->assertStringNotContainsString('tedi-multi-value-field__right-area', $empty);
    }

    /** CONVENTIONS.md §4 — the stylesheet has no rule for the bare root class. */
    public function test_multi_value_field_drops_the_unstyled_root_class(): void
    {
        $html = Blade::render('<tedi:multi-value-field :values="[\'a\']" />');

        $this->assertMissingClass('tedi-multi-value-field', $html);
        $this->assertStringNotContainsString('class=""', $html);
    }

    /**
     * 20.x's `--clear-on-interaction` rules key on `__clear-button`, so the
     * class is emitted now, and the modifier only when a clear control shows.
     */
    public function test_multi_value_field_show_clear_on_interaction(): void
    {
        $plain = Blade::render('<tedi:multi-value-field :values="[\'a\']" />');
        $this->assertHasClass('tedi-closing-button', $plain, on: 'tedi-multi-value-field__clear-button');
        $this->assertStringNotContainsString('tedi-multi-value-field--clear-on-interaction', $plain);

        $hover = Blade::render('<tedi:multi-value-field :values="[\'a\']" show-clear-on-interaction />');
        $this->assertHasClass('tedi-multi-value-field--clear-on-interaction', $hover, on: 'tedi-multi-value-field--clear-on-interaction');

        // showClear && showClearOnInteraction — no values, nothing to clear.
        $empty = Blade::render('<tedi:multi-value-field :values="[]" show-clear-on-interaction />');
        $this->assertStringNotContainsString('tedi-multi-value-field--clear-on-interaction', $empty);

        $disabled = Blade::render('<tedi:multi-value-field :values="[\'a\']" show-clear-on-interaction disabled />');
        $this->assertStringNotContainsString('tedi-multi-value-field--clear-on-interaction', $disabled);
    }

    /** labelProps.modifiers → core's text-* utilities on the label. */
    public function test_multi_value_field_label_modifiers(): void
    {
        $one = Blade::render('<tedi:multi-value-field label="Valik" label-modifiers="nowrap" />');
        $this->assertHasClass('text-nowrap', $one, on: 'tedi-label');

        $many = Blade::render('<tedi:multi-value-field label="Valik" :label-modifiers="[\'break-word\', \'uppercase\']" />');
        $this->assertHasClass('text-break-word', $many, on: 'tedi-label');
        $this->assertHasClass('text-uppercase', $many, on: 'tedi-label');
    }

    // =====================================================================
    // Form / DateTimeField
    // =====================================================================

    public function test_date_time_field_closed_renders_the_input_without_a_popup(): void
    {
        $html = Blade::render('<tedi:date-time-field display="01.01.2026 10:00" />');

        $this->assertHasClass('tedi-date-time-field__container', $html);
        $this->assertStringContainsString('tedi-date-time-field__textfield', $html);
        $this->assertStringNotContainsString('tedi-date-time-field__popup', $html);
    }

    public function test_date_time_field_side_by_side_layout(): void
    {
        $html = Blade::render('<tedi:date-time-field :open="true" />');

        $this->assertStringContainsString('tedi-date-time-field__popup', $html);
        $this->assertStringContainsString('tedi-date-time-field__split"', $html);
        $this->assertStringContainsString('tedi-date-time-field__split-separator', $html);
        $this->assertStringContainsString('tedi-date-time-field__calendar--split', $html);
        $this->assertStringContainsString('tedi-date-time-field__split-time-body', $html);
    }

    public function test_date_time_field_range_layout_renders_two_time_pickers(): void
    {
        $html = Blade::render('<tedi:date-time-field mode="range" :open="true" />');

        $this->assertStringContainsString('tedi-date-time-field__range"', $html);
        $this->assertStringContainsString('tedi-date-time-field__range-separator', $html);
        $this->assertSame(2, substr_count($html, 'tedi-date-time-field__range-time"'));
        $this->assertStringNotContainsString('tedi-date-time-field__split"', $html);
    }

    public function test_date_time_field_multi_step_date_and_time_steps(): void
    {
        $date = Blade::render('<tedi:date-time-field layout="multi-step" :open="true" />');
        $this->assertStringContainsString('tedi-date-time-field__select-time-wrapper', $date);
        $this->assertStringContainsString('Select time', $date);
        $this->assertStringNotContainsString('tedi-date-time-field__time-step', $date);

        $time = Blade::render('<tedi:date-time-field layout="multi-step" step="time" value="2026-01-01 10:00" :open="true" />');
        $this->assertStringContainsString('tedi-date-time-field__time-step', $time);
        $this->assertStringContainsString('tedi-date-time-field__time-header', $time);
        $this->assertStringContainsString('01.01.2026', $time);
        $this->assertStringContainsString('Back', $time);
    }

    /**
     * isWheelMode: no availableTimes means the scrolling wheel, which is the
     * only case where the --wheel modifier is emitted.
     */
    public function test_date_time_field_wheel_modifier_tracks_available_times(): void
    {
        $wheel = Blade::render('<tedi:date-time-field :open="true" />');
        $this->assertStringContainsString('tedi-date-time-field__time-picker--wheel', $wheel);

        $slots = Blade::render('<tedi:date-time-field :open="true" :available-times="[\'09:00\']" />');
        $this->assertStringNotContainsString('tedi-date-time-field__time-picker--wheel', $slots);
    }

    public function test_date_time_field_disabled_never_opens_the_popup(): void
    {
        $html = Blade::render('<tedi:date-time-field :open="true" disabled />');

        $this->assertStringNotContainsString('tedi-date-time-field__popup', $html);
    }

    /**
     * Upstream's TextField always draws a border; here that is the date-field
     * surface shell around the date-input — exactly one surface, standalone or
     * wrapped, and none of its own under a form-field box (an `icon`).
     */
    public function test_date_time_field_paints_exactly_one_surface(): void
    {
        $count = function (string $html): int {
            preg_match_all('/(?<![-:.\w])class="([^"]*)"/', $html, $m);

            return count(array_filter($m[1], fn ($c) => in_array('tedi-field-surface', preg_split('/\s+/', trim($c)), true)));
        };

        $html = Blade::render('<tedi:date-time-field display="01.01.2026 10:00" />');
        $this->assertSame(1, $count($html));
        $this->assertHasClass('tedi-field-surface', $html, on: 'tedi-date-field');

        $html = Blade::render('<tedi:form-field :invalid="true"><tedi:date-time-field display="01.01.2026 10:00" /></tedi:form-field>');
        $this->assertSame(1, $count($html));
        $this->assertHasClass('tedi-field-surface--invalid', $html, on: 'tedi-date-field');
        $this->assertSame(1, substr_count($html, '__clear"') + substr_count($html, '__clear '));

        $html = Blade::render('<tedi:form-field icon="info"><tedi:date-time-field display="01.01.2026 10:00" /></tedi:form-field>');
        $this->assertSame(1, $count($html));
        $this->assertSame(['tedi-date-field'], $this->classesOf($html, 'tedi-date-field'));
    }

    /** React 20.1: `clearable` (default true) gates the clear button. */
    public function test_date_time_field_clearable(): void
    {
        $html = Blade::render('<tedi:date-time-field display="01.01.2026 10:00" />');
        $this->assertStringContainsString('tedi-date-input__clear', $html);

        $html = Blade::render('<tedi:date-time-field display="01.01.2026 10:00" :clearable="false" />');
        $this->assertStringNotContainsString('tedi-date-input__clear', $html);
    }

    /**
     * React 20.1 moved the popup ARIA off the container and the input onto the
     * calendar icon button, with aria-controls naming the open popup.
     */
    public function test_date_time_field_popup_aria_lives_on_the_icon_button(): void
    {
        $closed = Blade::render('<tedi:date-time-field input-id="dtf" />');
        preg_match('/<button[^>]*tedi-date-input__icon[^>]*>/s', $closed, $button);
        $this->assertStringContainsString('aria-haspopup="dialog"', $button[0]);
        $this->assertStringContainsString('aria-expanded="false"', $button[0]);
        $this->assertStringNotContainsString('aria-controls', $button[0]);
        $this->assertSame(1, substr_count($closed, 'aria-haspopup'));
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*aria-expanded/s', $closed);

        $open = Blade::render('<tedi:date-time-field input-id="dtf" :open="true" />');
        preg_match('/<button[^>]*tedi-date-input__icon[^>]*>/s', $open, $button);
        $this->assertStringContainsString('aria-expanded="true"', $button[0]);
        $this->assertStringContainsString('aria-controls="dtf-popup"', $button[0]);
        $this->assertMatchesRegularExpression('/<div class="tedi-date-time-field__popup" id="dtf-popup" role="dialog"\s/', $open);
    }

    // =====================================================================
    // Community / Card / CardNotification
    // =====================================================================

    /**
     * React: `<CardContent className="card__notification-content">` around
     * `<Alert className={cn('card__notification', className)} {...rest}>`.
     * The community CardContent's own `card__content` and background class
     * have no vendored rule and are dropped (CONVENTIONS.md §4).
     */
    public function test_community_card_notification_wrapper_and_alert_classes(): void
    {
        $html = Blade::render('<tedi:community-card-notification class="extra">x</tedi:community-card-notification>');

        $this->assertSame(['card__notification-content'], $this->classesOf($html, 'card__notification-content'));
        $this->assertSame(
            ['tedi-alert', 'tedi-alert--info', 'tedi-alert--size-default', 'card__notification', 'extra'],
            $this->classesOf($html, 'tedi-alert'),
        );
        $this->assertMissingClass('card__content', $html, 'card__notification-content');
        $this->assertStringNotContainsString('data-name', $html);
        $this->assertStringNotContainsString('tedi-alert--no-side-borders', $html);
    }

    public function test_community_card_notification_padding_shapes(): void
    {
        $vars = fn (string $html) => preg_match('/class="card__notification-content" style="([^"]*)"/', $html, $m) ? $m[1] : '';

        $this->assertSame(
            '--card-content-padding-top: 1.5rem; --card-content-padding-right: 1.5rem; --card-content-padding-bottom: 1.5rem; --card-content-padding-left: 1.5rem',
            $vars(Blade::render('<tedi:community-card-notification :padding="1.5">x</tedi:community-card-notification>')),
        );
        $this->assertSame(
            '--card-content-padding-top: 0.5rem; --card-content-padding-right: 2rem; --card-content-padding-bottom: 0.5rem; --card-content-padding-left: 2rem',
            $vars(Blade::render('<tedi:community-card-notification :padding="[\'vertical\' => 0.5, \'horizontal\' => 2]">x</tedi:community-card-notification>')),
        );
        $this->assertSame(
            '--card-content-padding-top: 0rem; --card-content-padding-right: 0.75rem; --card-content-padding-bottom: 1rem; --card-content-padding-left: 3rem',
            $vars(Blade::render('<tedi:community-card-notification :padding="[\'top\' => 0, \'right\' => 0.75, \'bottom\' => 1, \'left\' => 3]">x</tedi:community-card-notification>')),
        );
    }

    /** AlertProps are spread onto the Alert, as upstream does with `...rest`. */
    public function test_community_card_notification_forwards_alert_props_and_action_slot(): void
    {
        $html = Blade::render(
            '<tedi:community-card-notification type="danger" title="Viga" icon="error" role="status" show-close>'
            .'<x-slot:action><button>Do</button></x-slot:action> '
            .'x'
            .'</tedi:community-card-notification>'
        );

        $this->assertHasClass('tedi-alert--danger', $html, 'tedi-alert');
        $this->assertHasClass('card__notification', $html, 'tedi-alert');
        $this->assertStringContainsString('role="status"', $html);
        $this->assertMatchesRegularExpression('/<h2 class="tedi-alert__title" id="[^"]+">Viga<\/h2>/', $html);
        $this->assertMatchesRegularExpression('/class="tedi-alert__action">\s*<button>Do<\/button>/', $html);
        $this->assertStringContainsString('tedi-alert__close', $html);
        $this->assertStringNotContainsString('type="danger"', $html);
        $this->assertStringNotContainsString('padding=', $html);
    }

    public function test_community_card_notification_default_role_is_alert(): void
    {
        $html = Blade::render('<tedi:community-card-notification>x</tedi:community-card-notification>');

        $this->assertMatchesRegularExpression('/<div class="tedi-alert__body"\s+role="alert"\s*>/', $html);
    }
}
