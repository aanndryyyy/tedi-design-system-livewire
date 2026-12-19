<?php

namespace Tedi\Livewire\Tests;

use Illuminate\Support\Facades\Blade;

/**
 * Laravel gotcha guarded here: `@aware` reads the parent's *attribute bag*,
 * which contains only what the consumer explicitly passed. A `@props` default on
 * the parent that the consumer omitted does NOT reach the child.
 *
 * The convention that keeps this safe (CONVENTIONS.md §3) is that the child's
 * `@aware` fallback must equal the parent's `@props` default, so both paths
 * agree. These tests pin that agreement for every parent/child pair.
 */
class AwareTest extends TestCase
{
    /** Matches the bare `disabled` attribute without also matching `aria-disabled`. */
    private const DISABLED_ATTR = '/\sdisabled[\s\/>]/';

    public function test_explicit_parent_attribute_reaches_the_child(): void
    {
        $html = Blade::render(
            '<tedi:radio-card-group :grouped="true">'
            .'<tedi:radio-card name="g" value="a">A</tedi:radio-card>'
            .'</tedi:radio-card-group>'
        );

        $this->assertHasClass('tedi-radio-card-group--grouped', $html, 'tedi-radio-card-group');
        $this->assertHasClass('tedi-radio-card--grouped', $html, 'tedi-radio-card');
    }

    public function test_child_fallback_matches_parent_default_when_omitted(): void
    {
        $html = Blade::render(
            '<tedi:radio-card-group>'
            .'<tedi:radio-card name="g" value="a">A</tedi:radio-card>'
            .'</tedi:radio-card-group>'
        );

        // Parent default is grouped=false, so neither element gets the modifier.
        $this->assertMissingClass('tedi-radio-card-group--grouped', $html, 'tedi-radio-card-group');
        $this->assertMissingClass('tedi-radio-card--grouped', $html, 'tedi-radio-card');
    }

    public function test_child_renders_standalone_without_a_parent(): void
    {
        $html = Blade::render('<tedi:radio-card name="g" value="a">A</tedi:radio-card>');

        $this->assertHasClass('tedi-radio-card', $html, 'tedi-radio-card');
        $this->assertMissingClass('tedi-radio-card--grouped', $html, 'tedi-radio-card');
    }

    // -- radio-card-group -> radio-card @aware(['bordered']) ----------------

    public function test_radio_card_reads_explicit_group_bordered(): void
    {
        $html = Blade::render(
            '<tedi:radio-card-group :bordered="true">'
            .'<tedi:radio-card name="g" value="a">A</tedi:radio-card>'
            .'</tedi:radio-card-group>'
        );

        $this->assertHasClass('tedi-radio-card--bordered', $html, 'tedi-radio-card');
    }

    public function test_radio_card_bordered_fallback_matches_group_default_when_omitted(): void
    {
        // radio-card-group's own default is bordered=false, matching the card's
        // @aware fallback, so an omitted and an explicit false render alike.
        foreach (['<tedi:radio-card-group>', '<tedi:radio-card-group :bordered="false">'] as $open) {
            $html = Blade::render($open.'<tedi:radio-card name="g" value="a">A</tedi:radio-card></tedi:radio-card-group>');

            $this->assertMissingClass('tedi-radio-card--bordered', $html, 'tedi-radio-card');
        }
    }

    // -- tabs.trigger / tabs.content @aware(['value', 'defaultValue']) ------

    public function test_tabs_trigger_reads_default_value_through_the_intermediate_list(): void
    {
        // tabs > tabs.list > tabs.trigger — two levels up, proving @aware
        // walks the whole ancestor stack, not just the direct parent.
        $html = Blade::render(
            '<tedi:tabs default-value="a">'
            .'<tedi:tabs.list>'
            .'<tedi:tabs.trigger id="a">A</tedi:tabs.trigger>'
            .'</tedi:tabs.list>'
            .'</tedi:tabs>'
        );

        $this->assertHasClass('tedi-tabs-trigger--selected', $html, 'tedi-tabs-trigger');
    }

    public function test_tabs_child_fallback_matches_root_default_when_value_omitted(): void
    {
        // Root default is defaultValue='', so a trigger for any non-empty id
        // must not be selected.
        $html = Blade::render(
            '<tedi:tabs>'
            .'<tedi:tabs.trigger id="a">A</tedi:tabs.trigger>'
            .'</tedi:tabs>'
        );

        $this->assertMissingClass('tedi-tabs-trigger--selected', $html, 'tedi-tabs-trigger');
    }

    public function test_tabs_content_renders_standalone_without_a_parent(): void
    {
        $html = Blade::render('<tedi:tabs.content id="a">A</tedi:tabs.content>');

        $this->assertHasClass('tedi-tabs-content', $html, 'tedi-tabs-content');
        $this->assertStringContainsString('hidden', $html);
    }

    // -- card-content @aware(['backgroundColor', 'background', 'padding']); card-header/card-icon @aware(['padding']) --

    public function test_card_content_reads_explicit_card_background_and_padding(): void
    {
        $html = Blade::render(
            '<tedi:card background="secondary" :padding="2">'
            .'<tedi:card-content>x</tedi:card-content>'
            .'</tedi:card>'
        );

        $this->assertHasClass('tedi-card-content--background--secondary', $html, 'tedi-card-content');
        $this->assertStringContainsString('--card-content-padding-top: 2rem', $html);
    }

    public function test_card_content_fallback_matches_card_default_when_omitted(): void
    {
        // Card's own background/padding defaults are both null, matching
        // card-content's @aware fallback, so card-content lands on its own
        // default (primary / 1rem) either way.
        $html = Blade::render('<tedi:card><tedi:card-content>x</tedi:card-content></tedi:card>');

        $this->assertHasClass('tedi-card-content--background--primary', $html, 'tedi-card-content');
        $this->assertStringContainsString('--card-content-padding-top: 1rem', $html);
    }

    public function test_card_header_only_aware_of_padding_never_background(): void
    {
        $html = Blade::render(
            '<tedi:card background="secondary" :padding="2">'
            .'<tedi:card-header>x</tedi:card-header>'
            .'</tedi:card>'
        );

        $this->assertHasClass('tedi-card-header--background--brand-primary', $html, 'tedi-card-header');
        $this->assertMissingClass('tedi-card-header--background--secondary', $html, 'tedi-card-header');
        $this->assertStringContainsString('--card-content-padding-top: 2rem', $html);
    }

    public function test_card_icon_reads_padding_but_derives_background_from_own_type(): void
    {
        $html = Blade::render(
            '<tedi:card background="brand-secondary" :padding="2">'
            .'<tedi:card-icon>x</tedi:card-icon>'
            .'</tedi:card>'
        );

        // type=default -> 'secondary' background regardless of the card's background.
        $this->assertHasClass('tedi-card-icon--background--secondary', $html, 'tedi-card-icon');
        $this->assertMissingClass('tedi-card-icon--background--brand-secondary', $html, 'tedi-card-icon');
        $this->assertStringContainsString('--card-content-padding-top: 2rem', $html);
    }

