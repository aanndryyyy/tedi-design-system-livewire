<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Class and attribute parity for React's community map components
 * (CONVENTIONS.md §13): react/src/community/components/map-components/
 * resizer, split-pane, map-button, button-group (tedi:map-button-group),
 * map-dropdown, map-select, edit-actions (tedi:map-edit-actions) and
 * map-info. The split-pane and map-button cases follow the upstream specs
 * where they concern markup.
 */
class MapComponentsTest extends TestCase
{
    /** The opening tag of the first element whose attributes match (quoted `>` allowed). */
    private function tag(string $html, string $pattern): string
    {
        preg_match_all('/<[a-z0-9-]+\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/s', $html, $tags);

        foreach ($tags[0] as $tag) {
            if (preg_match('/'.$pattern.'/s', $tag)) {
                return $tag;
            }
        }

        $this->fail('No element matches '.$pattern);
    }

    private function splitPane(string $attributes = 'direction="horizontal"'): string
    {
        return Blade::render('<tedi:split-pane '.$attributes.'><x-slot:first><p>Esimene</p></x-slot:first> <x-slot:second><p>Teine</p></x-slot:second> </tedi:split-pane>');
    }

    // -- Resizer ----------------------------------------------------------------

    public function test_resizer_markup_matches_upstream(): void
    {
        $html = Blade::render('<tedi:resizer class="mine"><p>Sisu</p></tedi:resizer>');

        $this->assertSame(['tedi-resize__wrapper', 'mine'], $this->classesOf($html, 'tedi-resize__wrapper'));
        $wrapper = $this->tag($html, 'tedi-resize__wrapper');
        $this->assertStringContainsString('style="width: 350px; height: auto; position: relative; display: block;"', $wrapper);
        $this->assertStringContainsString('x-data="tediResizer(', $wrapper);

        $this->assertMatchesRegularExpression('#<div class="tedi-resize__content"><p>Sisu</p></div>#', $html);
        $this->assertSame(['tedi-resize__handle-wrapper', 'direction-right'], $this->classesOf($html, 'tedi-resize__handle-wrapper'));
        $handle = $this->tag($html, 'tedi-resize__handle-wrapper');
        $this->assertStringContainsString('data-show-indicator="false"', $handle);
        $this->assertStringContainsString('x-on:mousedown="start($event)"', $handle);
        $this->assertSame(['tedi-resize__drag-handle'], $this->classesOf($html, 'tedi-resize__drag-handle'));
        $this->assertSame(['tedi-resize__drag-indicator'], $this->classesOf($html, 'tedi-resize__drag-indicator'));
    }

    public function test_resizer_icons_are_spans_with_the_icon_class_list(): void
    {
        $html = Blade::render('<tedi:resizer />');

        // The vendored module styles them as `… > span`.
        $this->assertSame(2, preg_match_all('#<span role="img" aria-hidden="true" style="--_tedi-icon-size: var\(--icon-03\)" class="([^"]+)">drag_handle</span>#', $html, $matches));
        $this->assertSame('notranslate material-symbols material-symbols--outlined tedi-icon tedi-icon--color-primary', $matches[1][0]);
        $this->assertSame('notranslate material-symbols material-symbols--outlined tedi-icon tedi-icon--color-brand', $matches[1][1]);
        $this->assertStringNotContainsString('<tedi-icon', $html);
    }

    public function test_resizer_show_indicator_drops_the_indicator_tab(): void
    {
        $html = Blade::render('<tedi:resizer show-indicator />');

        $this->assertStringContainsString('data-show-indicator="true"', $this->tag($html, 'tedi-resize__handle-wrapper'));
        $this->assertSame([], $this->classesOf($html, 'tedi-resize__drag-indicator'));
        $this->assertSame(['tedi-resize__drag-handle'], $this->classesOf($html, 'tedi-resize__drag-handle'));
    }

