<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Class and attribute parity for React's community map components
 * (CONVENTIONS.md §13): react/src/community/components/map-components/
 * resizer, split-pane, map-button, button-group (tedi:map-button-group),
 * map-dropdown, map-select, edit-actions (tedi:map-edit-actions), map-info,
 * map-accordion, left-panel (tedi:map-left-panel), right-panel
 * (tedi:map-right-panel), sheet (tedi:map-sheet), legend (tedi:map-legend),
 * map-layer, base-map-selection, map-preview, carousel (tedi:map-carousel),
 * comparison (tedi:map-comparison), scale-bar (tedi:map-scale-bar),
 * timeline (tedi:map-timeline), color-and-icon-picker
 * (tedi:map-color-and-icon-picker) and directions (tedi:map-directions). The split-pane and map-button cases follow the upstream specs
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

    public function test_map_button_loading_description_follows_the_consumers_own_ids(): void
    {
        $html = Blade::render('<tedi:map-button is-loading aria-describedby="hint">Text</tedi:map-button>');

        $this->assertMatchesRegularExpression('/aria-describedby="hint tedi-map-button-loading-[0-9a-f]+"/', $this->tag($html, 'tedi-map-button--default'));

        $idle = Blade::render('<tedi:map-button aria-describedby="hint">Text</tedi:map-button>');
        $this->assertStringContainsString('aria-describedby="hint"', $idle);
        $this->assertStringNotContainsString('Loading', $idle);
    }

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
        // React 22 (#1110): no aria-busy; described by the loading label instead.
        $this->assertStringNotContainsString('aria-busy', $button);
        $this->assertMatchesRegularExpression('/aria-describedby="(tedi-map-button-loading-[0-9a-f]+)"/', $button);
        preg_match('/aria-describedby="([^"]+)"/', $button, $m);
        $this->assertStringContainsString('<span id="'.$m[1].'" aria-hidden="true" class="sr-only">Loading</span>', $html);
        $this->assertStringContainsString('x-on:click.capture="$event.stopImmediatePropagation(); $event.preventDefault()"', $button);
        $this->assertStringContainsString('x-on:auxclick.capture="$event.stopImmediatePropagation(); $event.preventDefault()"', $button);
        // The spinner is decorative.
        $this->assertStringContainsString('aria-hidden="true"', $this->tag($html, 'tedi-spinner'));
        $this->assertStringContainsString('wire:click="save"', $button);
        // CSS Modules drop `--loading`: the module has no rule for it.
        $this->assertMissingClass('tedi-map-button--loading', $html, 'tedi-map-button');
        $this->assertSame(['tedi-spinner', 'tedi-spinner--size-18', 'tedi-spinner--color-primary', 'tedi-map-button__icon'], $this->classesOf($html, 'tedi-spinner'));
        $this->assertStringNotContainsString('<tedi-icon', $html);

        $small = Blade::render('<tedi:map-button size="small" is-loading>Text</tedi:map-button>');
        $this->assertSame(['tedi-spinner', 'tedi-spinner--size-16', 'tedi-spinner--color-primary', 'tedi-map-button__icon'], $this->classesOf($small, 'tedi-spinner'));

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

    // -- Map legend ---------------------------------------------------------------

    public function test_map_legend_markup_matches_upstream(): void
    {
        $html = Blade::render('<tedi:map-legend label="Pärnu" description="Lorem ipsum" class="mine" />');

        $this->assertSame(['tedi-legend', 'mine'], $this->classesOf($html, 'tedi-legend'));
        $this->assertStringStartsWith('<dl', trim($html));
        $this->assertMatchesRegularExpression('#<dt class="tedi-legend__label">Pärnu</dt>#', $html);
        $this->assertMatchesRegularExpression('#<dd>\s*<p class="tedi-text--primary text-small">Lorem ipsum</p>\s*</dd>#', $html);
        $this->assertStringNotContainsString('--label-width', $html);
    }

    public function test_map_legend_label_width_and_slots(): void
    {
        $numeric = Blade::render('<tedi:map-legend label="A" description="B" :label-width="20" />');
        $this->assertStringContainsString('style="--label-width: 20%"', $numeric);

        $string = Blade::render('<tedi:map-legend description="B" label-width="100px"><x-slot:label><img src="logo.svg" alt="logo"></x-slot:label></tedi:map-legend>');
        $this->assertStringContainsString('style="--label-width: 100px"', $string);
        $this->assertMatchesRegularExpression('#<dt class="tedi-legend__label"><img src="logo.svg" alt="logo"></dt>#', $string);

        $slot = Blade::render('<tedi:map-legend label="A">Kirjeldus</tedi:map-legend>');
        $this->assertMatchesRegularExpression('#<p[^>]*>Kirjeldus</p>#', $slot);
    }

    // -- Map accordion ------------------------------------------------------------

    private function mapAccordion(string $attributes = ':default-open-item="[\'second\']"', string $headerAttributes = ''): string
    {
        return Blade::render('<tedi:map-accordion '.$attributes.'>'
            .'<tedi:map-accordion-item id="first"><tedi:map-accordion-item-header title="First" '.$headerAttributes.' /><tedi:map-accordion-item-content padding="1">Esimene</tedi:map-accordion-item-content></tedi:map-accordion-item>'
            .'<tedi:map-accordion-item id="second"><tedi:map-accordion-item-header title="Second" '.$headerAttributes.' /><tedi:map-accordion-item-content>Teine</tedi:map-accordion-item-content></tedi:map-accordion-item>'
            .'<tedi:map-accordion-item id="off" disabled><tedi:map-accordion-item-header title="Off" /><tedi:map-accordion-item-content>Kolmas</tedi:map-accordion-item-content></tedi:map-accordion-item>'
            .'</tedi:map-accordion>');
    }

    public function test_map_accordion_root_and_items(): void
    {
        $html = $this->mapAccordion();

        // Upstream's root class has no rule, so CSS Modules drop it.
        $root = $this->tag($html, 'tediMapAccordion');
        $this->assertStringStartsWith('<div', $root);
        $this->assertStringNotContainsString('class=', $root);
        $this->assertStringContainsString('x-modelable="openItems"', $root);
        $this->assertMatchesRegularExpression('/\\\\u0022open\\\\u0022:\[\\\\u0022second\\\\u0022\]/', $root);

        $this->assertSame(['tedi-map-accordion__item'], $this->classesOf($this->tag($html, 'id="first"'), 'tedi-map-accordion__item'));
        $this->assertSame(['tedi-map-accordion__item', 'tedi-map-accordion__item--open'], $this->classesOf($this->tag($html, 'id="second"'), 'tedi-map-accordion__item'));
        $this->assertSame(['tedi-map-accordion__item', 'tedi-map-accordion__item--disabled'], $this->classesOf($this->tag($html, 'id="off"'), 'tedi-map-accordion__item'));

        $item = $this->tag($html, 'id="first"');
        $this->assertStringContainsString('data-name="map-accordion-item"', $item);
        $this->assertStringContainsString('x-data="tediHashTrigger(', $item);
        $this->assertStringContainsString('x-on:tedi:hash-match.self="toggle(', $item);
        $this->assertStringNotContainsString('x-on:tedi:hash-match', $this->tag($html, 'id="off"'));

        // No expander without expander mode.
        $this->assertStringNotContainsString('tedi-map-accordion__expander-button', $html);
    }

    public function test_map_accordion_header_aria_and_toggle(): void
    {
        $html = $this->mapAccordion();

        $first = $this->tag($html, 'aria-controls="first-content"');
        $this->assertSame(['tedi-map-accordion__item-header', 'tedi-map-accordion__item-header-primary'], $this->classesOf($first, 'tedi-map-accordion__item-header'));
        foreach (['data-name="map-accordion-item-header"', 'role="button"', 'tabindex="0"', 'aria-disabled="false"', 'aria-expanded="false"'] as $attribute) {
            $this->assertStringContainsString($attribute, $first);
        }
        $this->assertStringContainsString('aria-expanded="true"', $this->tag($html, 'aria-controls="second-content"'));
        $off = $this->tag($html, 'aria-controls="off-content"');
        $this->assertStringContainsString('tabindex="-1"', $off);
        $this->assertStringContainsString('aria-disabled="true"', $off);

        $this->assertMatchesRegularExpression('#<div class="tedi-map-accordion__item-header-title">First</div>#', $html);

        // The toggle: small neutral-inverted icon-only button, chevron/expand icon, Open/Close label.
        $toggle = $this->tag($html, 'tedi-map-accordion__item-toggler');
        $this->assertSame(['tedi-button', 'no-print', 'tedi-button--neutral-inverted', 'tedi-button--small', 'tedi-button--icon-only', 'tedi-map-accordion__item-toggler'], $this->classesOf($toggle, 'tedi-map-accordion__item-toggler'));
        $this->assertStringContainsString('aria-label="'.__('tedi::tedi.open').'"', $toggle);
        $this->assertStringContainsString('x-on:click="toggle(', $toggle);
        $this->assertMatchesRegularExpression('#>chevron_right</tedi-icon>#', $html);
        $this->assertMatchesRegularExpression('#>expand_more</tedi-icon>#', $html);
        // A disabled item's toggle does nothing.
        preg_match_all('/<button[^>]*tedi-map-accordion__item-toggler[^>]*>/', $html, $toggles);
        $this->assertStringContainsString('x-on:click="void 0"', $toggles[0][2]);

        $secondary = $this->mapAccordion('', 'background-color="secondary" has-separator');
        $this->assertSame(['tedi-map-accordion__item-header', 'tedi-map-accordion__item-header-secondary', 'tedi-map-accordion__item-header-separator'], $this->classesOf($secondary, 'tedi-map-accordion__item-header'));

        $noToggle = $this->mapAccordion('', ':render-toggle-button="false"');
        // Only the third item (written without the option) keeps its toggle.
        $this->assertSame(1, substr_count($noToggle, 'tedi-map-accordion__item-toggler'));
    }

    public function test_map_accordion_content_wrapper_and_card(): void
    {
        $html = $this->mapAccordion();

        $closed = $this->tag($html, 'id="first-content"');
        foreach (['role="region"', 'aria-labelledby="first"', 'aria-hidden="true"', 'style="height: 0px; overflow: hidden;"', 'x-data="tediMapAccordionContent('] as $attribute) {
            $this->assertStringContainsString($attribute, $closed);
        }
        $this->assertMatchesRegularExpression('#id="first-content"[^>]*><div\s+style="display: none;"\s*>#', $html);

        $open = $this->tag($html, 'id="second-content"');
        $this->assertStringContainsString('aria-hidden="false"', $open);
        $this->assertStringContainsString('style="height: auto; overflow: visible;"', $open);

        // A borderless square card; the content's padding is always 0 (upstream overrides `padding`).
        $this->assertSame(['tedi-card', 'tedi-card--borderless', 'tedi-card--no-radius-tl', 'tedi-card--no-radius-tr', 'tedi-card--no-radius-br', 'tedi-card--no-radius-bl'], $this->classesOf($html, 'tedi-card'));
        $content = $this->tag($html, 'tedi-map-accordion__item-content');
        $this->assertSame(['tedi-card-content', 'tedi-card-content--background--primary', 'tedi-map-accordion__item-content'], $this->classesOf($content, 'tedi-map-accordion__item-content'));
        $this->assertStringContainsString('data-name="map-accordion-item-content"', $content);
        $this->assertStringContainsString('--card-content-padding-top: 0rem', $content);
        $this->assertStringNotContainsString('padding="1"', $html);
    }

    public function test_map_accordion_expander_mode_and_slots(): void
    {
        $html = Blade::render('<tedi:map-accordion expander-mode expander-title="Aknad">'
            .'<tedi:map-accordion-item id="a"><tedi:map-accordion-item-header title="A" :dropdown-content="[[\'children\' => \'Ava\']]">'
            .'<x-slot:actions><span data-test="actions"></span></x-slot:actions>'
            .'<x-slot:close><button data-test="close"></button></x-slot:close>'
            .'</tedi:map-accordion-item-header><tedi:map-accordion-item-content>A</tedi:map-accordion-item-content></tedi:map-accordion-item>'
            .'</tedi:map-accordion>');

        $expander = $this->tag($html, 'tedi-map-accordion__expander-button');
        $this->assertSame(['tedi-btn--no-style', 'tedi-map-accordion__expander-button', 'no-print'], $this->classesOf($expander, 'tedi-map-accordion__expander-button'));
        $this->assertStringContainsString('x-on:click="toggleCollapsed()"', $expander);
        $this->assertMatchesRegularExpression('#tedi-icon--color-brand[^>]*>keyboard_double_arrow_up</tedi-icon>#', $html);
        $this->assertMatchesRegularExpression('#<template x-if="collapsed">\s*<div class="tedi-map-accordion__collapsed">\s*<div class="tedi-map-accordion__collapsed-header" x-text="[^"]*Aknad#', str_replace('&#039;', "'", $html));

        // Order inside the actions: actions slot, the "Show more" dropdown, the close slot, the toggle.
        $actions = substr($html, strpos($html, 'tedi-map-accordion__item-header-actions'));
        $positions = array_map(fn ($needle) => strpos($actions, $needle), ['data-test="actions"', 'tediMapDropdown', 'data-test="close"', 'x-bind:aria-label="isOpen(']);
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions);
        $this->assertNotContains(false, $positions);
        $this->assertStringContainsString('aria-label="Show more"', $html);
        $this->assertMatchesRegularExpression('#>more_vert</tedi-icon>#', $html);
    }

    // -- Map right panel ----------------------------------------------------------

    public function test_map_right_panel_markup(): void
    {
        $items = "[['id' => 'first', 'title' => 'Infopäring', 'content' => 'Sisu'], ['id' => 'second', 'title' => 'Mõõtmine', 'content' => new \\Illuminate\\Support\\HtmlString('<b>Teine</b>')]]";
        $html = Blade::render('<tedi:map-right-panel :items="'.$items.'" :default-open-item="[\'first\']" />');

        $this->assertSame(['tedi-right-panel'], $this->classesOf($html, 'tedi-right-panel'));
        $this->assertStringContainsString("x-bind:class=\"{ 'tedi-right-panel--single': itemsLeft === 1 }\"", $html);
        $this->assertSame(['tedi-map-accordion__item-header', 'tedi-map-accordion__item-header-primary', 'tedi-right-panel__accordion-header'], $this->classesOf($html, 'tedi-right-panel__accordion-header'));

        $closer = $this->tag($html, 'tedi-right-panel__closer');
        $this->assertSame(['no-print', 'tedi-closing-button', 'tedi-closing-button--small', 'tedi-right-panel__closer'], $this->classesOf($closer, 'tedi-right-panel__closer'));
        $this->assertStringContainsString('title="Sulge aken"', $closer);
        $this->assertStringContainsString('tedi:close-item', $closer);

        $this->assertStringContainsString('<b>Teine</b>', $html);
        $this->assertStringContainsString('tedi-map-accordion__expander-button', $html);
        $this->assertStringContainsString('Toimingu aknad', $html);

        $single = Blade::render('<tedi:map-right-panel :items="[[\'id\' => \'only\', \'title\' => \'Üks\', \'content\' => \'Sisu\']]" :render-toggle-button="false" />');
        $this->assertSame(['tedi-right-panel', 'tedi-right-panel--single'], $this->classesOf($single, 'tedi-right-panel'));
        $this->assertSame(['no-print', 'tedi-closing-button', 'tedi-right-panel__closer'], $this->classesOf($single, 'tedi-right-panel__closer'));
        $this->assertStringNotContainsString('tedi-map-accordion__item-toggler', $single);

        $noClose = Blade::render('<tedi:map-right-panel :items="[[\'id\' => \'only\', \'title\' => \'Üks\', \'content\' => \'Sisu\']]" :show-close-button="false" />');
        $this->assertStringNotContainsString('tedi-right-panel__closer', $noClose);
    }

    // -- Map left panel -----------------------------------------------------------

    public function test_map_left_panel_markup_matches_upstream(): void
    {
        $html = Blade::render('<tedi:map-left-panel class="mine"><x-slot:icon><img src="/logo.svg" alt="Logo"></x-slot:icon><x-slot:header class="extra">Logi sisse</x-slot:header> Sisu <x-slot:footer>Jalus</x-slot:footer></tedi:map-left-panel>');

        $root = $this->tag($html, 'x-modelable="isOpen"');
        $this->assertStringContainsString('style="display: contents"', $root);

        // Resizable by default: the resizer wraps the panel.
        $this->assertSame(['tedi-resize__wrapper'], $this->classesOf($html, 'tedi-resize__wrapper'));
        $this->assertStringContainsString('x-show="isOpen"', $this->tag($html, 'tedi-resize__wrapper'));
        $this->assertStringContainsString('\u0022minWidth\u0022:350', $html);

        $aside = $this->tag($html, 'tedi-left-panel');
        $this->assertStringStartsWith('<aside', $aside);
        $this->assertSame(['tedi-left-panel', 'mine'], $this->classesOf($aside, 'tedi-left-panel'));
        $this->assertStringContainsString('aria-label="'.__('tedi::tedi.leftPanel').'"', $aside);
        preg_match('/<aside id="([^"]+)"/', $html, $id);

        $this->assertMatchesRegularExpression('#<div class="tedi-left-panel__actions">\s*<div class="tedi-left-panel__header">\s*<img src="/logo.svg" alt="Logo">#', $html);
        $close = $this->tag($html, 'tedi-left-panel__close');
        $this->assertSame(['no-print', 'tedi-closing-button', 'tedi-closing-button--color-white', 'tedi-left-panel__close'], $this->classesOf($close, 'tedi-left-panel__close'));
        foreach (['title="'.__('tedi::tedi.leftPanelClose').'"', 'aria-controls="'.$id[1].'"', 'aria-expanded="true"', 'x-on:click="setOpen(false)"'] as $attribute) {
            $this->assertStringContainsString($attribute, $close);
        }

        $this->assertMatchesRegularExpression('#<div class="tedi-left-panel__header-controls extra">Logi sisse</div>\s*<div class="tedi-left-panel__content-wrapper">Sisu</div>\s*</div>\s*<div class="tedi-left-panel__footer">Jalus</div>\s*</aside>#', $html);

        $expander = $this->tag($html, 'tedi-left-panel__expander-button');
        $this->assertSame(['tedi-btn--no-style', 'tedi-left-panel__expander-button', 'no-print'], $this->classesOf($expander, 'tedi-left-panel__expander-button'));
        foreach (['aria-label="'.__('tedi::tedi.leftPanelOpen').'"', 'aria-controls="'.$id[1].'"', 'aria-expanded="false"', 'x-show="! isOpen"', 'style="display: none"'] as $attribute) {
            $this->assertStringContainsString($attribute, $expander);
        }
        $this->assertMatchesRegularExpression('#tedi-icon--color-brand"\s*>keyboard_double_arrow_right</tedi-icon>#', $html);
    }

    public function test_map_left_panel_options(): void
    {
        $fixed = Blade::render('<tedi:map-left-panel :resizable="false" :width="400" :open="false">Sisu</tedi:map-left-panel>');
        $this->assertStringNotContainsString('tedi-resize__wrapper', $fixed);
        $aside = $this->tag($fixed, 'tedi-left-panel');
        $this->assertStringContainsString('style="width: 400px; display: none"', $aside);
        $this->assertStringContainsString('x-show="isOpen"', $aside);
        $this->assertStringNotContainsString('style="display: none"', $this->tag($fixed, 'tedi-left-panel__expander-button'));
        // No header / footer slot: no wrappers.
        $this->assertStringNotContainsString('tedi-left-panel__header-controls', $fixed);
        $this->assertStringNotContainsString('tedi-left-panel__footer', $fixed);

        $bare = Blade::render('<tedi:map-left-panel hide-close-button hide-open-button>Sisu</tedi:map-left-panel>');
        $this->assertStringNotContainsString('tedi-left-panel__close', $bare);
        $this->assertStringNotContainsString('tedi-left-panel__expander-button', $bare);
    }

    // -- Map sheet ----------------------------------------------------------------

    public function test_map_sheet_renders_in_a_template_until_opened(): void
    {
        $html = Blade::render('<tedi:map-sheet title="Leht">Sisu</tedi:map-sheet>');

        $root = $this->tag($html, 'data-tedi-map-sheet');
        $this->assertStringContainsString('style="display: contents"', $root);
        $this->assertStringContainsString('x-data="tediMapSheet(', $root);
        $this->assertStringContainsString('x-modelable="open"', $root);
        $this->assertMatchesRegularExpression('#<template x-if="shouldRender">\s*<div\s+class="tedi-sheet-overlay"#', $html);

        $this->assertSame(['tedi-sheet', 'tedi-sheet--bottom'], $this->classesOf($html, 'tedi-sheet'));
        $this->assertStringContainsString('style="position: absolute; bottom: 0px; left: 0px;"', $this->tag($html, 'tedi-sheet--bottom'));
        $this->assertSame(['tedi-sheet__header'], $this->classesOf($html, 'tedi-sheet__header'));
        $this->assertStringNotContainsString('tedi-sheet__handle', $html);
        $this->assertSame(['tedi-sheet__heading', 'tedi-text--primary'], $this->classesOf($html, 'tedi-sheet__heading'));
        $this->assertMatchesRegularExpression('#<h6[^>]*>Leht </h6>#', $html);
        $this->assertSame(['no-print', 'tedi-closing-button'], $this->classesOf($html, 'tedi-closing-button'));
        $this->assertMatchesRegularExpression('#<div class="tedi-sheet__content">Sisu</div>#', $html);
        $this->assertStringNotContainsString('tedi-sheet__footer', $html);

        $top = Blade::render('<tedi:map-sheet side="top">Sisu</tedi:map-sheet>');
        $this->assertSame(['tedi-sheet', 'tedi-sheet--top'], $this->classesOf($top, 'tedi-sheet'));
        $this->assertStringContainsString('top: 0px', $top);
        // No title and no actions: no header.
        $this->assertStringNotContainsString('tedi-sheet__header', $top);
    }

    public function test_map_sheet_peek_mode_and_active_actions(): void
    {
        $html = Blade::render('<tedi:map-sheet title="Piilu" peek has-active-actions>Sisu <x-slot:actions><b>A</b></x-slot:actions> <x-slot:footer>Jalus</x-slot:footer></tedi:map-sheet>');

        $this->assertStringNotContainsString('<template x-if="shouldRender">', $html);
        $this->assertSame(['tedi-sheet-overlay', 'tedi-sheet-overlay--peek'], $this->classesOf($html, 'tedi-sheet-overlay'));
        $this->assertSame(['tedi-sheet', 'tedi-sheet--bottom', 'tedi-sheet--peek'], $this->classesOf($html, 'tedi-sheet'));
        $header = $this->tag($html, 'tedi-sheet__header');
        $this->assertSame(['tedi-sheet__header', 'tedi-sheet__header--active'], $this->classesOf($header, 'tedi-sheet__header'));
        $this->assertStringContainsString('x-on:mousedown="dragStart($event)"', $header);
        $this->assertStringContainsString('x-on:touchstart="dragStart($event)"', $header);
        $this->assertSame(['tedi-sheet__handle'], $this->classesOf($html, 'tedi-sheet__handle'));
        $this->assertSame(['tedi-sheet__heading', 'tedi-text--white'], $this->classesOf($html, 'tedi-sheet__heading'));
        $this->assertMatchesRegularExpression('#Piilu <tedi-icon[^>]*tedi-icon--color-white[^>]*>expand_more</tedi-icon>#s', $html);
        $this->assertMatchesRegularExpression('#<div class="tedi-sheet__header-actions">\s*<b>A</b>#', $html);
        $this->assertSame(['no-print', 'tedi-closing-button', 'tedi-sheet__closer--active'], $this->classesOf($html, 'tedi-closing-button'));
        $this->assertMatchesRegularExpression('#<div class="tedi-sheet__footer">Jalus</div>#', $html);
    }

    // -- Map layer ----------------------------------------------------------------

    private function mapLayer(): string
    {
        return Blade::render('<tedi:map-layer :items="$items" />', ['items' => [
            ['id' => 'boundary', 'label' => 'KÜ piiripunktid', 'type' => 'checkbox', 'defaultChecked' => true],
            ['id' => 'show', 'label' => 'Kuva kaardil', 'type' => 'checkbox', 'children' => [
                ['id' => 'tunnus', 'label' => '', 'type' => 'select', 'placeholder' => 'Tunnus', 'defaultValue' => ['label' => 'Tunnus', 'value' => 'tunnus'],
                    'options' => [['label' => 'Tunnus', 'value' => 'tunnus'], ['label' => 'Piir', 'value' => 'piir']]],
            ]],
            ['id' => 'group', 'label' => 'Grupp', 'type' => 'label', 'children' => [
                ['id' => 'inner', 'label' => 'Sisemine', 'type' => 'checkbox'],
            ]],
        ]]);
    }

    public function test_map_layer_markup_matches_upstream(): void
    {
        $html = $this->mapLayer();

        $this->assertSame(['tedi-map-layer'], $this->classesOf($html, 'tedi-map-layer'));
        $this->assertStringContainsString('x-data="tediMapLayer(', $this->tag($html, 'tedi-map-layer'));
        $this->assertMatchesRegularExpression('#<div class="tedi-map-layer__select-all">\s*<label class="tedi-label tedi-label--primary flex align-items-center gap-2">\s*<input#', $html);

        $selectAll = $this->tag($html, 'id="select-all"');
        foreach (['name="select-all"', 'value="all"', 'x-effect="$el.indeterminate = someChecked()"', 'x-on:change="selectAll($event.target.checked)"'] as $attribute) {
            $this->assertStringContainsString($attribute, $selectAll);
        }
        $this->assertStringNotContainsString(' checked ', $selectAll);

        $boundary = $this->tag($html, 'id="boundary"');
        $this->assertStringContainsString('name="boundary"', $boundary);
        $this->assertStringContainsString('value=""', $boundary);
        $this->assertMatchesRegularExpression('/\schecked\s/', $boundary);

        // Each checkbox row has the four hover actions; the select row has none.
        $this->assertSame(3, substr_count($html, 'class="tedi-map-layer__actions"'));
        $this->assertSame(3, substr_count($html, 'aria-label="Show more actions"'));
        $this->assertSame(['tedi-link', 'tedi-link--no-underline'], $this->classesOf($html, 'tedi-link'));

        // The nested select: tedi:map-select seeded with its default.
        $select = $this->tag($html, 'id="tunnus"');
        $this->assertStringStartsWith('<select', $select);
        $this->assertSame(['tedi-select__trigger', 'tedi-input', 'tedi-map-select__control-wrapper'], $this->classesOf($select, 'tedi-map-select__control-wrapper'));
        $this->assertMatchesRegularExpression('#<option\s+value="tunnus"\s+selected#', $html);

        // A label item: its label, then its children once.
        $this->assertMatchesRegularExpression('#<div class="tedi-map-layer__label">Grupp</div>#', $html);
        $this->assertSame(1, substr_count($html, 'id="inner"'));
    }

    public function test_map_layer_without_checkboxes(): void
    {
        $html = Blade::render('<tedi:map-layer select-all-label="Kihid" :items="[[\'id\' => \'a\', \'label\' => \'A\', \'type\' => \'label\']]" />');

        $this->assertStringNotContainsString('id="select-all"', $html);
        $this->assertMatchesRegularExpression('#<span class="tedi-text--primary text-bold">Kihid</span>#', $html);
        $this->assertSame(['tedi-map-layer', 'tedi-map-layer--no-checkboxes'], $this->classesOf($html, 'tedi-map-layer--no-checkboxes'));
    }

    // -- Labels and scoped styles -------------------------------------------------

    public function test_left_panel_labels_exist_in_every_language(): void
    {
        foreach (['en', 'et', 'ru'] as $locale) {
            $labels = require __DIR__.'/../../lang/'.$locale.'/tedi.php';
            foreach (['leftPanel', 'leftPanelOpen', 'leftPanelClose'] as $key) {
                $this->assertArrayHasKey($key, $labels, "$locale is missing $key");
            }
        }
        $et = require __DIR__.'/../../lang/et/tedi.php';
        $this->assertSame(['Külgpaneel', 'Ava paneel', 'Sulge paneel'], [$et['leftPanel'], $et['leftPanelOpen'], $et['leftPanelClose']]);
    }

    public function test_map_sheet_styles_load_scoped(): void
    {
        $css = file_get_contents(__DIR__.'/../../dist/tedi.css');

        $this->assertStringContainsString('[data-tedi-map-sheet] .tedi-sheet-overlay{', $css);
        $this->assertStringContainsString('[data-tedi-map-sheet] .tedi-sheet--bottom{', $css);
        // React's map sheet never styles the Angular sheet's `.tedi-sheet` unscoped.
        $this->assertDoesNotMatchRegularExpression('/(^|[},])\.tedi-sheet--(bottom|top|peek)\b/', $css);
        $this->assertDoesNotMatchRegularExpression('/(^|[},])\.tedi-sheet-overlay\b/', $css);
    }
    // -- Scale bar ------------------------------------------------------------------

    public function test_map_scale_bar_markup_and_upstream_maths(): void
    {
        $html = Blade::render('<tedi:map-scale-bar :zoom-level="0" class="mine" />');

        $this->assertSame(['tedi-scale-bar__wrapper', 'mine'], $this->classesOf($html, 'tedi-scale-bar__wrapper'));
        $this->assertStringContainsString('<div class="tedi-scale-bar__indicator" style="width: 50px"></div>', $html);
        // The label's `tedi-scale-bar__data` has no rule, so CSS Modules drop it.
        $this->assertStringContainsString('<div>7827.2 km 1:0</div>', $html);
        $this->assertStringNotContainsString('tedi-scale-bar__data', $html);

        // Upstream's line doubles per zoom step while the metres per pixel
        // halve, so the distance never changes; only the ratio does.
        $one = Blade::render('<tedi:map-scale-bar :zoom-level="1" />');
        $this->assertStringContainsString('style="width: 100px"', $one);
        $this->assertStringContainsString('<div>7827.2 km 1:0</div>', $one);
        $this->assertStringContainsString('<div>7827.2 km 1:670</div>', Blade::render('<tedi:map-scale-bar :zoom-level="20" />'));
        // toLocaleString() as React's Storybook (en-US) shows it.
        $this->assertStringContainsString('<div>7827.2 km 1:685,908</div>', Blade::render('<tedi:map-scale-bar :zoom-level="30" />'));
    }

    // -- Map preview ----------------------------------------------------------------

    public function test_map_preview_open_markup_matches_upstream(): void
    {
        $html = Blade::render('<tedi:map-preview class="mine"><img src="kaart.png" alt="mini map"></tedi:map-preview>');

        $this->assertSame(['tedi-map-preview__container', 'tedi-map-preview__container--opened', 'mine'], $this->classesOf($html, 'tedi-map-preview__container'));
        $root = $this->tag($html, 'tedi-map-preview__container');
        $this->assertStringContainsString('x-modelable="previewOpen"', $root);
        $this->assertMatchesRegularExpression('#<div class="tedi-map-preview__content" data-state="opened"><img src="kaart.png" alt="mini map"></div>#', $html);

        $button = $this->tag($html, 'tedi-map-preview__button');
        $this->assertSame(['tedi-btn--no-style', 'tedi-map-button', 'tedi-map-button--small', 'no-print', 'tedi-map-preview__button'], $this->classesOf($button));
        $this->assertStringContainsString('x-on:click="togglePreview()"', $button);
        $this->assertMatchesRegularExpression('#class="[^"]*tedi-map-button__icon[^"]*"[^>]*>south_east</tedi-icon>#', $html);
        $this->assertMatchesRegularExpression('#<span class="sr-only"><span x-text="[^"]*">Close</span></span>#', $html);
    }

    public function test_map_preview_closed_and_render_slots(): void
    {
        $html = Blade::render('<tedi:map-preview :open="false"><img src="kaart.png" alt=""></tedi:map-preview>');

        $this->assertSame(['tedi-map-preview__container', 'tedi-map-preview__container--closed'], $this->classesOf($html, 'tedi-map-preview__container'));
        $this->assertMatchesRegularExpression('#<div class="tedi-map-preview__content-wrapper"\s+style="display: none"\s+x-show="previewOpen">#', $html);
        $this->assertMatchesRegularExpression('#>north_west</tedi-icon>#', $html);
        $this->assertStringContainsString('>Open</span>', $html);

        $slots = Blade::render('<tedi:map-preview><img src="kaart.png" alt=""><x-slot:closed><button type="button">Näita</button></x-slot:closed><x-slot:controls><button type="button">Peida</button></x-slot:controls></tedi:map-preview>');
        $this->assertStringNotContainsString('tedi-map-preview__button', $slots);
        $this->assertMatchesRegularExpression('#<div class="tedi-map-preview__content-wrapper"\s+style="display: none"\s+x-show="! previewOpen"><button type="button">Näita</button></div>#', $slots);
        $this->assertStringContainsString('<button type="button">Peida</button>', $slots);
    }

    // -- Carousel -------------------------------------------------------------------

    public function test_map_carousel_markup_matches_upstream(): void
    {
        $html = Blade::render('<tedi:map-carousel :item-count-shown="3" class="mine">'
            .'<tedi:map-carousel-item>A</tedi:map-carousel-item><tedi:map-carousel-item>B</tedi:map-carousel-item>'
            .'<tedi:map-carousel-item>C</tedi:map-carousel-item><tedi:map-carousel-item>D</tedi:map-carousel-item>'
            .'</tedi:map-carousel>');

        $this->assertSame(['tedi-carousel__wrapper', 'mine'], $this->classesOf($html, 'tedi-carousel__wrapper'));
        $this->assertStringContainsString('total: 4,', $this->tag($html, 'tedi-carousel__wrapper'));

        $prev = $this->tag($html, 'tedi-carousel__prev');
        $this->assertContains('tedi-carousel__navigation-button', $this->classesOf($prev));
        $this->assertContains('tedi-floating-button--secondary', $this->classesOf($prev));
        $this->assertContains('tedi-floating-button--icon-only', $this->classesOf($prev));
        $this->assertStringContainsString('aria-label="Prev"', $prev);
        $this->assertMatchesRegularExpression('/\sdisabled[\s>]/', $prev);

        $next = $this->tag($html, 'tedi-carousel__next');
        $this->assertStringContainsString('aria-label="Next"', $next);
        $this->assertDoesNotMatchRegularExpression('/\sdisabled[\s>]/', $next);

        $this->assertStringContainsString('<div class="tedi-carousel__viewport">', $html);
        $this->assertStringContainsString('class="tedi-carousel__carousel-track" style="transform: translateX(-0%)"', $html);
        $this->assertSame(4, substr_count($html, '<div style="flex: 0 0 33.3333%" class="tedi-carousel__item" data-tedi-map-carousel-item>'));
    }

    public function test_map_carousel_next_is_disabled_when_everything_fits(): void
    {
        $html = Blade::render('<tedi:map-carousel :item-count-shown="6"><tedi:map-carousel-item>A</tedi:map-carousel-item></tedi:map-carousel>');

        $this->assertMatchesRegularExpression('/\sdisabled[\s>]/', $this->tag($html, 'tedi-carousel__next'));
        $this->assertStringContainsString('style="flex: 0 0 16.6667%"', $html);
    }

    // -- Comparison -----------------------------------------------------------------

    public function test_map_comparison_markup_matches_upstream(): void
    {
        $html = Blade::render('<tedi:map-comparison primary="right" class="mine"><x-slot:left><img alt="A"></x-slot:left><x-slot:right><img alt="B"></x-slot:right></tedi:map-comparison>');

        $root = $this->tag($html, 'tedi-comparison__wrapper');
        $this->assertSame(['tedi-comparison__wrapper', 'tedi-comparison__wrapper--relative', 'mine'], $this->classesOf($root));
        $this->assertStringContainsString('style="width: 100%; height: 100%; position: relative; overflow: hidden; touch-action: none;"', $root);
        $this->assertStringContainsString('x-data="tediMapComparison"', $root);
        $this->assertStringContainsString('x-on:mousedown="mousedown($event)"', $root);

        // Right layer first, then the clipped left one.
        $this->assertMatchesRegularExpression('#<div class="tedi-comparison__layer tedi-comparison__primary"><img alt="B"></div>\s*<div class="tedi-comparison__layer" style="clip-path: inset\(0 50% 0 0\)" data-tedi-map-comparison="left"><img alt="A"></div>#', $html);
        $this->assertStringContainsString('<div class="tedi-comparison__drag-indicator" style="left: 50%">', $html);
        $this->assertStringContainsString('<div class="tedi-comparison__drag-line"></div>', $html);
        $this->assertMatchesRegularExpression('#class="[^"]*tedi-comparison__drag-handle__icon[^"]*"[^>]*>code</tedi-icon>#', $html);
        $this->assertStringNotContainsString('tedi-comparison__close-button', $html);
        // Upstream gives the divider no role and no keyboard handling.
        $this->assertStringNotContainsString('role="separator"', $html);
    }

    public function test_map_comparison_options(): void
    {
        $html = Blade::render('<tedi:map-comparison primary="left" :width="300" height="200px" position="absolute" :closable="true"><x-slot:left>A</x-slot:left><x-slot:right>B</x-slot:right></tedi:map-comparison>');

        $root = $this->tag($html, 'tedi-comparison__wrapper');
        $this->assertContains('tedi-comparison__wrapper--absolute', $this->classesOf($root));
        $this->assertStringContainsString('width: 300px; height: 200px; position: absolute;', $root);
        $this->assertMatchesRegularExpression('#<div class="tedi-comparison__layer tedi-comparison__primary" style="clip-path#', $html);

        $close = $this->tag($html, 'tedi-comparison__close-button');
        $this->assertContains('tedi-button--secondary', $this->classesOf($close));
        $this->assertContains('tedi-button--icon-only', $this->classesOf($close));
        $this->assertStringContainsString('aria-label="Close"', $close);
        $this->assertStringContainsString('x-on:click="close()"', $close);
    }

    // -- Timeline -------------------------------------------------------------------

    private function timeline(string $extra = ''): string
    {
        return Blade::render('<tedi:map-timeline initial-date="2025-05-06T07:51:00" min-date="2025-05-06T07:51:00" max-date="2025-12-30T01:39:00" interval="week" '.$extra.'><x-slot:popover title="Autoriõigused"><a href="#">Tekst</a></x-slot:popover></tedi:map-timeline>');
    }

    public function test_map_timeline_markup_matches_upstream(): void
    {
        $html = $this->timeline('class="mine"');

        $this->assertStringContainsString('<div data-tedi-map-timeline style="display: contents">', $html);
        $root = $this->tag($html, 'tedi-timeline\b');
        $this->assertSame(['tedi-timeline', 'mine'], $this->classesOf($root));
        $this->assertSame(['tedi-timeline', 'mine'], $this->classesOf($html, 'tedi-timeline'));
        $this->assertStringContainsString('x-data="tediMapTimeline(', $root);

        // The clock: the popover trigger.
        $clock = $this->tag($html, 'tedi-timeline__clock-wrapper');
        $this->assertSame(['tedi-timeline__clock-wrapper'], $this->classesOf($clock));
        $this->assertStringContainsString('tabindex="0"', $clock);
        $this->assertStringContainsString('aria-haspopup="dialog"', $clock);
        $this->assertStringContainsString('aria-expanded="false"', $clock);
        $this->assertStringNotContainsString('role=', $clock);
        $this->assertStringContainsString('<div class="tedi-timeline__clock"><time>07:51</time><time class="tedi-timeline__date">06. mai 2025</time></div>', $html);
        $this->assertStringNotContainsString('tedi-timeline__time', $html);
        $this->assertMatchesRegularExpression('#style="--_tedi-icon-size: var\(--icon-05\)"[^>]*>expand_more</tedi-icon>#', $html);
        $this->assertStringContainsString('Autoriõigused', $html);

        // 34 weekly ticks; every tenth labelled.
        $this->assertSame(34, substr_count($html, '<span class="tedi-timeline__tick--tiny"'));
        $this->assertStringContainsString('<span class="tedi-timeline__tick--tiny" style="left: 0%"></span>', $html);
        $this->assertSame(3, substr_count($html, 'class="tedi-timeline__tick-group"'));
        foreach (['15. juuli 2025, 07:51', '23. sept 2025, 07:51', '02. dets 2025, 07:51'] as $label) {
            $this->assertStringContainsString('<p class="tedi-text--secondary text-small">'.$label.'</p>', $html);
        }
        $this->assertMatchesRegularExpression('#<div class="tedi-timeline__tick-group" style="left: 29\.44\d*%">\s*<span class="tedi-timeline__tick--large"></span>\s*<div class="tedi-timeline__tick-label">#', $html);

        $this->assertMatchesRegularExpression('#<div class="tedi-timeline__track">\s*<canvas class="tedi-timeline__tracks" width="1000" height="1"></canvas>#', $html);
        $needle = $this->tag($html, 'tedi-timeline__needle\b');
        $this->assertStringContainsString('style="left: 0%; transform: translateX(-50%)"', $needle);
        $head = $this->tag($html, 'tedi-timeline__needle-head');
        $this->assertStringContainsString('style="cursor: grab; touch-action: none"', $head);
        $this->assertStringContainsString('x-on:mousedown="dragStart($event)"', $head);
        $this->assertMatchesRegularExpression('#tedi-icon--color-brand[^"]*"[^>]*>code</tedi-icon>#', $html);
        $this->assertStringContainsString('<div class="tedi-timeline__needle-line"></div>', $html);
    }

    public function test_map_timeline_vertical_marks_every_part(): void
    {
        $html = $this->timeline(':vertical="true" initial-date="2025-07-15T07:51:00"');

        $this->assertSame(['tedi-timeline', 'tedi-timeline--vertical'], $this->classesOf($html, 'tedi-timeline'));
        foreach (['main-track', 'track-bar', 'tick--tiny', 'tick-group', 'tick--large', 'tick-label', 'track', 'tracks', 'needle', 'needle-line'] as $part) {
            $this->assertSame(['tedi-timeline__'.$part, 'tedi-timeline--vertical'], $this->classesOf($html, 'tedi-timeline__'.$part), $part);
        }
        $this->assertSame(['tedi-timeline__needle-head'], $this->classesOf($html, 'tedi-timeline__needle-head'));
        $this->assertStringContainsString('<span class="tedi-timeline__tick--tiny tedi-timeline--vertical" style="top: 0%"></span>', $html);
        $this->assertMatchesRegularExpression('#style="top: 29\.44\d*%; transform: translateY\(0\)"#', $html);
        $this->assertStringContainsString('width="1" height="1000"', $html);
    }

    public function test_map_timeline_labels_the_end_when_no_tenth_tick(): void
    {
        $html = Blade::render('<tedi:map-timeline initial-date="2025-01-01" min-date="2025-01-01" max-date="2025-01-05" interval="day" />');

        $this->assertSame(5, substr_count($html, 'tedi-timeline__tick--tiny'));
        $this->assertStringContainsString('<div class="tedi-timeline__tick-group" style="left: 100%">', $html);
        $this->assertStringContainsString('05. jaan 2025, 00:00', $html);
    }

    public function test_map_timeline_styles_load_scoped(): void
    {
        $css = file_get_contents(__DIR__.'/../../dist/tedi.css');

        $this->assertStringContainsString('[data-tedi-map-timeline] .tedi-timeline{', $css);
        $this->assertStringContainsString('[data-tedi-map-timeline]>.tedi-timeline{column-gap:normal}', $css);
        // React's map timeline never styles the Angular timeline's root unscoped.
        $this->assertDoesNotMatchRegularExpression('/(^|[},])\.tedi-timeline--vertical\b/', $css);
        $this->assertDoesNotMatchRegularExpression('/(^|[},])\.tedi-timeline__needle\b/', $css);
    }

    // -- Base map selection -----------------------------------------------------------

    public function test_base_map_option_markup_matches_upstream(): void
    {
        $html = Blade::render('<tedi:base-map-selection-option id="kaart" title="Kaart" class="mine"><img src="k.png" alt="Kaart"></tedi:base-map-selection-option>');

        $button = $this->tag($html, 'tedi-base-map-selection__wrapper');
        $this->assertSame(['tedi-btn--no-style', 'tedi-base-map-selection__wrapper', 'tedi-base-map-selection--selection', 'no-print', 'mine'], $this->classesOf($button));
        $this->assertStringContainsString('id="kaart"', $button);
        $this->assertStringContainsString('aria-pressed="false"', $button);
        $this->assertStringNotContainsString('aria-disabled', $button);
        $this->assertMatchesRegularExpression('#<div aria-hidden="true" class="tedi-base-map-selection__content"><img src="k.png" alt="Kaart"></div><div class="tedi-base-map-selection__title">Kaart</div></button>#', $html);
        $this->assertStringNotContainsString('tedi-base-map-selection__info', $html);

        // Always a hover tooltip repeating the title; without a text it describes nothing.
        $this->assertStringContainsString('<tedi-tooltip', $html);
        $this->assertStringContainsString("openWith: 'hover'", $html);
        $this->assertStringNotContainsString('aria-describedby', $html);
        $this->assertMatchesRegularExpression('#role="tooltip"[^>]*><div aria-hidden="true">Kaart</div>#', $html);
    }

    public function test_base_map_option_states_and_tooltip(): void
    {
        $html = Blade::render('<tedi:base-map-selection-option id="a" title="A" type="historical" :selected="true" :multiple="true" :disabled="true">x</tedi:base-map-selection-option>');
        $button = $this->tag($html, 'tedi-base-map-selection__wrapper');
        $this->assertSame(['tedi-btn--no-style', 'tedi-base-map-selection__wrapper', 'tedi-base-map-selection--selected', 'tedi-base-map-selection--historical', 'tedi-base-map-selection--multiple', 'tedi-base-map-selection--disabled', 'no-print'], $this->classesOf($button));
        $this->assertStringContainsString('aria-pressed="true"', $button);
        $this->assertStringContainsString('aria-disabled="true"', $button);
        $this->assertMatchesRegularExpression('/\sdisabled[\s>]/', $button);

        // With a tooltip text a disabled option stays focusable and swallows clicks.
        $info = Blade::render('<tedi:base-map-selection-option id="b" title="B" :disabled="true" tooltip-text="Pole saadaval" tooltip-type="error">x</tedi:base-map-selection-option>');
        $button = $this->tag($info, 'tedi-base-map-selection__wrapper');
        $this->assertDoesNotMatchRegularExpression('/\sdisabled[\s>]/', $button);
        $this->assertStringContainsString('aria-disabled="true"', $button);
        $this->assertStringContainsString('x-on:click.capture=', $button);
        $this->assertStringContainsString('<span class="tedi-base-map-selection__info">', $info);
        $this->assertMatchesRegularExpression('#tedi-icon--color-danger tedi-icon--bg tedi-icon--bg-brand-secondary[^"]*"[^>]*>error</tedi-icon>#', $info);
        $this->assertMatchesRegularExpression('#<div aria-hidden="true">B</div>\s*Pole saadaval#', $info);
        $this->assertStringContainsString("x-bind:id=\"\$id('tedi-tooltip')\"", $info);
        // The interactive trigger wires aria-describedby (client-side).
        $this->assertStringContainsString('setAttribute(\'aria-describedby\'', $info);
    }

    public function test_base_map_selection_markup(): void
    {
        $html = Blade::render('<tedi:base-map-selection id="basemap" title="Aluskaardid" :multiple="true"><x-slot:content><img src="k.png" alt="Kaart"></x-slot:content><tedi:base-map-selection-option id="kaart" title="Kaart">x</tedi:base-map-selection-option></tedi:base-map-selection>');

        $root = $this->tag($html, 'tediBaseMapSelection');
        $this->assertStringContainsString('style="display: contents"', $root);
        $this->assertStringContainsString('x-modelable="transparency"', $root);

        $desktop = $this->tag($html, 'id="basemap"');
        $this->assertSame(['tedi-btn--no-style', 'tedi-base-map-selection__wrapper', 'tedi-base-map-selection--button', 'tedi-base-map-selection--multiple', 'no-print'], $this->classesOf($desktop));
        $this->assertStringContainsString('aria-haspopup="dialog"', $desktop);
        $this->assertStringContainsString('aria-expanded="false"', $desktop);
        $this->assertStringContainsString('x-show="! mobile"', $desktop);
        $this->assertMatchesRegularExpression('#<div class="tedi-base-map-selection__content" aria-hidden="true"><img src="k.png" alt="Kaart"></div><div class="tedi-base-map-selection__title">Aluskaardid</div></button>#', $html);

        $mobile = $this->tag($html, 'tedi-map-button\b');
        $this->assertSame(['tedi-btn--no-style', 'tedi-map-button', 'tedi-map-button--default', 'tedi-map-button--dropdown', 'no-print'], $this->classesOf($mobile));
        $this->assertStringContainsString('x-show="mobile"', $mobile);
        $this->assertStringContainsString('aria-haspopup="dialog"', $mobile);
        $this->assertStringNotContainsString('id="basemap"', $mobile);
        $this->assertMatchesRegularExpression('#style="--_tedi-icon-size: var\(--icon-05\)"[^>]*>map</tedi-icon>\s*<span class="sr-only">Aluskaardid</span>#', $html);
        // tooltip-content="" turns the map button's tooltip off, as upstream's null.
        $this->assertSame(1, preg_match_all('/<tedi-tooltip(?!-)/', $html));

        $this->assertMatchesRegularExpression('/tediOverlay\([^)]*top-start/', $html);
        // The dialog is named by the thumbnail trigger, an id that exists.
        $this->assertStringContainsString('aria-labelledby="basemap"', $this->tag($html, 'role="dialog"'));
        $this->assertSame(['tedi-popover-content', 'tedi-popover-content--medium'], $this->classesOf($html, 'tedi-popover-content'));
        $this->assertMatchesRegularExpression('#<div class="tedi-base-map-selection__options">\s*<tedi-tooltip#', $html);
        $this->assertStringNotContainsString('tedi-base-map-selection__transparency', $html);
    }

    public function test_base_map_selection_transparency(): void
    {
        $html = Blade::render('<tedi:base-map-selection id="basemap" title="Aluskaardid" :show-transparency="true" :transparency="140">x</tedi:base-map-selection>');

        $this->assertStringContainsString('transparency\u0022:100}', $html);
        $this->assertStringContainsString('<div class="tedi-base-map-selection__transparency">', $html);
        $range = $this->tag($html, 'type="range"');
        $this->assertStringContainsString('aria-label="Visibility"', $range);
        $this->assertStringContainsString('value="100"', $range);
        $this->assertStringContainsString('data-tedi-base-map-selection="range"', $range);
        $this->assertStringContainsString('<span class="tedi-slider__range-label" aria-hidden="true">0%</span>', $html);
        $this->assertMatchesRegularExpression('#class="tedi-slider__range-label"\s+aria-hidden="true"\s*>100%</span>#', $html);
        $this->assertStringContainsString('<div class="tedi-base-map-selection__transparency-field">', $html);

        $field = $this->tag($html, 'id="basemap-transparency"');
        $this->assertStringContainsString('type="number"', $field);
        $this->assertStringContainsString('value="100"', $field);
        $this->assertMatchesRegularExpression('#<label[^>]*for="basemap-transparency"[^>]*>\s*Visibility#', $html);
        $this->assertMatchesRegularExpression('#class="tedi-input-group__suffix tedi-input-group__suffix--text"[^>]*>%</span>#', $html);
    }

    public function test_base_map_selection_label_exists_in_every_language(): void
    {
        $expected = ['en' => 'Visibility', 'et' => 'Nähtavus', 'ru' => 'Видимость'];
        foreach ($expected as $locale => $label) {
            $labels = require __DIR__.'/../../lang/'.$locale.'/tedi.php';
            $this->assertSame($label, $labels['baseMapSelection.transparency'] ?? null, $locale);
        }
    }

    // -- Color and icon picker ----------------------------------------------------

    private function colorPicker(string $attributes = ''): string
    {
        return Blade::render('<tedi:map-color-and-icon-picker name="color-selector" label="Värv" :options="[[\'value\' => \'red\', \'color\' => \'#ef4444\', \'label\' => \'Red\'], [\'value\' => \'orange\', \'color\' => \'#f97316\', \'label\' => \'Orange\'], [\'value\' => \'none\', \'label\' => \'transparent\']]" '.$attributes.' />');
    }

    public function test_map_color_picker_markup_matches_upstream(): void
    {
        $html = $this->colorPicker('x-on:tedi:select="pick($event.detail.value)"');

        $root = $this->tag($html, 'x-modelable="selected"');
        $this->assertStringContainsString('style="display: contents"', $root);
        $this->assertStringContainsString('x-on:tedi:select="pick($event.detail.value)"', $root);

        // Label names the trigger (upstream's `for` names no element).
        $this->assertMatchesRegularExpression('#<label class="tedi-label tedi-label--secondary" for="color-selector">\s*Värv\s*</label>#', $html);
        $trigger = $this->tag($html, 'tedi-color-and-icon-picker\b');
        $this->assertSame(['tedi-btn--no-style', 'tedi-color-and-icon-picker', 'no-print'], $this->classesOf($trigger));
        $this->assertStringContainsString('id="color-selector"', $trigger);
        $this->assertStringContainsString('type="button"', $trigger);
        $this->assertStringContainsString('role="combobox"', $trigger);
        $this->assertStringContainsString('aria-haspopup="listbox"', $trigger);
        $this->assertStringContainsString('aria-expanded="false"', $trigger);
        $this->assertStringContainsString('x-bind:aria-expanded', $trigger);

        // The selected visual: the first option by default.
        $selected = $this->tag($html, 'tedi-color-and-icon-picker__visual--selected');
        $this->assertSame(['tedi-color-and-icon-picker__visual--selected'], $this->classesOf($selected));
        $this->assertStringContainsString('style="background-color: #ef4444"', $selected);
        $this->assertMatchesRegularExpression('#data-name="icon"\s*>arrow_drop_down</tedi-icon>\s*</button>#', $html);

        // The list: tedi:map-dropdown's panel, row layout, with the wrapper class.
        $panel = $this->tag($html, 'class="tedi-map-dropdown ');
        $this->assertSame(['tedi-map-dropdown', 'tedi-map-dropdown--row', 'tedi-color-and-icon-picker__wrapper'], $this->classesOf($panel));
        $this->assertStringContainsString('role="listbox"', $panel);
        $this->assertSame(3, preg_match_all('#\sdata-tedi-map-dropdown-item\s#', $html));

        $red = $this->tag($html, 'aria-label="Red"');
        $this->assertSame(['tedi-map-dropdown__item', 'tedi-map-dropdown__item--active'], $this->classesOf($red));
        $this->assertStringContainsString('role="option"', $red);
        $this->assertStringContainsString('tabindex="-1"', $red);
        $this->assertStringContainsString('aria-selected="true"', $red);
        $this->assertMatchesRegularExpression('#\sdata-active\s#', $red);
        $this->assertStringContainsString('x-on:click="choose(\'red\')"', $red);
        $orange = $this->tag($html, 'aria-label="Orange"');
        $this->assertSame(['tedi-map-dropdown__item'], $this->classesOf($orange));
        $this->assertStringContainsString('aria-selected="false"', $orange);

        $this->assertMatchesRegularExpression('#<div\s+class="tedi-color-and-icon-picker__dropdown-item"\s+role="option"\s+aria-selected="true"#', $html);
        $this->assertSame(['tedi-color-and-icon-picker__visual', 'tedi-color-and-icon-picker__visual--active', 'tedi-color-and-icon-picker__visual--color'], $this->classesOf($html, 'tedi-color-and-icon-picker__visual--active'));
        $this->assertMatchesRegularExpression('#class="tedi-color-and-icon-picker__visual tedi-color-and-icon-picker__visual--color"\s+style="background-color: \#f97316"#', $html);
        // `none` draws the crossed swatch and no colour.
        $this->assertSame(['tedi-color-and-icon-picker__visual', 'tedi-color-and-icon-picker__visual--none', 'tedi-color-and-icon-picker__visual--color'], $this->classesOf($html, 'tedi-color-and-icon-picker__visual--none'));

        $this->assertStringContainsString('<input type="hidden" name="color-selector" value="red" x-bind:value="selected">', $html);
    }

    public function test_map_color_picker_selected_value_and_none(): void
    {
        $html = $this->colorPicker('selected-value="none"');

        $selected = $this->tag($html, 'tedi-color-and-icon-picker__visual--selected');
        $this->assertSame(['tedi-color-and-icon-picker__visual--selected', 'tedi-color-and-icon-picker__visual--none'], $this->classesOf($selected));
        $this->assertStringNotContainsString('style="background-color', $selected);
        $this->assertSame(['tedi-map-dropdown__item'], $this->classesOf($this->tag($html, 'aria-label="Red"')));
        $this->assertSame(['tedi-map-dropdown__item', 'tedi-map-dropdown__item--active'], $this->classesOf($this->tag($html, 'aria-label="transparent"')));
        $this->assertStringContainsString('name="color-selector" value="none"', $html);

        // An unknown value keeps the value, and the first option's look.
        $html = $this->colorPicker('selected-value="purple"');
        $this->assertStringContainsString('style="background-color: #ef4444"', $this->tag($html, 'tedi-color-and-icon-picker__visual--selected'));
        $this->assertStringContainsString('name="color-selector" value="purple"', $html);
    }

    public function test_map_icon_picker_with_labels(): void
    {
        $html = Blade::render('<tedi:map-color-and-icon-picker type="icon" name="icon-selector" label="Tüüp" required layout="column" show-labels :options="[[\'value\' => \'punkt\', \'icon\' => \'location_on\', \'label\' => \'Punkt\'], [\'value\' => \'joon\', \'icon\' => \'show_chart\', \'label\' => \'Joon\']]" />');

        $this->assertSame(['tedi-label--required'], $this->classesOf($html, 'tedi-label--required'));
        $panel = $this->tag($html, 'class="tedi-map-dropdown ');
        $this->assertSame(['tedi-map-dropdown', 'tedi-map-dropdown--column'], $this->classesOf($panel));

        // The trigger shows the selected icon, redrawn client-side.
        $this->assertMatchesRegularExpression('#data-name="icon" x-text="selectedVisual\(\)\.icon \|\| \'\'"\s*>location_on</tedi-icon>#', $html);

        // Labelled options: no swatch and no aria-label (the text names them).
        $this->assertStringNotContainsString('tedi-color-and-icon-picker__visual ', $html);
        $this->assertStringNotContainsString('aria-label="Punkt"', $html);
        $this->assertMatchesRegularExpression('#<div class="tedi-color-and-icon-picker__dropdown-item">\s*<tedi-icon[^>]*class="[^"]*tedi-visual-option__icon"[^>]*>location_on</tedi-icon>\s*Punkt\s*</div>#', $html);
    }

    public function test_map_icon_picker_swatches_use_secondary_icons(): void
    {
        $html = Blade::render('<tedi:map-color-and-icon-picker type="icon" name="i" :options="[[\'value\' => \'home\', \'icon\' => \'home\', \'label\' => \'Home\']]" />');

        $this->assertSame(['tedi-color-and-icon-picker__visual', 'tedi-color-and-icon-picker__visual--active', 'tedi-color-and-icon-picker__visual--icon'], $this->classesOf($html, 'tedi-color-and-icon-picker__visual'));
        $this->assertMatchesRegularExpression('#class="[^"]*tedi-icon--color-secondary"[^>]*data-name="icon"\s*>home</tedi-icon>#', $html);
    }

    public function test_map_color_picker_inline(): void
    {
        $html = $this->colorPicker('show-inline selected-value="orange"');

        $this->assertStringNotContainsString('tedi-map-dropdown', $html);
        $this->assertMatchesRegularExpression('#<label class="tedi-label tedi-label--secondary" for="color-selector" id="color-selector-label">#', $html);
        $list = $this->tag($html, 'tedi-color-and-icon-picker__inline');
        $this->assertSame(['tedi-color-and-icon-picker__wrapper', 'tedi-color-and-icon-picker__inline'], $this->classesOf($list));
        $this->assertStringContainsString('role="listbox"', $list);
        $this->assertStringContainsString('aria-labelledby="color-selector-label"', $list);

        $orange = $this->tag($html, 'aria-label="Orange"');
        $this->assertSame(['tedi-color-and-icon-picker__visual', 'tedi-color-and-icon-picker__visual--active', 'tedi-color-and-icon-picker__visual--color'], $this->classesOf($orange));
        $this->assertStringContainsString('style="background-color: #f97316"', $orange);
        $this->assertStringContainsString('role="option"', $orange);
        $this->assertStringContainsString('aria-selected="true"', $orange);
        $this->assertStringContainsString('aria-selected="false"', $this->tag($html, 'aria-label="Red"'));
    }

    public function test_map_color_picker_styles_are_compiled(): void
    {
        $css = file_get_contents(__DIR__.'/../../dist/tedi.css');

        $this->assertStringContainsString('.tedi-color-and-icon-picker__visual--selected{', $css);
        $this->assertStringContainsString('--selected-option-width: 36px', $css);
        // After the `noStyle` reset, so the trigger's padding and border win.
        $this->assertGreaterThan(strpos($css, '.tedi-btn--no-style{'), strpos($css, '.tedi-color-and-icon-picker{'));
    }

    // -- Directions -------------------------------------------------------------------

    private function directions(int $count = 2, string $attributes = ''): string
    {
        $items = '';
        for ($i = 1; $i <= $count; $i++) {
            $items .= '<tedi:map-directions-item id="'.$i.'" wire:key="stop-'.$i.'"><input placeholder="Punkt '.$i.'"></tedi:map-directions-item>';
        }

        return Blade::render('<tedi:map-directions '.$attributes.'>'.$items.'</tedi:map-directions>');
    }

    public function test_map_directions_markup_matches_upstream(): void
    {
        $html = $this->directions(2, 'class="mine" x-on:tedi:change="save($event.detail.ids)"');

        $root = $this->tag($html, 'data-tedi-map-directions\b(?!-)');
        $this->assertStringContainsString('style="display: contents"', $root);
        $this->assertStringContainsString('x-data="tediMapDirections"', $root);
        $this->assertStringContainsString('x-on:tedi:change="save($event.detail.ids)"', $root);
        $this->assertStringContainsString('x-on:pointerdown="pointerdown($event)"', $root);
        $this->assertStringContainsString('x-on:keydown="keydown($event)"', $root);
        $this->assertStringNotContainsString('mine', $root);

        $this->assertSame(['tedi-directions', 'mine'], $this->classesOf($html, 'tedi-directions'));
        $this->assertStringContainsString('<div class="tedi-directions__items"><div class="tedi-directions__item-wrapper" wire:key="stop-1" data-tedi-map-directions-item="1">', $html);

        // Two stops: the swap button shows, React's icon-only neutral Button.
        $this->assertMatchesRegularExpression('#<div x-show="count === 2"\s*>\s*<button#', $html);
        $swap = $this->tag($html, 'aria-label="Vaheta asukohad"');
        $this->assertSame(['tedi-button', 'no-print', 'tedi-button--neutral', 'tedi-button--default', 'tedi-button--icon-only'], $this->classesOf($swap));
        $this->assertStringContainsString('x-on:click="swap()"', $swap);
        $this->assertMatchesRegularExpression('#style="--_tedi-icon-size: var\(--icon-03\)"[^>]*>swap_vert</tedi-icon>#', $html);
        $this->assertStringNotContainsString('tedi-directions__swap', $html);

        // dnd-kit's instructions, named by every handle, and its live region.
        preg_match('#<div id="(tedi-map-directions-instructions-[0-9a-f]+)" style="display: none;">\s*To pick up a draggable item, press the space bar\.#', $html, $instructions);
        $this->assertNotEmpty($instructions);
        $this->assertSame(2, substr_count($html, 'aria-describedby="'.$instructions[1].'"'));
        $live = $this->tag($html, 'data-tedi-map-directions-live');
        $this->assertStringContainsString('role="status"', $live);
        $this->assertStringContainsString('aria-live="assertive"', $live);
        $this->assertStringContainsString('aria-atomic="true"', $live);
        $this->assertStringContainsString('wire:ignore', $live);
        $this->assertStringContainsString('clip-path: inset(100%)', $live);
    }

    public function test_map_directions_swap_button_only_with_two_items(): void
    {
        foreach ([0, 1, 3] as $count) {
            $html = $this->directions($count);
            $this->assertMatchesRegularExpression('#<div x-show="count === 2"\s+style="display: none"\s*>#', $html, (string) $count);
        }
    }

    public function test_map_directions_item_markup_matches_upstream(): void
    {
        $html = $this->directions(1);

        $this->assertSame(['tedi-directions__item-wrapper'], $this->classesOf($html, 'tedi-directions__item-wrapper'));
        $this->assertSame(['tedi-directions__item'], $this->classesOf($html, 'tedi-directions__item'));
        $this->assertMatchesRegularExpression('#<div class="tedi-directions__content">\s*<input placeholder="Punkt 1">\s*<div\s+class="tedi-directions__drag-icon"#', $html);

        $handle = $this->tag($html, 'tedi-directions__drag-icon');
        foreach (['role="button"', 'tabindex="0"', 'aria-disabled="false"', 'aria-roledescription="sortable"', 'data-tedi-map-directions-handle'] as $attribute) {
            $this->assertStringContainsString($attribute, $handle);
        }
        $this->assertStringNotContainsString('aria-pressed', $handle);
        $icon = $this->tag($html, '>?drag_indicator|tedi-icon--bg-brand-secondary');
        $this->assertSame(['notranslate', 'material-symbols', 'material-symbols--outlined', 'tedi-icon', 'tedi-icon--color-primary', 'tedi-icon--bg', 'tedi-icon--bg-brand-secondary'], $this->classesOf($icon));
        $this->assertStringContainsString('--_tedi-icon-size: var(--icon-01); --_tedi-icon-bg-padding: calc(var(--icon-01) / 2)', $icon);

        $remove = $this->tag($html, 'tedi-directions__remove');
        $this->assertSame(['no-print', 'tedi-closing-button', 'tedi-closing-button--small', 'tedi-directions__remove'], $this->classesOf($remove));
        $this->assertStringContainsString('aria-label="Remove"', $remove);
        $this->assertStringNotContainsString('title=', $remove);
        $this->assertStringContainsString('data-tedi-map-directions-remove', $remove);
        $this->assertStringContainsString('--_tedi-icon-size: var(--icon-03)', $html);
    }

    public function test_map_directions_styles_load_scoped(): void
    {
        $css = file_get_contents(__DIR__.'/../../dist/tedi.css');

        $this->assertStringContainsString('[data-tedi-map-directions] .tedi-directions{', $css);
        $this->assertStringContainsString('[data-tedi-map-directions]{--stepper-item-vertical-line: #d2d3d8}', $css);
        $this->assertStringContainsString('.tedi-theme--dark [data-tedi-map-directions]{--stepper-item-vertical-line: inherit}', $css);
        // React's `:root` stepper tokens never reach core's steppers.
        $this->assertStringContainsString('[data-tedi-map-directions] :root{', $css);
        $this->assertDoesNotMatchRegularExpression('/(^|[},]):root\{--stepper-step-selected-border: #004277/', $css);
        $this->assertDoesNotMatchRegularExpression('/(^|[},])\.tedi-directions\b/', $css);
    }
}