    public function test_card_children_render_standalone_without_a_card(): void
    {
        $content = Blade::render('<tedi:card-content>x</tedi:card-content>');
        $this->assertHasClass('tedi-card-content--background--primary', $content, 'tedi-card-content');

        $header = Blade::render('<tedi:card-header>x</tedi:card-header>');
        $this->assertHasClass('tedi-card-header--background--brand-primary', $header, 'tedi-card-header');

        $icon = Blade::render('<tedi:card-icon>x</tedi:card-icon>');
        $this->assertHasClass('tedi-card-icon--background--secondary', $icon, 'tedi-card-icon');
    }

    // -- community-card-notification @aware(['padding']) ----------------------

    public function test_community_card_notification_reads_explicit_card_padding(): void
    {
        $html = Blade::render(
            '<tedi:card :padding="0.75">'
            .'<tedi:community-card-notification>x</tedi:community-card-notification>'
            .'</tedi:card>'
        );

        $this->assertStringContainsString('--card-content-padding-top: 0.75rem', $html);
    }

    public function test_community_card_notification_fallback_matches_card_default_when_omitted(): void
    {
        // Card's padding default is null, matching the @aware fallback, so the
        // notification lands on its own default (1rem) inside a card or not.
        $inCard = Blade::render('<tedi:card><tedi:community-card-notification>x</tedi:community-card-notification></tedi:card>');
        $standalone = Blade::render('<tedi:community-card-notification>x</tedi:community-card-notification>');

        $this->assertStringContainsString('--card-content-padding-top: 1rem', $inCard);
        $this->assertStringContainsString('--card-content-padding-top: 1rem', $standalone);
    }

    public function test_community_card_notification_own_padding_beats_the_card(): void
    {
        $html = Blade::render(
            '<tedi:card :padding="2">'
            .'<tedi:community-card-notification :padding="0.5">x</tedi:community-card-notification>'
            .'</tedi:card>'
        );

        $this->assertStringContainsString('--card-content-padding-left: 0.5rem', $html);
        $this->assertStringNotContainsString('--card-content-padding-left: 2rem', $html);
    }

    // -- accordion-item @aware(['defaultExpanded']) --------------------------

    public function test_accordion_item_reads_explicit_group_default_expanded(): void
    {
        $html = Blade::render(
            '<tedi:accordion default-expanded>'
            .'<tedi:accordion-item>x</tedi:accordion-item>'
            .'</tedi:accordion>'
        );

        $this->assertStringContainsString('expanded: true', $html);
    }

    public function test_accordion_item_fallback_matches_accordion_default_when_omitted(): void
    {
        // Accordion's own defaultExpanded default is null, matching the
        // item's @aware fallback, so the item lands on its own default (false).
        $html = Blade::render(
            '<tedi:accordion>'
            .'<tedi:accordion-item>x</tedi:accordion-item>'
            .'</tedi:accordion>'
        );

        $this->assertStringContainsString('expanded: false', $html);
    }

    public function test_accordion_item_renders_standalone_without_an_accordion(): void
    {
        $html = Blade::render('<tedi:accordion-item>x</tedi:accordion-item>');

        $this->assertHasClass('tedi-accordion__item', $html, 'tedi-accordion__item');
        $this->assertStringContainsString('expanded: false', $html);
    }

    // -- accordion-item-header/content @aware(['itemId', 'disabled', 'showIconCard']) --

    public function test_accordion_item_header_and_content_read_explicit_item_attributes(): void
    {
        $html = Blade::render(
            '<tedi:accordion-item item-id="terms" disabled show-icon-card>'
            .'<tedi:accordion-item-header><x-slot:title>t</x-slot:title></tedi:accordion-item-header>'
            .'<tedi:accordion-item-content>c</tedi:accordion-item-content>'
            .'</tedi:accordion-item>'
        );

        $this->assertHasClass('tedi-accordion-item-header--disabled', $html, 'tedi-accordion-item-header');
        $this->assertHasClass('tedi-accordion-item-header--with-icon-card', $html, 'tedi-accordion-item-header');
        $this->assertHasClass('tedi-accordion-item-content--with-icon-card', $html, 'tedi-accordion-item-content');
        $this->assertStringContainsString('id="terms-header"', $html);
        $this->assertStringContainsString('id="terms-content"', $html);
    }

    public function test_accordion_item_header_and_content_fallback_match_item_defaults_when_omitted(): void
    {
        // Item's own itemId/disabled/showIconCard defaults are null/false/false,
        // matching the header/content @aware fallbacks.
        $html = Blade::render(
            '<tedi:accordion-item>'
            .'<tedi:accordion-item-header><x-slot:title>t</x-slot:title></tedi:accordion-item-header>'
            .'<tedi:accordion-item-content>c</tedi:accordion-item-content>'
            .'</tedi:accordion-item>'
        );

        $this->assertMissingClass('tedi-accordion-item-header--disabled', $html, 'tedi-accordion-item-header');
        $this->assertMissingClass('tedi-accordion-item-header--with-icon-card', $html, 'tedi-accordion-item-header');
        $this->assertMissingClass('tedi-accordion-item-content--with-icon-card', $html, 'tedi-accordion-item-content');
    }

    public function test_accordion_item_header_and_content_render_standalone_without_an_item(): void
    {
        $header = Blade::render('<tedi:accordion-item-header><x-slot:title>t</x-slot:title></tedi:accordion-item-header>');
        $this->assertHasClass('tedi-accordion-item-header', $header, 'tedi-accordion-item-header');

        $content = Blade::render('<tedi:accordion-item-content>c</tedi:accordion-item-content>');
        $this->assertHasClass('tedi-accordion-item-content', $content, 'tedi-accordion-item-content');
    }

    // -- carousel-slide @aware(['slidesPerView', 'gap']) ---------------------

    public function test_carousel_slide_reads_explicit_slides_per_view_and_gap(): void
    {
        $html = Blade::render(
            '<tedi:carousel-content :slides-per-view="2" :gap="8">'
            .'<tedi:carousel-slide>x</tedi:carousel-slide>'
            .'</tedi:carousel-content>'
        );

        $this->assertStringContainsString('flex: 0 0 calc((100% - 8px) / 2)', $html);
    }

    public function test_carousel_slide_fallback_matches_content_default_when_omitted(): void
    {
        // carousel-content's own slidesPerView/gap defaults (1 / 16) match
        // carousel-slide's @aware fallback.
        $html = Blade::render(
            '<tedi:carousel-content>'
            .'<tedi:carousel-slide>x</tedi:carousel-slide>'
            .'</tedi:carousel-content>'
        );

        $this->assertStringContainsString('flex: 0 0 100%', $html);
    }

    public function test_carousel_slide_renders_standalone_without_carousel_content(): void
    {
        $html = Blade::render('<tedi:carousel-slide>x</tedi:carousel-slide>');

        $this->assertHasClass('tedi-carousel__slide', $html, 'tedi-carousel__slide');
        $this->assertStringContainsString('flex: 0 0 100%', $html);
    }

    // -- checkbox-group -> checkbox @aware(['disabled']) ---------------------

    public function test_checkbox_reads_explicit_group_disabled(): void
    {
        $html = Blade::render(
            '<tedi:checkbox-group :disabled="true">'
            .'<tedi:checkbox value="a" />'
            .'</tedi:checkbox-group>'
        );

        // Blade's @disabled emits the bare attribute, and `disabled` is a
        // substring of `aria-disabled`, so match it as a whole attribute.
        $this->assertMatchesRegularExpression(self::DISABLED_ATTR, $html);
    }