    public function test_resizer_handle_positions_and_inline_size(): void
    {
        foreach (['right' => 'auto', 'left' => 'auto', 'top' => '118px', 'bottom' => '118px'] as $position => $height) {
            $html = Blade::render('<tedi:resizer handle-position="'.$position.'" :initial-width="400" :initial-height="118" />');

            $this->assertHasClass('direction-'.$position, $html, 'tedi-resize__handle-wrapper');
            // Width is always set, as upstream's style prop sets it.
            $this->assertStringContainsString('style="width: 400px; height: '.$height.'; position: relative; display: block;"', $this->tag($html, 'tedi-resize__wrapper'));
        }
    }

    public function test_resizer_alpine_config_carries_the_limits(): void
    {
        $wrapper = $this->tag(Blade::render('<tedi:resizer handle-position="top" :min-height="118" :max-height="400" />'), 'tedi-resize__wrapper');

        foreach (['handlePosition.{1,16}top', 'minWidth.{1,8}300', 'maxWidth.{1,8}600', 'minHeight.{1,8}118', 'maxHeight.{1,8}400', 'width.{1,8}350', 'height.{1,8}350'] as $pattern) {
            $this->assertMatchesRegularExpression('/'.$pattern.'/', $wrapper);
        }
    }

    // -- SplitPane --------------------------------------------------------------

    public function test_split_pane_markup_matches_upstream(): void
    {
        $html = $this->splitPane();

        $this->assertSame(['tedi-split-pane', 'tedi-split-pane--horizontal'], $this->classesOf($html, 'tedi-split-pane'));
        $this->assertStringContainsString('x-data="tediSplitPane(', $this->tag($html, 'tedi-split-pane--'));
        $this->assertSame(2, preg_match_all('#<div class="tedi-split-pane__pane" style="flex-grow: 50"#', $html));
        $this->assertMatchesRegularExpression('#data-tedi-split-pane="first">\s*<p>Esimene</p>#', $html);
        $this->assertMatchesRegularExpression('#data-tedi-split-pane="second">\s*<p>Teine</p>#', $html);
        $this->assertSame(['tedi-split-pane__divider'], $this->classesOf($html, 'tedi-split-pane__divider'));
        $this->assertSame([], $this->classesOf($html, 'tedi-split-pane__ring'));
        $this->assertSame([], $this->classesOf($html, 'tedi-split-pane__close'));
    }

    public function test_split_pane_separator_semantics(): void
    {
        $separator = $this->tag($this->splitPane(), 'role="separator"');

        $this->assertSame(['tedi-split-pane__separator'], $this->classesOf($separator));
        foreach ([
            'tabindex="0"', 'aria-orientation="vertical"', 'aria-valuemin="20"', 'aria-valuemax="80"',
            'aria-valuenow="50"', 'aria-label="Resize panes"',
            'x-on:mousedown="startDrag($event)"', 'x-on:touchstart="startDrag()"', 'x-on:keydown="onKeydown($event)"',
        ] as $attribute) {
            $this->assertStringContainsString($attribute, $separator);
        }

        $vertical = $this->tag($this->splitPane('direction="vertical"'), 'role="separator"');
        $this->assertStringContainsString('aria-orientation="horizontal"', $vertical);
    }

    public function test_split_pane_handle_icon_follows_direction(): void
    {
        foreach (['horizontal' => 'code', 'vertical' => 'unfold_more'] as $direction => $icon) {
            $html = $this->splitPane('direction="'.$direction.'"');
            $this->assertMatchesRegularExpression(
                '#<span aria-hidden="true" class="tedi-split-pane__handle"><span role="img" aria-hidden="true" style="--_tedi-icon-size: var\(--icon-03\)" class="notranslate material-symbols material-symbols--outlined tedi-icon tedi-icon--color-primary">'.$icon.'</span></span>#',
                $html
            );
        }
    }

    public function test_split_pane_label_is_translated(): void
    {
        app()->setLocale('et');
        $this->assertStringContainsString('aria-label="Muuda paanide suurust"', $this->tag($this->splitPane(), 'role="separator"'));
        app()->setLocale('ru');
        $this->assertStringContainsString('aria-label="Изменить размер панелей"', $this->tag($this->splitPane(), 'role="separator"'));
    }

    public function test_split_pane_initial_ratio_is_clamped(): void
    {
        $cases = [
            'initial-ratio="70"' => 70,
            'initial-ratio="5"' => 20,
            'initial-ratio="95"' => 80,
            'initial-ratio="5" min-ratio="10"' => 10,
        ];
        foreach ($cases as $attributes => $ratio) {
            $html = $this->splitPane('direction="horizontal" '.$attributes);
            $this->assertStringContainsString('aria-valuenow="'.$ratio.'"', $this->tag($html, 'role="separator"'), $attributes);
            $this->assertStringContainsString('style="flex-grow: '.$ratio.'" data-tedi-split-pane="first"', $html);
            $this->assertStringContainsString('style="flex-grow: '.(100 - $ratio).'" data-tedi-split-pane="second"', $html);
        }
    }

    public function test_split_pane_ring_omits_the_edge_facing_the_divider(): void
    {
        $cases = [
            ['horizontal', 'first', 'right'], ['horizontal', 'second', 'left'],
            ['vertical', 'first', 'bottom'], ['vertical', 'second', 'top'],
        ];
        foreach ($cases as [$direction, $side, $edge]) {
            $html = $this->splitPane('direction="'.$direction.'" highlighted-side="'.$side.'"');

            $this->assertSame(['tedi-split-pane__ring', 'tedi-split-pane__ring--omit-'.$edge], $this->classesOf($html, 'tedi-split-pane__ring'));
            $this->assertStringContainsString('aria-hidden="true"', $this->tag($html, 'tedi-split-pane__ring'));
            // The ring sits inside the highlighted pane, after its content.
            $this->assertMatchesRegularExpression('#data-tedi-split-pane="'.$side.'">(?:(?!data-tedi-split-pane).)*tedi-split-pane__ring#s', $html);
        }
    }

    public function test_split_pane_close_button_is_a_sibling_of_the_separator(): void
    {
        $html = $this->splitPane('direction="horizontal" closable');

        $this->assertSame(['tedi-split-pane__close'], $this->classesOf($html, 'tedi-split-pane__close'));
        $this->assertMatchesRegularExpression('#role="separator"(?:(?!</div>).)*</span>\s*</div>\s*<div class="tedi-split-pane__close">#s', $html);
        $button = $this->tag($html, 'tedi-button--icon-only');
        $this->assertSame(['tedi-button', 'no-print', 'tedi-button--secondary', 'tedi-button--default', 'tedi-button--icon-only'], $this->classesOf($button));
        $this->assertStringContainsString('aria-label="Close"', $button);
        $this->assertStringContainsString('type="button"', $button);
        $this->assertStringContainsString('x-on:click="close()"', $button);
    }

    public function test_split_pane_requires_direction(): void
    {
        $this->expectException(\Throwable::class);
        $this->expectExceptionMessageMatches('/requires direction/');
        Blade::render('<tedi:split-pane><x-slot:first>a</x-slot:first> <x-slot:second>b</x-slot:second> </tedi:split-pane>');
    }

    public function test_split_pane_alpine_config(): void
    {
        $root = $this->tag($this->splitPane('direction="vertical" initial-ratio="30" min-ratio="25" max-ratio="75"'), 'tedi-split-pane--');

        foreach (['direction.{1,16}vertical', 'ratio.{1,8}30', 'minRatio.{1,8}25', 'maxRatio.{1,8}75'] as $pattern) {
            $this->assertMatchesRegularExpression('/'.$pattern.'/', $root);
        }
    }

    // -- Map tokens ---------------------------------------------------------------

    public function test_map_component_tokens_never_redefine_a_core_token(): void
    {
        $core = file_get_contents(__DIR__.'/../../node_modules/@tedi-design-system/core/index.css');
        if ($core === false) {
            $this->markTestSkipped('node_modules not installed.');
        }
        preg_match_all('/(--[a-z0-9-]+)\s*:/', $core, $coreTokens);
        $tokens = preg_replace('#/\*.*?\*/#s', '', file_get_contents(__DIR__.'/../../resources/scss/_map-component-tokens.scss'));
        preg_match_all('/^\s*(--[a-z0-9-]+)\s*:/m', $tokens, $defined);

        $this->assertNotEmpty($defined[1]);
        $this->assertSame([], array_values(array_intersect(array_unique($defined[1]), $coreTokens[1])));
    }