    public function test_checkbox_fallback_matches_group_default_when_disabled_omitted(): void
    {
        // checkbox-group's own default is disabled=false, matching the
        // checkbox's @aware fallback.
        $html = Blade::render(
            '<tedi:checkbox-group>'
            .'<tedi:checkbox value="a" />'
            .'</tedi:checkbox-group>'
        );

        $this->assertDoesNotMatchRegularExpression(self::DISABLED_ATTR, $html);
    }

    public function test_checkbox_renders_standalone_without_a_group(): void
    {
        $html = Blade::render('<tedi:checkbox value="a" />');

        $this->assertStringContainsString('tedi-checkbox', $html);
        $this->assertDoesNotMatchRegularExpression(self::DISABLED_ATTR, $html);
    }

    public function test_checkbox_own_disabled_wins_over_an_enabled_group(): void
    {
        $html = Blade::render(
            '<tedi:checkbox-group>'
            .'<tedi:checkbox value="a" :disabled="true" />'
            .'</tedi:checkbox-group>'
        );

        $this->assertMatchesRegularExpression(self::DISABLED_ATTR, $html);
    }

    // -- radio-group -> radio @aware(['disabled', 'name']) -------------------

    public function test_radio_reads_explicit_group_disabled_and_name(): void
    {
        $html = Blade::render(
            '<tedi:radio-group name="g" :disabled="true">'
            .'<tedi:radio value="a" />'
            .'</tedi:radio-group>'
        );

        $this->assertMatchesRegularExpression(self::DISABLED_ATTR, $html);
        $this->assertStringContainsString('name="g"', $html);
    }

    public function test_radio_fallback_matches_group_defaults_when_omitted(): void
    {
        // radio-group's own defaults are disabled=false / name=null, matching
        // the radio's @aware fallbacks. Angular's auto-generated group name
        // deliberately does not cross the @aware boundary.
        $html = Blade::render(
            '<tedi:radio-group>'
            .'<tedi:radio value="a" />'
            .'</tedi:radio-group>'
        );

        $this->assertDoesNotMatchRegularExpression(self::DISABLED_ATTR, $html);
        $this->assertStringNotContainsString('name=', $html);
    }

    public function test_radio_renders_standalone_without_a_group(): void
    {
        $html = Blade::render('<tedi:radio value="a" />');

        $this->assertStringContainsString('tedi-radio', $html);
        $this->assertDoesNotMatchRegularExpression(self::DISABLED_ATTR, $html);
        $this->assertStringNotContainsString('name=', $html);
    }

    public function test_radio_own_name_wins_over_the_group_name(): void
    {
        $html = Blade::render(
            '<tedi:radio-group name="g">'
            .'<tedi:radio value="a" name="own" />'
            .'</tedi:radio-group>'
        );

        $this->assertStringContainsString('name="own"', $html);
        $this->assertStringNotContainsString('name="g"', $html);
    }

    // -- tooltip / tooltip-trigger @aware(['openWith']) ---------------------

    private const TOOLTIP = '<tedi:tooltip%s>'
        .'<tedi:tooltip-trigger>x</tedi:tooltip-trigger>'
        .'<tedi:tooltip-content>c</tedi:tooltip-content>'
        .'</tedi:tooltip>';

    /**
     * The trigger emits no base class — Angular's host has none — so
     * `classesOf()`'s class-token scoping has nothing to key on. Slice the
     * element out and assert against that instead, which keeps the assertion
     * exact-token rather than falling back to a substring match (§10).
     */
    private function triggerTag(string $html): string
    {
        preg_match('/<tedi-tooltip-trigger\b[^>]*>/s', $html, $m);

        return $m[0] ?? '';
    }

    public function test_tooltip_open_with_reaches_the_trigger(): void
    {
        $html = Blade::render(sprintf(self::TOOLTIP, ' open-with="click"'));

        // Angular adds --clickable only for openWith === 'click'.
        $this->assertHasClass('tedi-tooltip-trigger--clickable', $this->triggerTag($html));
    }

    public function test_tooltip_trigger_fallback_matches_parent_default_when_omitted(): void
    {
        $omitted = Blade::render(sprintf(self::TOOLTIP, ''));
        $explicit = Blade::render(sprintf(self::TOOLTIP, ' open-with="both"'));

        $this->assertMissingClass('tedi-tooltip-trigger--clickable', $this->triggerTag($omitted));
        $this->assertSame($explicit, $omitted,
            'Omitting open-with must render identically to passing its default.');
    }

    public function test_tooltip_trigger_renders_standalone_without_a_parent(): void
    {
        $html = Blade::render('<tedi:tooltip-trigger>x</tedi:tooltip-trigger>');

        $this->assertStringContainsString('<tedi-tooltip-trigger', $html);
        $this->assertMissingClass('tedi-tooltip-trigger--clickable', $this->triggerTag($html));
    }

    // -- popover / popover-trigger + popover-content @aware(['containerId']) --

    private const POPOVER = '<tedi:popover%s>'
        .'<x-slot:trigger><tedi:popover-trigger>t</tedi:popover-trigger></x-slot:trigger> '
        .'<tedi:popover-content title="T">c</tedi:popover-content>'
        .'</tedi:popover>';

    public function test_popover_container_id_reaches_trigger_and_content(): void
    {
        $html = Blade::render(sprintf(self::POPOVER, ' container-id="p1"'));

        $this->assertStringContainsString('id="p1_trigger"', $html);
        $this->assertStringContainsString('id="p1_title"', $html);
    }

    public function test_popover_children_fall_back_to_the_parent_default_when_omitted(): void
    {
        $html = Blade::render(sprintf(self::POPOVER, ''));

        // Default is null: rather than dangle a reference to an id that the
        // trigger never received, both attributes are omitted entirely.
        $this->assertStringNotContainsString('_trigger"', $html);
        $this->assertStringNotContainsString('aria-labelledby', $html);
    }

    public function test_popover_children_render_standalone_without_a_parent(): void
    {
        $trigger = Blade::render('<tedi:popover-trigger>t</tedi:popover-trigger>');
        $content = Blade::render('<tedi:popover-content title="T">c</tedi:popover-content>');

        $this->assertStringContainsString('tedi-popover-trigger', $trigger);
        $this->assertHasClass('tedi-popover-content', $content, 'tedi-popover-content');
    }

    // -- popover -> popover-trigger / popover-content @aware(['openWith']) ----

    public function test_popover_open_with_reaches_trigger_and_content(): void
    {
        $html = Blade::render(sprintf(self::POPOVER, ' open-with="hover"'));

        $this->assertStringContainsString('x-on:focusin="focusOpen()"', $html);
        $this->assertStringContainsString('x-on:focusin="cancelHide()"', $html);
    }

    public function test_popover_open_with_fallback_matches_parent_default(): void
    {
        // The parent default is 'click', so omitted and explicit render the same.
        $this->assertSame(
            Blade::render(sprintf(self::POPOVER, ' container-id="p2"')),
            Blade::render(sprintf(self::POPOVER, ' container-id="p2" open-with="click"')),
        );
        $this->assertStringContainsString('x-on:click="toggle()"', Blade::render('<tedi:popover-trigger>t</tedi:popover-trigger>'));
    }