    // -- Map button ---------------------------------------------------------------

    public function test_map_button_markup_matches_upstream(): void
    {
        $html = Blade::render('<tedi:map-button id="b1" class="mine">Text</tedi:map-button>');

        $this->assertSame(['tedi-btn--no-style', 'tedi-map-button', 'tedi-map-button--default', 'no-print', 'mine'], $this->classesOf($html, 'tedi-map-button'));
        $button = $this->tag($html, 'tedi-map-button--default');
        $this->assertStringStartsWith('<button', $button);
        $this->assertStringContainsString('type="button"', $button);
        $this->assertStringContainsString('id="b1"', $button);
        $this->assertStringNotContainsString('aria-busy', $button);
        $this->assertMatchesRegularExpression('#<div class="tedi-map-button__text">Text</div>#', $html);
        $this->assertStringNotContainsString('tedi-map-button__icon', $html);
        $this->assertStringNotContainsString('tedi-button-group__item', $html);
    }

    public function test_map_button_modifiers(): void
    {
        $html = Blade::render('<tedi:map-button size="small" selected is-active is-hovered underline show-dropdown-indicator>Text</tedi:map-button>');

        $this->assertSame(
            ['tedi-btn--no-style', 'tedi-map-button', 'tedi-map-button--small', 'tedi-map-button--selected', 'tedi-map-button--dropdown', 'tedi-map-button--is-active', 'tedi-map-button--is-hovered', 'tedi-map-button--underline', 'no-print'],
            $this->classesOf($html, 'tedi-map-button')
        );
        // The indicator alone wires up no dropdown.
        $this->assertStringNotContainsString('role="combobox"', $html);
        $this->assertStringNotContainsString('x-teleport', $html);
    }

    public function test_map_button_icon_size_follows_the_button_size(): void
    {
        $default = Blade::render('<tedi:map-button icon="straighten">Text</tedi:map-button>');
        $small = Blade::render('<tedi:map-button size="small" icon="straighten">Text</tedi:map-button>');
        $custom = Blade::render('<tedi:map-button icon="map" :icon-size="24">Text</tedi:map-button>');

        $this->assertHasClass('tedi-map-button__icon', $default, 'tedi-icon');
        $this->assertStringContainsString('--_tedi-icon-size: var(--icon-03)', $this->tag($default, 'tedi-map-button__icon'));
        $this->assertStringContainsString('--_tedi-icon-size: var(--icon-05)', $this->tag($small, 'tedi-map-button__icon'));
        $this->assertStringContainsString('--_tedi-icon-size: var(--icon-05)', $this->tag($custom, 'tedi-map-button__icon'));
        // Icon first, then the label.
        $this->assertLessThan(strpos($default, 'tedi-map-button__text'), strpos($default, 'tedi-map-button__icon'));
    }

    public function test_map_button_hide_label_keeps_the_name_and_adds_a_right_tooltip(): void
    {
        $html = Blade::render('<tedi:map-button icon="straighten" hide-label>Mõõda</tedi:map-button>');

        $this->assertMatchesRegularExpression('#<span class="sr-only">Mõõda</span>#', $html);
        $this->assertStringNotContainsString('tedi-map-button__text', $html);
        $this->assertMatchesRegularExpression('/<tedi-tooltip\b[^>]*placement: .right./s', $html);
        $this->assertMatchesRegularExpression('#role="tooltip"[^>]*>\s*Mõõda\s*</tedi-tooltip-content>#s', $html);

        $custom = Blade::render('<tedi:map-button icon="straighten" hide-label tooltip-content="Joonlaud">Mõõda</tedi:map-button>');
        $this->assertMatchesRegularExpression('#role="tooltip"[^>]*>\s*Joonlaud\s*</tedi-tooltip-content>#s', $custom);

        // tooltip-content="" switches it off; without hide-label there is none.
        $this->assertStringNotContainsString('<tedi-tooltip', Blade::render('<tedi:map-button icon="map" hide-label tooltip-content="">Kaart</tedi:map-button>'));
        $this->assertStringNotContainsString('<tedi-tooltip', Blade::render('<tedi:map-button icon="map">Kaart</tedi:map-button>'));
    }

    public function test_map_button_loading_shows_a_spinner_and_swallows_clicks(): void
    {
        $html = Blade::render('<tedi:map-button icon="straighten" is-loading wire:click="save">Text</tedi:map-button>');

        $button = $this->tag($html, 'tedi-map-button--default');
        $this->assertStringContainsString('aria-disabled="true"', $button);
        $this->assertStringContainsString('aria-busy="true"', $button);
        $this->assertStringContainsString('x-on:click.capture="$event.stopImmediatePropagation(); $event.preventDefault()"', $button);
        $this->assertStringContainsString('wire:click="save"', $button);
        // CSS Modules drop `--loading`: the module has no rule for it.
        $this->assertMissingClass('tedi-map-button--loading', $html, 'tedi-map-button');
        $this->assertSame(['tedi-spinner', 'tedi-spinner--size-16', 'tedi-spinner--color-primary', 'tedi-map-button__icon'], $this->classesOf($html, 'tedi-spinner'));
        $this->assertStringContainsString('--tedi-spinner-size: 18', $this->tag($html, 'tedi-spinner'));
        $this->assertStringNotContainsString('<tedi-icon', $html);

        $small = Blade::render('<tedi:map-button size="small" is-loading>Text</tedi:map-button>');
        $this->assertStringNotContainsString('--tedi-spinner-size', $small);

        // A consumer's own x-data is kept, not doubled.
        $scoped = Blade::render('<tedi:map-button is-loading x-data="{ n: 1 }">Text</tedi:map-button>');
        $this->assertSame(1, preg_match_all('/\sx-data\b/', $this->tag($scoped, 'tedi-map-button--default')));
    }

    public function test_map_button_disabled_is_native(): void
    {
        $html = Blade::render('<tedi:map-button icon="straighten" disabled>Text</tedi:map-button>');

        $this->assertMatchesRegularExpression('/<button[^>]*\bdisabled\b/', $html);
    }

    public function test_map_button_with_dropdown_items_is_a_listbox_trigger(): void
    {
        $html = Blade::render('<tedi:map-button icon="straighten" :dropdown-items="$items">Text</tedi:map-button>', ['items' => [
            ['children' => 'Mõõda ringina', 'isActive' => true, 'attributes' => ['wire:click' => "measure('circle')"]],
            ['children' => 'Mõõda joonena'],
            ['children' => 'Mõõda ala', 'isDisabled' => true],
        ]]);

        $button = $this->tag($html, 'tedi-map-button--default');
        $this->assertHasClass('tedi-map-button--dropdown', $html, 'tedi-map-button');
        $this->assertMissingClass('tedi-map-button--selected', $html, 'tedi-map-button');
        foreach (['tabindex="0"', 'role="combobox"', 'aria-haspopup="listbox"', 'aria-expanded="false"', 'x-ref="trigger"', 'x-on:click="triggerClick()"', 'x-on:keydown="triggerKeydown($event)"'] as $attribute) {
            $this->assertStringContainsString($attribute, $button);
        }
        $this->assertMatchesRegularExpression('/x-data="tediMapDropdown\(.*right-start/', $button);
        $this->assertStringContainsString("x-bind:class=\"{ 'tedi-map-button--selected': open || false }\"", $button);
        $selected = Blade::render('<tedi:map-button selected :dropdown-items="[[\'children\' => \'A\']]">Text</tedi:map-button>');
        $this->assertStringContainsString("'tedi-map-button--selected': open || true", str_replace('&#039;', "'", $this->tag($selected, 'role="combobox"')));

        // The list is teleported from inside the button: the button stays one element.
        $this->assertMatchesRegularExpression('#<template x-teleport="body">\s*<div[^>]*role="listbox".*</div>\s*</template></button>#s', $html);
        $panel = $this->tag($html, 'role="listbox"');
        $this->assertSame(['tedi-map-dropdown', 'tedi-map-dropdown--column'], $this->classesOf($html, 'tedi-map-dropdown'));
        foreach (['tabindex="-1"', 'aria-orientation="vertical"', 'data-placement="right-start"', 'x-ref="panel"', 'x-show="open"'] as $attribute) {
            $this->assertStringContainsString($attribute, $panel);
        }
        preg_match('/\bid="([^"]+)"/', $panel, $id);
        $this->assertStringContainsString("x-bind:aria-controls=\"open ? '".$id[1]."' : null\"", str_replace('&quot;', "'", $button));

        $this->assertSame(3, preg_match_all('/<button\s+type="button"\s+tabindex="-1"\s+role="option"/', $html));
        $this->assertSame(['tedi-map-dropdown__item', 'tedi-map-dropdown__item--active'], $this->classesOf($html, 'tedi-map-dropdown__item--active'));
        $this->assertSame(['tedi-map-dropdown__item', 'tedi-map-dropdown__item--disabled'], $this->classesOf($html, 'tedi-map-dropdown__item--disabled'));
        $this->assertMatchesRegularExpression('/wire:click="measure\(\'circle\'\)"[^>]*data-active/s', $html);
        $this->assertMatchesRegularExpression('/tedi-map-dropdown__item--disabled"\s+disabled/', $html);
    }