    // -- modal / modal-header @aware(['size']) ------------------------------

    private const MODAL = '<tedi:modal%s><tedi:modal-header><h3>H</h3></tedi:modal-header></tedi:modal>';

    public function test_modal_size_reaches_the_header_close_button(): void
    {
        $html = Blade::render(sprintf(self::MODAL, ' size="small"'));

        // A small modal shrinks its close button without the consumer saying so.
        $this->assertHasClass('tedi-closing-button--small', $html, 'tedi-closing-button');
    }

    public function test_modal_header_fallback_matches_parent_default_when_omitted(): void
    {
        $omitted = Blade::render(sprintf(self::MODAL, ''));
        $explicit = Blade::render(sprintf(self::MODAL, ' size="default"'));

        $this->assertMissingClass('tedi-closing-button--small', $omitted, 'tedi-closing-button');
        $this->assertSame($explicit, $omitted,
            'Omitting size must render identically to passing its default.');
    }

    public function test_modal_header_renders_standalone_without_a_parent(): void
    {
        $html = Blade::render('<tedi:modal-header><h3>H</h3></tedi:modal-header>');

        $this->assertHasClass('tedi-modal-header', $html, 'tedi-modal-header');
        $this->assertMissingClass('tedi-closing-button--small', $html, 'tedi-closing-button');
    }

    // -- dropdown @aware(['containerId']) + content/item @aware(['dropdownRole']) --

    private const DROPDOWN = '<tedi:dropdown%s>'
        .'<tedi:dropdown-trigger><button>b</button></tedi:dropdown-trigger>'
        .'<tedi:dropdown-content%s>'
        .'<tedi:dropdown-item value="a">A</tedi:dropdown-item>'
        .'</tedi:dropdown-content>'
        .'</tedi:dropdown>';

    public function test_dropdown_container_id_reaches_trigger_and_content(): void
    {
        $html = Blade::render(sprintf(self::DROPDOWN, ' container-id="d1"', ''));

        $this->assertStringContainsString("containerId: 'd1'", $html);
        $this->assertStringContainsString('aria-labelledby="d1_trigger"', $html);
        $this->assertStringContainsString('id="d1"', $html);
    }

    public function test_dropdown_children_fall_back_to_the_parent_default_when_omitted(): void
    {
        $html = Blade::render(sprintf(self::DROPDOWN, '', ''));

        $this->assertStringNotContainsString('_trigger', $html);
        $this->assertStringNotContainsString('aria-labelledby', $html);
    }

    /**
     * dropdownRole crosses one level — content to item — and changes the ARIA
     * role of both the list and every row inside it.
     */
    public function test_dropdown_role_reaches_the_item(): void
    {
        $listbox = Blade::render(sprintf(self::DROPDOWN, '', ' dropdown-role="listbox"'));

        $this->assertMatchesRegularExpression('/<ul\b[^>]*\brole="listbox"/', $listbox);
        $this->assertStringContainsString('role="option"', $listbox);
    }

    public function test_dropdown_item_fallback_matches_content_default_when_omitted(): void
    {
        $omitted = Blade::render(sprintf(self::DROPDOWN, '', ''));
        $explicit = Blade::render(sprintf(self::DROPDOWN, '', ' dropdown-role="menu"'));

        $this->assertMatchesRegularExpression('/<ul\b[^>]*\brole="menu"/', $omitted);
        $this->assertStringContainsString('role="menuitem"', $omitted);
        $this->assertSame($explicit, $omitted,
            'Omitting dropdown-role must render identically to passing its default.');
    }

    public function test_dropdown_item_renders_standalone_without_a_parent(): void
    {
        $html = Blade::render('<tedi:dropdown-item value="a">A</tedi:dropdown-item>');

        // Falls back to the content default, so it is a menuitem, not an option.
        $this->assertStringContainsString('role="menuitem"', $html);
        $this->assertStringNotContainsString('role="option"', $html);
    }

    // -- vertical-stepper-item @aware(['compact', 'enumerated']) -----------

    private const STEPPER = '<tedi:vertical-stepper%s>'
        .'<tedi:vertical-stepper-item title="Samm" />'
        .'</tedi:vertical-stepper>';

    public function test_vertical_stepper_compact_and_enumerated_reach_the_item(): void
    {
        $html = Blade::render(sprintf(self::STEPPER, ' :compact="true" :enumerated="true"'));

        $this->assertHasClass('tedi-vertical-stepper-item--compact', $html, 'tedi-vertical-stepper-item');
        $this->assertHasClass('tedi-vertical-stepper-item--enumerated', $html, 'tedi-vertical-stepper-item');
    }

    public function test_vertical_stepper_item_fallback_matches_stepper_defaults_when_omitted(): void
    {
        $omitted = Blade::render(sprintf(self::STEPPER, ''));
        $explicit = Blade::render(sprintf(self::STEPPER, ' :compact="false" :enumerated="false"'));

        $this->assertMissingClass('tedi-vertical-stepper-item--compact', $omitted, 'tedi-vertical-stepper-item');
        $this->assertMissingClass('tedi-vertical-stepper-item--enumerated', $omitted, 'tedi-vertical-stepper-item');
        $this->assertSame($explicit, $omitted,
            'Omitting compact/enumerated must render identically to passing their defaults.');
    }

    public function test_vertical_stepper_item_renders_standalone_without_a_stepper(): void
    {
        $html = Blade::render('<tedi:vertical-stepper-item title="Samm" />');

        $this->assertHasClass('tedi-vertical-stepper-item', $html, 'tedi-vertical-stepper-item');
        $this->assertMissingClass('tedi-vertical-stepper-item--compact', $html, 'tedi-vertical-stepper-item');
        $this->assertMissingClass('tedi-vertical-stepper-item--enumerated', $html, 'tedi-vertical-stepper-item');
    }

    /**
     * `sub-item` is deliberately NOT @aware: the child declares it itself, and
     * Laravel resolves the child's own data first (CONVENTIONS.md §3), so an
     * @aware would always read the child's value and never the parent's.
     */
    public function test_sub_item_is_an_explicit_prop_not_inherited(): void
    {
        $html = Blade::render(
            '<tedi:vertical-stepper-item title="Samm">'
            .'<x-slot:sub-items><tedi:vertical-stepper-item title="Alam" /></x-slot:sub-items>'
            .'</tedi:vertical-stepper-item>'
        );

        // Nesting alone does not make the child a sub-item — the consumer must say so.
        $this->assertMissingClass('tedi-vertical-stepper-item--sub-item', $html, 'tedi-vertical-stepper-item');

        $explicit = Blade::render(
            '<tedi:vertical-stepper-item title="Samm">'
            .'<x-slot:sub-items><tedi:vertical-stepper-item title="Alam" :sub-item="true" /></x-slot:sub-items>'
            .'</tedi:vertical-stepper-item>'
        );

        $this->assertHasClass('tedi-vertical-stepper-item--sub-item', $explicit, 'tedi-vertical-stepper-item--sub-item');
    }

    // -- filter-group / filter @aware(['disabled', 'managed', 'allowMultiple']) --