    public function test_map_button_with_dropdown_has_no_tooltip(): void
    {
        $html = Blade::render('<tedi:map-button icon="map" hide-label :dropdown-items="[[\'children\' => \'A\']]">Kaart</tedi:map-button>');

        $this->assertStringNotContainsString('<tedi-tooltip', $html);
        $this->assertStringContainsString('role="combobox"', $html);
    }

    // -- Map button group ---------------------------------------------------------

    public function test_map_button_group_markup_matches_upstream(): void
    {
        $html = Blade::render(
            '<tedi:map-button-group aria-label="Tööriistad" prefix="Prefix" suffix="Suffix" prefix-class="p" class="mine">'
            .'<tedi:map-button icon="explore">Kompass</tedi:map-button>'
            .'<tedi:map-button icon="straighten" is-active>Mõõda</tedi:map-button>'
            .'</tedi:map-button-group>'
        );

        $this->assertMatchesRegularExpression('/^\s*<div data-tedi-map-button-group style="display: contents">/', $html);
        $this->assertSame(['tedi-button-group', 'tedi-button-group--horizontal', 'mine'], $this->classesOf($html, 'tedi-button-group'));
        $root = $this->tag($html, 'tedi-button-group--horizontal');
        $this->assertStringContainsString('role="group"', $root);
        $this->assertStringContainsString('aria-label="Tööriistad"', $root);
        $this->assertStringContainsString("\$dispatch('tedi:selection-change', { id: item.id || null })", str_replace('&#039;', "'", $root));

        $this->assertSame(['tedi-button-group__prefix', 'p'], $this->classesOf($html, 'tedi-button-group__prefix'));
        $this->assertMatchesRegularExpression('#tedi-button-group__prefix p">\s*<span>Prefix</span>#', $html);
        $this->assertMatchesRegularExpression('#tedi-button-group__suffix">\s*<span>Suffix</span>#', $html);
        $this->assertLessThan(strpos($html, 'Kompass'), strpos($html, 'tedi-button-group__prefix'));
        $this->assertGreaterThan(strpos($html, 'Mõõda'), strpos($html, 'tedi-button-group__suffix'));

        // Each map button in the group renders itself as an item.
        $this->assertSame(2, preg_match_all('/class="[^"]*\btedi-button-group__item\b/', $html));
        $this->assertSame(1, preg_match_all('/\btedi-button-group__item--active\b/', $html));
        $this->assertHasClass('tedi-map-button--is-active', $html, 'tedi-button-group__item--active');
    }

    public function test_map_button_group_direction_and_stretch(): void
    {
        $html = Blade::render('<tedi:map-button-group direction="vertical" stretch><tedi:map-button>A</tedi:map-button></tedi:map-button-group>');

        $this->assertSame(['tedi-button-group', 'tedi-button-group--vertical', 'tedi-button-group--stretch'], $this->classesOf($html, 'tedi-button-group'));
        $this->assertStringNotContainsString('aria-label', $this->tag($html, 'tedi-button-group--vertical'));
        $this->assertStringNotContainsString('tedi-button-group__prefix', $html);
    }

    public function test_map_button_group_marker_does_not_leak_out_of_the_group(): void
    {
        $html = Blade::render('<tedi:map-button-group><tedi:map-button>A</tedi:map-button></tedi:map-button-group><tedi:map-button>B</tedi:map-button>');

        $this->assertSame(1, preg_match_all('/class="[^"]*\btedi-button-group__item\b/', $html));
        $this->assertStringNotContainsString('mapButtonGroup', $html);
    }

    public function test_map_button_group_module_is_scoped(): void
    {
        $css = @file_get_contents(__DIR__.'/../../dist/tedi.css');
        if ($css === false) {
            $this->markTestSkipped('dist/tedi.css not built.');
        }

        // React's rule must not reach the Angular button group.
        $this->assertStringContainsString('[data-tedi-map-button-group] .tedi-button-group{display:flex;gap:0;width:fit-content', $css);
        $this->assertStringNotContainsString('}.tedi-button-group{display:flex;gap:0;width:fit-content', $css);
    }

    // -- Map dropdown -------------------------------------------------------------

    public function test_map_dropdown_writes_the_reference_props_into_the_trigger(): void
    {
        $html = Blade::render(
            '<tedi:map-dropdown placement="bottom-end" layout="row" same-width :close-on-item-click="false" class="extra" x-on:tedi:item-click="pick($event.detail.index)" :items="$items">'
            .'<x-slot:trigger><button type="button" class="t">Ava</button></x-slot:trigger>'
            .'</tedi:map-dropdown>',
            ['items' => [['children' => 'Üks'], ['children' => new \Illuminate\Support\HtmlString('<b>Kaks</b>')]]]
        );

        $this->assertMatchesRegularExpression('/^\s*<span\s+x-on:tedi:item-click="pick\(\$event.detail.index\)"\s+style="display: contents"\s+x-data="tediMapDropdown\(/', $html);
        $this->assertMatchesRegularExpression('/closeOnItemClick.{1,24}false/', $html);
        $this->assertMatchesRegularExpression('/sameWidth.{1,24}true/', $html);
        $this->assertMatchesRegularExpression('/placement.{1,24}bottom-end/', $html);

        $trigger = $this->tag($html, 'class="t"');
        $this->assertMatchesRegularExpression('/^<button x-ref="trigger" tabindex="0" role="combobox" aria-haspopup="listbox" aria-expanded="false"/', $trigger);

        $own = Blade::render('<tedi:map-dropdown><x-slot:trigger><span x-on:click="() => n > 1" tabindex="-1">Ava</span></x-slot:trigger></tedi:map-dropdown>');
        $ownTrigger = $this->tag($own, 'x-ref="trigger"');
        $this->assertStringStartsWith('<span x-ref="trigger" role="combobox"', $ownTrigger);
        $this->assertSame(1, substr_count($ownTrigger, 'tabindex='));
        $this->assertStringContainsString('tabindex="-1"', $ownTrigger);

        $this->assertSame(['tedi-map-dropdown', 'tedi-map-dropdown--row', 'extra'], $this->classesOf($html, 'tedi-map-dropdown'));
        $this->assertStringContainsString('data-placement="bottom-end"', $this->tag($html, 'role="listbox"'));
        $this->assertMatchesRegularExpression('#role="option"[^>]*>Üks</button>#s', $html);
        $this->assertMatchesRegularExpression('#role="option"[^>]*><b>Kaks</b></button>#s', $html);
    }