    public function test_filter_inherits_disabled_from_its_group(): void
    {
        $html = Blade::render(
            '<tedi:filter-group :disabled="true"><tedi:filter text="Kõik" value="all" /></tedi:filter-group>'
        );

        $this->assertHasClass('tedi-filter--disabled', $html, 'tedi-filter');
        $this->assertMatchesRegularExpression(self::DISABLED_ATTR, $html);
    }

    public function test_filter_inherits_managed_from_its_group(): void
    {
        // managed + single-select -> the child becomes a role="radio".
        $radio = Blade::render(
            '<tedi:filter-group :managed="true"><tedi:filter text="Kõik" value="all" /></tedi:filter-group>'
        );
        $this->assertStringContainsString('role="radio"', $radio);
    }

    /**
     * The group's `allowMultiple` is deliberately NOT @aware: the child declares
     * a prop of that name for its own dropdown mode, and Laravel resolves the
     * child's own data first (CONVENTIONS.md §3). It is mirrored with the
     * explicit `group-allow-multiple` prop instead.
     */
    public function test_group_allow_multiple_is_an_explicit_prop_not_inherited(): void
    {
        // The group alone does not reach the child — it still renders as a radio.
        $inherited = Blade::render(
            '<tedi:filter-group :managed="true" :allow-multiple="true">'
            .'<tedi:filter text="Kõik" value="all" /></tedi:filter-group>'
        );
        $this->assertStringContainsString('role="radio"', $inherited);

        // Mirrored on the child, the group ARIA switches to aria-pressed.
        $mirrored = Blade::render(
            '<tedi:filter-group :managed="true" :allow-multiple="true">'
            .'<tedi:filter text="Kõik" value="all" :group-allow-multiple="true" /></tedi:filter-group>'
        );
        $this->assertStringContainsString('aria-pressed="false"', $mirrored);
        $this->assertStringNotContainsString('role="radio"', $mirrored);
    }

    public function test_filter_child_fallbacks_match_the_group_defaults_when_omitted(): void
    {
        $explicit = Blade::render(
            '<tedi:filter-group :managed="false" :disabled="false">'
            .'<tedi:filter text="Kõik" /></tedi:filter-group>'
        );
        $omitted = Blade::render(
            '<tedi:filter-group><tedi:filter text="Kõik" /></tedi:filter-group>'
        );

        // The generated ids differ per render; compare with them normalised.
        $normalise = fn (string $html) => preg_replace('/tedi-filter-[0-9a-f]+/', 'ID', $html);

        $this->assertSame($normalise($explicit), $normalise($omitted),
            'Omitting managed/allowMultiple/disabled must render identically to passing their defaults.');
    }

    public function test_filter_renders_standalone_without_a_group(): void
    {
        $html = Blade::render('<tedi:filter text="Kõik" />');

        $this->assertHasClass('tedi-filter', $html, 'tedi-filter');
        $this->assertMissingClass('tedi-filter--disabled', $html, 'tedi-filter');
        $this->assertStringContainsString('aria-pressed="false"', $html);
    }

    // -- top-nav -> top-nav-item @aware(['submenuFit', 'panelId', 'openKey']) -
    //    top-nav -> top-nav-submenu @aware(['panelId', 'maxWidth', 'openKey'])

    public function test_top_nav_submenu_fit_panel_id_and_open_key_reach_the_item(): void
    {
        $html = Blade::render(
            '<tedi:top-nav submenu-fit="content" panel-id="peamenüü" open-key="a">'
            .'<tedi:top-nav-item key="a">A<x-slot:submenu>p</x-slot:submenu> </tedi:top-nav-item>'
            .'</tedi:top-nav>'
        );

        // submenuFit=content is what makes the item render its own panel,
        // open-key what opens it…
        $this->assertHasClass('tedi-top-nav__item--has-inline-submenu', $html, 'tedi-top-nav__item');
        // …and panelId is what names it.
        $this->assertStringContainsString('id="peamenüü-a"', $html);
        $this->assertStringContainsString('aria-controls="peamenüü-a"', $html);
    }

    public function test_top_nav_item_fallbacks_match_the_nav_defaults_when_omitted(): void
    {
        $item = '<tedi:top-nav-item key="a" selected>A<x-slot:submenu>p</x-slot:submenu> </tedi:top-nav-item>';

        $omitted = Blade::render('<tedi:top-nav>'.$item.'</tedi:top-nav>');
        $explicit = Blade::render(
            '<tedi:top-nav submenu-fit="full" panel-id="top-nav-submenu" :open-key="null">'.$item.'</tedi:top-nav>'
        );

        $this->assertSame($explicit, $omitted,
            'Omitting submenu-fit/panel-id/open-key must render identically to passing their defaults.');
        $this->assertStringNotContainsString('tedi-top-nav__submenu', $omitted);
        $this->assertStringContainsString('aria-expanded="true"', $omitted);
    }

    public function test_top_nav_panel_id_max_width_and_open_key_reach_the_submenu(): void
    {
        $html = Blade::render(
            '<tedi:top-nav panel-id="peamenüü" max-width="lg" open-key="a">'
            .'<x-slot:submenu><tedi:top-nav-submenu for="a">p</tedi:top-nav-submenu></x-slot:submenu> '
            .'</tedi:top-nav>'
        );

        $this->assertStringContainsString('id="peamenüü-a"', $html);
        // 62rem is the lg breakpoint's min-width, and it must reach the panel's
        // inner as well as the item list.
        $this->assertSame(2, substr_count($html, 'max-width: 62rem'));
        // The open panel is not cloaked.
        $this->assertStringNotContainsString('x-cloak', $html);
    }

    public function test_top_nav_submenu_fallbacks_match_the_nav_defaults_when_omitted(): void
    {
        $panel = '<x-slot:submenu><tedi:top-nav-submenu for="a">p</tedi:top-nav-submenu></x-slot:submenu> ';

        $omitted = Blade::render('<tedi:top-nav>'.$panel.'</tedi:top-nav>');
        $explicit = Blade::render(
            '<tedi:top-nav panel-id="top-nav-submenu" max-width="xxl" :open-key="null">'.$panel.'</tedi:top-nav>'
        );

        $this->assertSame($explicit, $omitted,
            'Omitting panel-id/max-width/open-key must render identically to passing their defaults.');
    }

    public function test_top_nav_children_render_standalone_without_a_nav(): void
    {
        $item = Blade::render('<tedi:top-nav-item key="a" selected>A</tedi:top-nav-item>');
        $this->assertHasClass('tedi-top-nav__item', $item, 'tedi-top-nav__item');
        $this->assertStringContainsString('aria-controls="top-nav-submenu-a"', $item);

        $panel = Blade::render('<tedi:top-nav-submenu for="a">p</tedi:top-nav-submenu>');
        $this->assertHasClass('tedi-top-nav__submenu', $panel, 'tedi-top-nav__submenu');
        $this->assertStringContainsString('id="top-nav-submenu-a"', $panel);
        $this->assertStringContainsString('max-width: 87.5rem', $panel);
    }

    // -- form-field -> text-field / textarea / form.label, via Tedi::fieldContext()
    // Not @aware: the form-field (a class component, CONVENTIONS.md §5) builds
    // its context before its slot renders and controls find the NEAREST one
    // through the public getConsumableComponentData('fieldContext') lookup.