    public function test_map_dropdown_without_items_renders_the_slot(): void
    {
        $html = Blade::render('<tedi:map-dropdown><x-slot:trigger><button type="button">Ava</button></x-slot:trigger> <p>Oma sisu</p></tedi:map-dropdown>');

        $this->assertMatchesRegularExpression('#role="listbox"[^>]*>\s*<p>Oma sisu</p>\s*</div>#s', $html);
        $this->assertStringNotContainsString('role="option"', $html);
        $this->assertSame(['tedi-map-dropdown', 'tedi-map-dropdown--column'], $this->classesOf($html, 'tedi-map-dropdown'));
    }

    // -- Map select, edit actions --------------------------------------------------

    public function test_map_select_is_the_select_with_the_control_override(): void
    {
        $html = Blade::render('<tedi:map-select label="Kiht" name="layer" :options="[\'a\' => \'Aluskaart\', \'b\' => \'Ortofoto\']" value="b" />');

        $this->assertHasClass('tedi-map-select__control-wrapper', $html, 'tedi-select__trigger');
        $this->assertMatchesRegularExpression('/<select[^>]*name="layer"/', $html);
        $this->assertMatchesRegularExpression('#<option\s+value="b"\s+selected\s*>Ortofoto</option>#', $html);
        $this->assertStringContainsString('Kiht', $html);

        // Multi-word props reach tedi:select too.
        $multi = Blade::render('<tedi:map-select input-id="kiht" :allow-multiple="true" :feedback-text="[\'text\' => \'Vihje\']" :options="[\'a\' => \'A\']" />');
        $this->assertMatchesRegularExpression('/<select[^>]*id="kiht"[^>]*multiple/s', $multi);
        $this->assertStringContainsString('Vihje', $multi);
    }

    public function test_map_edit_actions_wraps_its_children(): void
    {
        $html = Blade::render('<tedi:map-edit-actions class="mine"><button>Üks</button><button>Kaks</button></tedi:map-edit-actions>');

        $this->assertSame('<div class="tedi-editing-actions mine"><button>Üks</button><button>Kaks</button></div>', trim($html));
    }

    // -- Map info -----------------------------------------------------------------

    public function test_map_info_without_popover_is_a_plain_box(): void
    {
        $html = Blade::render('<tedi:map-info class="mine">Eesti põhikaart</tedi:map-info>');

        $this->assertSame('<div class="tedi-map-info__wrapper mine">Eesti põhikaart</div>', trim($html));
    }

    public function test_map_info_with_popover_is_its_trigger(): void
    {
        $html = Blade::render('<tedi:map-info>X: 1 Y: 2<x-slot:popover title="Autoriõigused" max-width="medium"><a href="#">Tekst</a></x-slot:popover></tedi:map-info>');

        $this->assertSame(['tedi-map-info__wrapper', 'tedi-map-info--has-popover'], $this->classesOf($html, 'tedi-map-info__wrapper'));
        $trigger = $this->tag($html, 'tedi-map-info__wrapper');
        $this->assertStringStartsWith('<div', $trigger);
        foreach (['tabindex="0"', 'aria-haspopup="dialog"', 'aria-expanded="false"', 'x-ref="trigger"', "x-bind:class=\"{ 'tedi-map-info--open': open }\""] as $attribute) {
            $this->assertStringContainsString($attribute, str_replace('&#039;', "'", $trigger));
        }
        $this->assertStringNotContainsString('role="button"', $trigger);

        // The chevron first, then the content.
        $this->assertSame(['notranslate', 'material-symbols', 'material-symbols--outlined', 'tedi-icon', 'tedi-icon--color-primary', 'tedi-map-info__toggler'], $this->classesOf($html, 'tedi-map-info__toggler'));
        $this->assertMatchesRegularExpression('#>expand_more</tedi-icon>\s*X: 1 Y: 2#', $html);

        // Placed below; the slot's attributes reach the popover content.
        $this->assertMatchesRegularExpression('/tediOverlay\(.*placement.{1,24}bottom/', $html);
        $this->assertSame(['tedi-popover-content', 'tedi-popover-content--medium'], $this->classesOf($html, 'tedi-popover-content'));
        $this->assertMatchesRegularExpression('#<h4[^>]*>Autoriõigused</h4>#', $html);
        $this->assertStringContainsString('<a href="#">Tekst</a>', $html);
    }
}