    public function test_field_context_defaults_match_form_field_defaults(): void
    {
        $controls = '<x-slot:label><tedi:form.label for="a">A</tedi:form.label></x-slot:label>'
            .'<tedi:text-field id="a" value="abc" /><tedi:textarea value="abc" />';

        $omitted = Blade::render('<tedi:form-field>'.$controls.'</tedi:form-field>');
        $explicit = Blade::render(
            '<tedi:form-field size="default" :clearable="true" :valid="false">'.$controls.'</tedi:form-field>'
        );

        $this->assertSame($explicit, $omitted,
            "Omitting form-field's props must render identically to passing their defaults.");
    }

    public function test_form_field_resolves_to_its_class_in_both_syntaxes(): void
    {
        $compiler = new \Illuminate\View\Compilers\ComponentTagCompiler(
            Blade::getClassComponentAliases(), Blade::getClassComponentNamespaces(), app('blade.compiler')
        );

        $this->assertSame(\Tedi\Livewire\View\Components\FormField::class, $compiler->componentClass('tedi::form-field'));
        // Every other tag stays an anonymous component.
        $this->assertSame('tedi::components.text-field', $compiler->componentClass('tedi::text-field'));
        $this->assertSame('tedi::components.form.label', $compiler->componentClass('tedi::form.label'));

        $short = Blade::render('<tedi:form-field size="small" icon="search"><tedi:text-field value="a" /></tedi:form-field>');
        $long = Blade::render('<x-tedi::form-field size="small" icon="search"><x-tedi::text-field value="a" /></x-tedi::form-field>');

        $this->assertSame($short, $long);
        $this->assertHasClass('tedi-form-field--small', $long, 'tedi-form-field');
        $this->assertHasClass('tedi-text-field--small', $long, 'tedi-text-field');
        $this->assertMissingClass('tedi-field-surface', $long, 'tedi-text-field');
    }

    /**
     * A parent template compiled before form-field became a class still
     * renders it as an ANONYMOUS component until the view cache is cleared.
     * That path must degrade, not fail: the view builds its own context, and
     * the class's props never leak onto the root as attributes.
     */
    public function test_form_field_view_survives_the_anonymous_path(): void
    {
        // A second anonymous path onto the same directory resolves
        // form-field.blade.php without the class, exactly as a stale view does.
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'stale');

        $html = Blade::render(
            '<x-stale::form-field size="small" icon="search" character-limit="3" input-class="extra" data-x="1">'
            .'<tedi:text-field value="abcd" /></x-stale::form-field>'
        );

        $this->assertHasClass('tedi-form-field--small', $html, 'tedi-form-field');
        $this->assertHasClass('extra', $html, 'tedi-form-field__box');
        $this->assertStringContainsString('tedi-form-field__icon', $html);
        $this->assertStringContainsString('tedi-form-field__character-count', $html);
        $this->assertStringContainsString('data-x="1"', $html);
        $this->assertStringNotContainsString('character-limit=', $html);
        $this->assertStringNotContainsString('input-class=', $html);
        $this->assertDoesNotMatchRegularExpression('/<tedi-form-field[^>]*\ssize=/', $html);

        // Rendered as a bare view too, with no attribute bag at all.
        $bare = view('tedi::components.form-field', ['slot' => new \Illuminate\Support\HtmlString('x')])->render();
        $this->assertHasClass('tedi-form-field', $bare, 'tedi-form-field');
    }

    public function test_nested_form_fields_the_inner_one_wins(): void
    {
        $html = Blade::render(
            '<tedi:form-field size="large" icon="search">'
            .'<tedi:form-field size="small" :clearable="false"><tedi:text-field value="a" /></tedi:form-field>'
            .'</tedi:form-field>'
        );

        $this->assertHasClass('tedi-text-field--small', $html, 'tedi-text-field');
        // The inner field draws no box, so the text field paints its own surface…
        $this->assertHasClass('tedi-field-surface', $html, 'tedi-text-field');
        // …and the control registered with the inner field only: no clear button
        // anywhere, the outer field's box holds just its icon.
        $this->assertStringNotContainsString('tedi-form-field__clear', $html);
    }

    public function test_field_size_comes_from_the_form_field_not_an_enclosing_component(): void
    {
        $inModal = Blade::render(
            '<tedi:modal size="small"><tedi:form-field><tedi:text-field /></tedi:form-field></tedi:modal>'
        );
        $this->assertMissingClass('tedi-text-field--small', $inModal, 'tedi-text-field');
        $this->assertMissingClass('tedi-form-field--small', $inModal, 'tedi-form-field');

        $inGroup = Blade::render(
            '<tedi:button-group size="small"><tedi:form-field size="large"><tedi:text-field /></tedi:form-field></tedi:button-group>'
        );
        $this->assertHasClass('tedi-text-field--large', $inGroup, 'tedi-text-field');
        $this->assertHasClass('tedi-form-field--large', $inGroup, 'tedi-form-field');
    }

    public function test_a_control_outside_any_field_has_no_context(): void
    {
        $html = Blade::render('<tedi:modal size="small"><tedi:text-field /><tedi:textarea /></tedi:modal>');

        $this->assertHasClass('tedi-field-surface', $html, 'tedi-text-field');
        $this->assertMissingClass('tedi-text-field--small', $html, 'tedi-text-field');
        $this->assertHasClass('tedi-field-surface', $html, 'tedi-textarea');

        // A form-field rendered earlier leaves nothing behind.
        Blade::render('<tedi:form-field size="large" icon="search"><tedi:text-field /></tedi:form-field>');
        $after = Blade::render('<tedi:text-field />');
        $this->assertHasClass('tedi-field-surface', $after, 'tedi-text-field');
        $this->assertMissingClass('tedi-text-field--large', $after, 'tedi-text-field');
    }

    public function test_a_date_field_inside_a_form_field(): void
    {
        $html = Blade::render(
            '<tedi:form-field size="small" invalid><tedi:date-field value="2026-11-03" /></tedi:form-field>'
        );

        // The date field paints the surface (no box: it registers no `reset`)…
        $this->assertHasClass('tedi-field-surface', $html, 'tedi-date-field');
        $this->assertHasClass('tedi-field-surface--invalid', $html, 'tedi-date-field');
        $this->assertHasClass('tedi-date-field--small', $html, 'tedi-date-field');
        $this->assertStringNotContainsString('tedi-form-field__box', $html);
        $this->assertStringNotContainsString('tedi-form-field__clear', $html);
        // …and its text field, handed the date field's child context, never does.
        $this->assertMissingClass('tedi-field-surface', $html, 'tedi-text-field');
        $this->assertHasClass('tedi-text-field--small', $html, 'tedi-text-field');

        $dateTime = Blade::render('<tedi:form-field><tedi:date-time-field /></tedi:form-field>');
        $this->assertMissingClass('tedi-field-surface', $dateTime, 'tedi-text-field');
    }

    public function test_a_standalone_date_input_paints_its_own_surface(): void
    {
        $html = Blade::render('<tedi:date-input value="03.11.2026" />');

        $this->assertHasClass('tedi-field-surface', $html, 'tedi-text-field');
    }

    public function test_two_controls_in_one_field_agree_with_the_box_drawn(): void
    {
        // The first control registers `reset`, so the field draws a box for the
        // clear button and the second control must not paint a surface inside it.
        $boxed = Blade::render('<tedi:form-field><tedi:text-field value="a" /><tedi:textarea value="b" /></tedi:form-field>');
        $this->assertStringContainsString('tedi-form-field__box', $boxed);
        $this->assertMissingClass('tedi-field-surface', $boxed, 'tedi-text-field');
        $this->assertMissingClass('tedi-field-surface', $boxed, 'tedi-textarea');

        // A first control without `reset` earns no box, so both paint their own.
        $bare = Blade::render('<tedi:form-field><tedi:time-field /><tedi:text-field value="a" /></tedi:form-field>');
        $this->assertStringNotContainsString('tedi-form-field__box', $bare);
        $this->assertHasClass('tedi-field-surface', $bare, 'tedi-text-field');
    }

    public function test_form_field_clear_button_markup_is_unchanged(): void
    {
        $html = Blade::render(
            '<tedi:form-field show-clear-on-interaction :clear-attributes="[\'wire:click\' => \'reset\', \'x-on:click\' => \'done()\']">'
            .'<tedi:text-field value="abc" /></tedi:form-field>'
        );

        $this->assertStringContainsString('x-data="tediFormField({ clearOnInteraction: true })"', $html);
        $this->assertStringContainsString('x-effect="syncRoot()"', $html);
        $this->assertStringContainsString('x-on:click="clear(); done()"', $html);
        $this->assertStringContainsString('wire:click="reset"', $html);
        $this->assertStringContainsString('tabindex="0"', $html);
        $this->assertHasClass('tedi-form-field--clear-on-interaction', $html, 'tedi-form-field');
        $this->assertHasClass('tedi-form-field__buttons', $html, 'tedi-form-field__buttons');
        $this->assertMissingClass('tedi-form-field__buttons--hidden', $html, 'tedi-form-field__buttons');
    }

    public function test_character_counter_id_reaches_the_control(): void
    {
        $html = Blade::render(
            '<tedi:form-field :character-limit="2"><tedi:text-field value="abc" aria-describedby="own" /></tedi:form-field>'
        );

        preg_match('/id="([^"]+-character-count)"/', $html, $m);
        $this->assertNotEmpty($m);
        $this->assertStringContainsString('aria-describedby="own '.$m[1].'"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertHasClass('tedi-form-field__character-count--error', $html, 'tedi-form-field__character-count');
    }

    public function test_form_field_disabled_and_invalid_follow_aware_semantics(): void
    {
        // From an enclosing input group…
        $html = Blade::render('<tedi:input-group disabled invalid><tedi:form-field><tedi:text-field /></tedi:form-field></tedi:input-group>');
        $this->assertStringContainsString('disabled', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);

        // …and the form-field's own written props still reach @aware children.
        $checkbox = Blade::render('<tedi:form-field disabled><tedi:checkbox label="a" /></tedi:form-field>');
        $this->assertMatchesRegularExpression('/type="checkbox"[^>]*\sdisabled/', $checkbox);
    }

    // -- sheet -> sheet-content @aware(['open', 'collapsed', 'role']) --------
    //    sheet -> sheet-header / sheet-body / sheet-footer @aware(['collapsed'])
    //    (angular/tedi/components/overlay/sheet.)

    public function test_sheet_state_reaches_its_parts(): void
    {
        $html = Blade::render(
            '<tedi:sheet open collapsed role="alertdialog"><tedi:sheet-content>'
            .'<tedi:sheet-header title="T" collapsible /><tedi:sheet-body>b</tedi:sheet-body>'
            .'<tedi:sheet-footer>f</tedi:sheet-footer></tedi:sheet-content></tedi:sheet>'
        );

        $this->assertStringContainsString('role="alertdialog"', $html);
        $this->assertStringContainsString('data-status="open"', $html);
        $this->assertMatchesRegularExpression('/<div\s+hidden\s+class="tedi-sheet-body"/', $html);
        $this->assertMatchesRegularExpression('/<div\s+hidden\s+class="tedi-sheet-footer/', $html);
        // The collapse toggle renders closed (collapsed = not expanded).
        $this->assertStringContainsString('aria-expanded="false"', $html);
    }

    public function test_sheet_part_fallbacks_match_the_sheet_defaults_when_omitted(): void
    {
        $parts = '<tedi:sheet-content id="p"><tedi:sheet-header title="T" collapsible /><tedi:sheet-body>b</tedi:sheet-body>'
            .'<tedi:sheet-footer>f</tedi:sheet-footer></tedi:sheet-content>';

        $strip = fn (string $html) => preg_replace('/tedi-sheet-title-[0-9a-f]+/', 'ID', $html);

        $omitted = $strip(Blade::render('<tedi:sheet>'.$parts.'</tedi:sheet>'));
        $explicit = $strip(Blade::render('<tedi:sheet :open="false" :collapsed="false" role="dialog">'.$parts.'</tedi:sheet>'));

        // Only the root's own x-data config may differ; everything inside must not.
        $inner = fn (string $html) => substr($html, strpos($html, '>') + 1);
        $this->assertSame($inner($explicit), $inner($omitted),
            'Omitting open/collapsed/role must render the parts identically to passing their defaults.');
    }

    // -- process-timeline -> process-timeline-item @aware(['orientation', 'connectorThickness'])

    public function test_process_timeline_item_reads_explicit_orientation_and_thickness(): void
    {
        $html = Blade::render(
            '<tedi:process-timeline orientation="vertical" :connector-thickness="2">'
            .'<tedi:process-timeline-item>x</tedi:process-timeline-item>'
            .'</tedi:process-timeline>'
        );

        $this->assertHasClass('tedi-process-timeline-item--vertical', $html, 'tedi-process-timeline-item');
        $this->assertHasClass('tedi-separator--vertical', $html, 'tedi-separator');
        $this->assertHasClass('tedi-separator--thickness-2', $html, 'tedi-separator');
    }

    public function test_process_timeline_item_fallbacks_match_the_timeline_defaults_when_omitted(): void
    {
        // tedi:process-timeline defaults to orientation=horizontal and
        // connectorThickness=1, matching the item's @aware fallbacks, so an
        // omitted, an explicit and a parentless render all agree.
        $item = '<tedi:process-timeline-item state="completed">x</tedi:process-timeline-item>';
        $renders = [
            Blade::render('<tedi:process-timeline>'.$item.'</tedi:process-timeline>'),
            Blade::render('<tedi:process-timeline orientation="horizontal" :connector-thickness="1">'.$item.'</tedi:process-timeline>'),
            Blade::render($item),
        ];

        foreach ($renders as $html) {
            $this->assertMissingClass('tedi-process-timeline-item--vertical', $html, 'tedi-process-timeline-item');
            $this->assertHasClass('tedi-separator--horizontal', $html, 'tedi-separator');
            $this->assertHasClass('tedi-separator--thickness-1', $html, 'tedi-separator');
        }

        $li = fn (string $html) => substr($html, strpos($html, '<li'));
        $this->assertSame($li($renders[1]), $li($renders[0]));
        $this->assertSame(trim($renders[2]), trim(substr($li($renders[0]), 0, strrpos($li($renders[0]), '</ol>'))));
    }

    // -- table-card -> table-card-row / -group / -summary: the card's layout,
    //    labelSize, columns and padding through the @aware lookup

    public function test_table_card_parts_read_the_explicit_card_values(): void
    {
        $html = Blade::render(
            '<tedi:table-card layout="vertical" :columns="2" label-size="small" :padding="2">'
            .'<tedi:table-card-row label="A" value="1" :col-span="2" />'
            .'<x-slot:groups><tedi:table-card-group><tedi:table-card-row label="B" value="2" /></tedi:table-card-group></x-slot:groups>'
            .'<x-slot:summary><tedi:table-card-summary label="C">3</tedi:table-card-summary></x-slot:summary>'
            .'</tedi:table-card>'
        );

        $this->assertStringContainsString('style="grid-column: span 2;"', $html);
        $this->assertSame(3, substr_count($html, 'tedi-label--small'));
        $this->assertHasClass('tedi-table-card-rows--columns', substr($html, strpos($html, '<tedi-table-card-group')), 'tedi-table-card-rows');
        $this->assertSame(3, substr_count($html, '--card-content-padding-top: 2rem'));
    }

    public function test_table_card_part_fallbacks_match_the_card_defaults_when_omitted(): void
    {
        // tedi:table-card defaults: layout horizontal, columns 1, labelSize
        // default, padding 1 — the parts' fallbacks. Omitted, explicit and
        // parentless renders of a part therefore agree.
        // [the part, the slot it goes in, where its markup starts and ends]
        $parts = [
            ['<tedi:table-card-row label="A" value="1" :col-span="2" />', null, '<div tedi-table-card-row', '</dd>'],
            ['<tedi:table-card-group><tedi:table-card-row label="B" value="2" /></tedi:table-card-group>', 'groups', '<tedi-table-card-group', '</tedi-table-card-group>'],
            ['<tedi:table-card-summary label="C">3</tedi:table-card-summary>', 'summary', '<tedi-table-card-summary', '</tedi-table-card-summary>'],
        ];

        foreach ($parts as [$part, $slot, $start, $end]) {
            $body = $slot ? '<x-slot:'.$slot.'>'.$part.'</x-slot:'.$slot.'>' : $part;
            $extract = function (string $html) use ($start, $end): string {
                $from = strpos($html, $start);

                return preg_replace('/\s+/', ' ', substr($html, $from, strpos($html, $end, $from) - $from));
            };

            $omitted = $extract(Blade::render('<tedi:table-card>'.$body.'</tedi:table-card>'));
            $explicit = $extract(Blade::render('<tedi:table-card layout="horizontal" :columns="1" label-size="default" :padding="1">'.$body.'</tedi:table-card>'));
            $standalone = $extract(Blade::render($part));

            $this->assertSame($explicit, $omitted, $start);
            $this->assertSame($omitted, $standalone, $start);
        }
    }

    /** A `padding` card-content cannot take, found on an outer component, falls back to the card's 1. */
    public function test_table_card_parts_ignore_a_non_card_padding_from_an_outer_component(): void
    {
        $html = Blade::render(
            '<tedi:sheet-body padding="none"><tedi:table-card>'
            .'<x-slot:groups><tedi:table-card-group><tedi:table-card-row label="B" value="2" /></tedi:table-card-group></x-slot:groups>'
            .'<x-slot:summary><tedi:table-card-summary label="C">3</tedi:table-card-summary></x-slot:summary>'
            .'</tedi:table-card></tedi:sheet-body>'
        );

        // The rows content, the group and the summary.
        $this->assertSame(3, substr_count($html, '--card-content-padding-top: 1rem'));
    }

    // -- category-search -> category-search-category @aware(['size', 'disabled', 'labels', 'validationPosition', 'showCountInResultsPanel']) --

    private function categoryPane(string $rootAttributes): string
    {
        $html = Blade::render(
            '<tedi:category-search :categories="[[\'id\' => \'p\', \'label\' => \'P\', \'mode\' => \'category\']]" '.$rootAttributes.'>'
            .'<tedi:category-search-category category="p"><x-slot:filters><input name="n"></x-slot:filters></tedi:category-search-category>'
            .'</tedi:category-search>'
        );

        $from = strpos($html, 'data-category-search-category="p"');

        return preg_replace('/\s+/', ' ', substr($html, $from, strpos($html, '</section>', $from) - $from));
    }

    public function test_category_search_category_fallbacks_match_the_root_defaults_when_omitted(): void
    {
        $this->assertSame(
            $this->categoryPane('size="default" :disabled="false" :labels="[]" validation-position="before" :show-count-in-results-panel="true"'),
            $this->categoryPane('')
        );
    }

    public function test_category_search_category_reads_explicit_root_values(): void
    {
        $pane = $this->categoryPane('size="large" disabled :labels="[\'close\' => \'Sulge\']" :show-count-in-results-panel="false"');

        $this->assertStringContainsString('tedi-category-search__footer--large', $pane);
        $this->assertMatchesRegularExpression(self::DISABLED_ATTR, $pane);
        $this->assertStringContainsString('Sulge', $pane);
        $this->assertStringNotContainsString('resultCountLabel(count)', $pane);
    }

    // -- footer -> footer.bottom @aware(['maxWidth']) ------------------------

    private function footerBottomInner(string $footerAttributes): string
    {
        $html = Blade::render(
            '<tedi:footer '.$footerAttributes.'><x-slot:bottom><tedi:footer.bottom>b</tedi:footer.bottom></x-slot:bottom></tedi:footer>'
        );

        $from = strpos($html, '<tedi-footer-bottom');

        return preg_replace('/\s+/', ' ', substr($html, $from));
    }

    public function test_footer_bottom_fallback_matches_the_footer_default_when_omitted(): void
    {
        $this->assertSame($this->footerBottomInner(':max-width="null"'), $this->footerBottomInner(''));
        $this->assertStringNotContainsString('max-width', $this->footerBottomInner(''));
    }

    public function test_footer_bottom_reads_the_explicit_footer_max_width(): void
    {
        $this->assertStringContainsString('style="max-width: 1280px"', $this->footerBottomInner(':max-width="1280"'));
        $this->assertStringContainsString('style="max-width: 80rem"', $this->footerBottomInner('max-width="80rem"'));
    }

    /** `behavior` (Angular 11): the item's `@aware` fallback equals the group's `toggle` default. */
    public function test_button_group_button_reads_the_groups_behavior(): void
    {
        $item = '<tedi:button-group-button value="a" label="A" :selected="true" />';

        $tabs = Blade::render('<tedi:button-group behavior="tabs">'.$item.'</tedi:button-group>');
        $this->assertStringContainsString('role="tab"', $tabs);
        $this->assertStringContainsString('aria-selected="true"', $tabs);

        foreach (['<tedi:button-group>'.$item.'</tedi:button-group>', '<tedi:button-group behavior="toggle">'.$item.'</tedi:button-group>'] as $template) {
            $html = Blade::render($template);
            $this->assertStringNotContainsString('role="tab"', $html);
            $this->assertStringContainsString('aria-pressed="true"', $html);
        }
    }
}
