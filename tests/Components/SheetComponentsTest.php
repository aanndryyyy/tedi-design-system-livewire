<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Class-string parity for angular/tedi/components/overlay/sheet. Expected
 * class strings come from each part's `host` bindings and from
 * sheet.component.html / sheet-header.component.html.
 */
class SheetComponentsTest extends TestCase
{
    private function sheet(string $content, string $sheetAttributes = ''): string
    {
        return Blade::render('<tedi:sheet '.$sheetAttributes.'>'
            .'<tedi:sheet-trigger><button type="button">Ava</button></tedi:sheet-trigger>'
            .$content
            .'</tedi:sheet>');
    }

    /** The opening tag of the first element whose attributes match. */
    private function tag(string $html, string $pattern): string
    {
        $this->assertSame(1, preg_match('/<[a-z0-9-]+\b(?=[^>]*'.$pattern.')[^>]*>/s', $html, $match), 'No element matches '.$pattern);

        return $match[0];
    }

    private function js(): string
    {
        return file_get_contents(__DIR__.'/../../resources/js/src/sheet.js');
    }

    /** host: { class: "tedi-sheet" } — `display: contents` in the stylesheet. */
    public function test_sheet_root_is_the_tedi_sheet_host(): void
    {
        $html = $this->sheet('<tedi:sheet-content>x</tedi:sheet-content>', 'id="s"');

        $this->assertMatchesRegularExpression('/<div class="tedi-sheet" id="s" x-data="tediSheet\(/', $html);
        $this->assertStringContainsString('x-ref="trigger"', $html);
        $this->assertStringContainsString('x-on:click="activateFromTrigger(true)"', $html);
    }

    /** tediSheetTrigger's `toggle` input: off, a second click leaves the sheet open. */
    public function test_trigger_toggle_input(): void
    {
        $html = Blade::render('<tedi:sheet><tedi:sheet-trigger :toggle="false"><button type="button">Ava</button></tedi:sheet-trigger></tedi:sheet>');
        $this->assertStringContainsString('x-on:click="activateFromTrigger(false)"', $html);
        $this->assertStringNotContainsString('toggle="', $html);

        // Upstream's activateFromTrigger(): a grouped sheet open behind another is brought forward.
        $this->assertMatchesRegularExpression('/if \(group && this\.open && !this\.presented\) \{\s*group\.activate\(key\);\s*\} else if \(toggle !== false \|\| !this\.open\) \{\s*this\.toggle\(\);/', $this->js());
    }

    /** Closed: still in the DOM (CONVENTIONS.md §8), the overlay `hidden`, `closed`. */
    public function test_closed_sheet_is_in_the_dom_and_hidden(): void
    {
        $html = $this->sheet('<tedi:sheet-content>x</tedi:sheet-content>');

        $this->assertSame(['tedi-sheet__overlay'], $this->classesOf($html, 'tedi-sheet__overlay'));
        $this->assertMatchesRegularExpression('/class="tedi-sheet__overlay"\s+hidden\s/', $html);
        $this->assertHasClass('tedi-sheet__panel', $html, on: 'tedi-sheet__panel');
        $this->assertDoesNotMatchRegularExpression('/role="dialog"[^>]*\shidden\s/', $html);
        $this->assertSame(2, substr_count($html, 'data-status="closed"'));
        $this->assertStringContainsString('x-bind:hidden="status === \'closed\'"', $html);
        // The CDK pane's job: fixed over the viewport.
        $this->assertStringContainsString('style="position: fixed; inset: 0; z-index: var(--z-index-modal)"', $html);
    }

    public function test_open_sheet_renders_the_open_state(): void
    {
        $html = $this->sheet('<tedi:sheet-content>x</tedi:sheet-content>', 'open');

        $this->assertDoesNotMatchRegularExpression('/class="tedi-sheet__overlay"\s+hidden\s/', $html);
        $this->assertSame(2, substr_count($html, 'data-status="open"'));
    }

    public function test_panel_carries_upstreams_attributes(): void
    {
        $html = $this->sheet('<tedi:sheet-content id="p" panel-class="mine">x</tedi:sheet-content>');
        $panel = $this->tag($html, 'id="p"');

        $this->assertStringContainsString('tabindex="-1"', $panel);
        $this->assertStringContainsString('role="dialog"', $panel);
        $this->assertStringContainsString('aria-modal="true"', $panel);
        $this->assertSame(['tedi-sheet__panel', 'mine', 'tedi-sheet__panel--draggable'], $this->classesOf($html, 'tedi-sheet__panel'));
        // The trigger points at the panel id while open.
        $this->assertStringContainsString("trigger.setAttribute('aria-controls', panel.id)", $this->js());
    }

    public function test_content_modifiers(): void
    {
        $default = $this->sheet('<tedi:sheet-content>x</tedi:sheet-content>');
        $this->assertHasClass('tedi-sheet__panel--draggable', $default, on: 'tedi-sheet__panel');
        $this->assertMissingClass('tedi-sheet__panel--padding-small', $default, on: 'tedi-sheet__panel');
        $this->assertMissingClass('tedi-sheet__overlay--no-overlay', $default, on: 'tedi-sheet__overlay');
        $this->assertStringContainsString('<div class="tedi-sheet__handle-zone" aria-hidden="true"><span class="tedi-sheet__handle"></span></div>', $default);

        $tuned = $this->sheet('<tedi:sheet-content padding="small" :show-handle="false" :show-overlay="false">x</tedi:sheet-content>');
        $this->assertHasClass('tedi-sheet__panel--padding-small', $tuned, on: 'tedi-sheet__panel');
        $this->assertMissingClass('tedi-sheet__panel--draggable', $tuned, on: 'tedi-sheet__panel');
        $this->assertHasClass('tedi-sheet__overlay--no-overlay', $tuned, on: 'tedi-sheet__overlay');
        $this->assertStringNotContainsString('tedi-sheet__handle-zone', $tuned);
    }

    /** showBackdrop = showOverlay && !collapsed. */
    public function test_backdrop_is_hidden_while_collapsed(): void
    {
        $collapsed = $this->sheet('<tedi:sheet-content>x</tedi:sheet-content>', 'open collapsed');
        $this->assertHasClass('tedi-sheet__overlay--no-overlay', $collapsed, on: 'tedi-sheet__overlay');
        $this->assertStringContainsString("'tedi-sheet__overlay--no-overlay': collapsed", $collapsed);

        $hidden = $this->sheet('<tedi:sheet-content :show-overlay="false">x</tedi:sheet-content>', 'open');
        $this->assertStringContainsString("'tedi-sheet__overlay--no-overlay': true", $hidden);
    }

    public function test_panel_grabbing_cursor_native_drag_guard_and_closing_inert(): void
    {
        $html = $this->sheet('<tedi:sheet-content>x</tedi:sheet-content>');
        $this->assertStringContainsString('x-bind:class="{ \'tedi-sheet__panel--grabbing\': grabbing }"', $html);
        $this->assertStringContainsString('x-on:dragstart="nativeDragStart($event)"', $html);
        $this->assertStringContainsString('x-on:contextmenu="resetDrag()"', $html);
        $this->assertStringContainsString('x-bind:inert="status === \'close\'"', $html);
        $this->assertStringContainsString('x-on:click="onOverlayClick($event)"', $html);
        // The panel is handed to tediSheet, so a scope nested around the content does not hide it.
        $this->assertStringContainsString('x-init="register(', $html);
        $this->assertMatchesRegularExpression('/x-init="register\(.*, \$el\)"/', $html);

        $this->assertMatchesRegularExpression('/this\.grabbing = true;\s*\/\/[^\n]*\n[^\n]*\n\s*try \{\s*currentTarget\.setPointerCapture/s', $this->js());
    }

    /** [class.tedi-sheet__panel--radius-card] / [class.tedi-sheet__panel--radius-none]. */
    public function test_radius_classes(): void
    {
        $this->assertSame(['tedi-sheet__panel', 'tedi-sheet__panel--draggable'],
            $this->classesOf($this->sheet('<tedi:sheet-content>x</tedi:sheet-content>'), 'tedi-sheet__panel'));
        $this->assertHasClass('tedi-sheet__panel--radius-card',
            $this->sheet('<tedi:sheet-content radius="card">x</tedi:sheet-content>'), on: 'tedi-sheet__panel');
        $this->assertHasClass('tedi-sheet__panel--radius-none',
            $this->sheet('<tedi:sheet-content radius="none">x</tedi:sheet-content>'), on: 'tedi-sheet__panel');
        $this->assertStringNotContainsString('--tedi-sheet-radius',
            $this->sheet('<tedi:sheet-content radius="card">x</tedi:sheet-content>'));
    }

    public function test_heights_and_snap_points(): void
    {
        $max = $this->sheet('<tedi:sheet-content max-height="32rem" min-height="10rem">x</tedi:sheet-content>');
        $this->assertStringContainsString('max-height: 32rem', $max);
        $this->assertStringContainsString('min-height: 10rem', $max);

        // min-height is not applied while collapsed.
        $collapsed = $this->sheet('<tedi:sheet-content min-height="10rem">x</tedi:sheet-content>', 'collapsed');
        $this->assertStringNotContainsString('min-height: 10rem', explode('x-init', $collapsed)[0]);

        // Snap points cap the height at the tallest and open at it by default…
        $snaps = $this->sheet('<tedi:sheet-content :snap-points="[0.9, 0.4]" max-height="32rem">x</tedi:sheet-content>');
        $this->assertStringContainsString('max-height: 90dvh', $snaps);
        $this->assertStringContainsString('height: 90dvh', $snaps);
        $this->assertStringNotContainsString('32rem', explode('x-init', $snaps)[0]);

        // …or at the requested index into the sorted list.
        $low = $this->sheet('<tedi:sheet-content :snap-points="[0.4, 0.9]" :default-snap-point="0">x</tedi:sheet-content>');
        $this->assertStringContainsString('height: 40dvh', $low);

        // snapPointChange.
        $this->assertStringContainsString("new CustomEvent('tedi-sheet:snap-point-change', { detail: { snapPoint: snaps[nearest] }, bubbles: true })", $this->js());
    }

    public function test_keep_mounted_is_accepted_and_changes_nothing(): void
    {
        $this->assertSame(
            $this->sheet('<tedi:sheet-content id="p">x</tedi:sheet-content>'),
            $this->sheet('<tedi:sheet-content id="p" keep-mounted>x</tedi:sheet-content>'),
        );
    }

    public function test_dialog_is_named_by_the_header_title(): void
    {
        $html = $this->sheet('<tedi:sheet-content><tedi:sheet-header title="Seaded" /></tedi:sheet-content>');

        preg_match('/<h3[^>]*id="([^"]+)"/', $html, $match);
        $this->assertNotEmpty($match);
        $this->assertStringContainsString('aria-labelledby="'.$match[1].'"', $html);

        $labelled = $this->sheet('<tedi:sheet-content aria-label="Seaded">x</tedi:sheet-content>');
        $this->assertStringContainsString('aria-label="Seaded"', $labelled);
        $this->assertStringNotContainsString('aria-labelledby', $labelled);

        // Custom header content: the sheet is labelled by the consumer.
        $custom = $this->sheet('<tedi:sheet-content aria-labelledby="t"><tedi:sheet-header title="Peidus">'
            .'<x-slot:content><h3 id="t">Seaded</h3></x-slot:content></tedi:sheet-header></tedi:sheet-content>');
        $this->assertStringContainsString('aria-labelledby="t"', $custom);
        $this->assertStringNotContainsString('Peidus', $custom);
    }

    /** The dismiss buttons are the panel's first and last children, labelled `close`. */
    public function test_role_and_dismiss_buttons(): void
    {
        $alert = $this->sheet('<tedi:sheet-content>x</tedi:sheet-content>', 'role="alertdialog"');
        $this->assertStringContainsString('role="alertdialog"', $alert);
        $this->assertStringContainsString('aria-modal="true"', $alert);
        // Hidden while docked in a group, where upstream drops the focus trap and them.
        $dismiss = '<button type="button" tabindex="-1" class="tedi-sheet__dismiss sr-only" x-bind:hidden="! trapFocusActive" x-on:click="close()">Close</button>';
        $this->assertSame(2, substr_count($alert, $dismiss));
        $this->assertMatchesRegularExpression('/x-on:dragstart="nativeDragStart\(\$event\)"\s*>\s*'.preg_quote($dismiss, '/').'\s*<div class="tedi-sheet__handle-zone"/', $alert);
        $this->assertMatchesRegularExpression('/x\s*'.preg_quote($dismiss, '/').'\s*<\/div>\s*<\/div>/', $alert);

        $docked = $this->sheet('<tedi:sheet-content :trap-focus="false">x</tedi:sheet-content>');
        $this->assertStringContainsString('aria-modal="false"', $docked);
        // aria-modal follows trapFocus(), which a docked grouped sheet turns off.
        $this->assertStringContainsString('x-bind:aria-modal="trapFocusActive ? \'true\' : \'false\'"', $docked);
        $this->assertStringNotContainsString('tedi-sheet__dismiss', $docked);

        $off = $this->sheet('<tedi:sheet-content :visually-hidden-dismiss="false">x</tedi:sheet-content>');
        $this->assertStringNotContainsString('tedi-sheet__dismiss', $off);
    }

    public function test_header_variants_and_title_position(): void
    {
        $plain = Blade::render('<tedi:sheet-header title="Seaded" />');
        $this->assertSame(['tedi-sheet-header', 'tedi-sheet-header--default'], $this->classesOf($plain, 'tedi-sheet-header'));
        $this->assertStringNotContainsString('tedi-closing-button', $plain);
        $this->assertSame(['tedi-text--inherit', 'tedi-text--h6', 'tedi-sheet-header__title'], $this->classesOf($plain, 'tedi-sheet-header__title'));
        $this->assertStringContainsString('<h3', $plain);

        $brand = Blade::render('<tedi:sheet-header title="Seaded" variant="brand" close-button />');
        $this->assertSame(['tedi-sheet-header', 'tedi-sheet-header--brand'], $this->classesOf($brand, 'tedi-sheet-header'));
        // The stylesheet recolours the closing button on the brand header.
        $this->assertHasClass('tedi-sheet-header__close', $brand, on: 'tedi-closing-button');
        $this->assertStringContainsString('x-on:click="close()"', $brand);
        $this->assertStringNotContainsString('neutral-inverted', $this->tag($brand, 'tedi-closing-button'));

        $center = Blade::render('<tedi:sheet-header title="Seaded" title-position="center" heading-level="h2" />');
        $this->assertSame(['tedi-sheet-header', 'tedi-sheet-header--default', 'tedi-sheet-header--center'], $this->classesOf($center, 'tedi-sheet-header'));
        $this->assertStringContainsString('<h2', $center);
    }

    public function test_header_layout_slots_and_collapse_toggle(): void
    {
        $html = Blade::render(
            '<tedi:sheet-header title="Teated" variant="brand" collapsible>'
            .'<x-slot:start>S</x-slot:start> <x-slot:end>E</x-slot:end> <x-slot:actions>A</x-slot:actions> '
            .'</tedi:sheet-header>'
        );

        $this->assertHasClass('tedi-sheet-header__layout', $html, on: 'tedi-sheet-header__layout');
        $this->assertStringContainsString('<div class="tedi-sheet-header__start">S</div>', $html);
        $this->assertHasClass('tedi-sheet-header__actions', $html, on: 'tedi-sheet-header__actions');
        // Angular 11 dropped the stylesheet's flip of the toggle: it expands up instead,
        // and its now unstyled `tedi-sheet-header__collapse-toggle` class is omitted (§4).
        $this->assertMissingClass('tedi-sheet-header__collapse-toggle', $html, on: 'tedi-collapse-button');
        $this->assertHasClass('tedi-collapse-button--inverted', $html, on: 'tedi-collapse-button');
        $this->assertStringContainsString('>expand_less</tedi-icon>', $html);
        $this->assertStringContainsString('expanded = ! expanded', $html);
        $this->assertStringNotContainsString('tedi-closing-button', $html);
        // Upstream's order inside the action group: end, collapse, actions, close.
        $this->assertMatchesRegularExpression('/E.*tedi-collapse-button.*A/s', $html);

        // The end slot sits in a contents wrapper, so it can move to the docked end column.
        $this->assertStringContainsString('<span data-tedi-contents data-tedi-sheet-header-end>E</span>', $html);
        // Upstream's wrapper around the layout, `display: contents` until docked.
        $this->assertMatchesRegularExpression('/<div class="tedi-sheet-header__center">\s*<div class="tedi-sheet-header__layout">/', $html);

        // The start column is always rendered, and empty — the stylesheet hides `:empty`.
        $untitled = Blade::render('<tedi:sheet-header />');
        $this->assertStringContainsString('<div class="tedi-sheet-header__start"></div>', $untitled);
        $this->assertStringNotContainsString('tedi-sheet-header__title', $untitled);
    }

    public function test_header_custom_content_replaces_the_layout(): void
    {
        $html = Blade::render('<tedi:sheet-header title="Peidus"><x-slot:content class="flex gap-2">Oma sisu</x-slot:content></tedi:sheet-header>');
        $this->assertStringContainsString('<div tedi-sheet-header-content class="flex gap-2">Oma sisu</div>', $html);
        $this->assertStringNotContainsString('Peidus', $html);
        $this->assertStringNotContainsString('tedi-sheet-header__layout', $html);

        // The React-era default slot still works.
        $legacy = Blade::render('<tedi:sheet-header title="Peidus">Oma sisu</tedi:sheet-header>');
        $this->assertStringContainsString('<div tedi-sheet-header-content>Oma sisu</div>', $legacy);
        $this->assertStringNotContainsString('Peidus', $legacy);
    }

    public function test_body_padding_and_collapse(): void
    {
        $body = Blade::render('<tedi:sheet-body>x</tedi:sheet-body>');
        $this->assertSame(['tedi-sheet-body'], $this->classesOf($body, 'tedi-sheet-body'));
        $this->assertStringContainsString('x-bind:hidden="collapsed"', $body);

        $flush = Blade::render('<tedi:sheet-body padding="none">x</tedi:sheet-body>');
        $this->assertSame(['tedi-sheet-body', 'tedi-sheet-body--no-padding'], $this->classesOf($flush, 'tedi-sheet-body'));

        // Collapsed sheets render the body hidden, not removed.
        $collapsed = $this->sheet('<tedi:sheet-content><tedi:sheet-body>x</tedi:sheet-body></tedi:sheet-content>', 'open collapsed');
        $this->assertMatchesRegularExpression('/<div\s+hidden\s+class="tedi-sheet-body"/', $collapsed);
    }

    public function test_footer_alignment_full_width_and_end_items(): void
    {
        foreach (['left', 'center', 'right'] as $align) {
            $html = Blade::render('<tedi:sheet-footer align="'.$align.'">x</tedi:sheet-footer>');
            $this->assertSame(['tedi-sheet-footer', 'tedi-sheet-footer--'.$align], $this->classesOf($html, 'tedi-sheet-footer'));
        }

        // Children are the footer's own: the stylesheet's rules are direct-child selectors.
        $html = Blade::render('<tedi:sheet-footer full-width><tedi:button>A</tedi:button><tedi:button tedi-sheet-footer-end>B</tedi:button></tedi:sheet-footer>');
        $this->assertSame(['tedi-sheet-footer', 'tedi-sheet-footer--left', 'tedi-sheet-footer--full-width'], $this->classesOf($html, 'tedi-sheet-footer'));
        $this->assertMatchesRegularExpression('/x-bind:hidden="collapsed"\s*><button/', $html);
        $this->assertMatchesRegularExpression('/<button\s[^>]*tedi-sheet-footer-end/', $html);

        // The deprecated `end` slot becomes one end element.
        $legacy = Blade::render('<tedi:sheet-footer>x<x-slot:end>Rohkem</x-slot:end> </tedi:sheet-footer>');
        $this->assertStringContainsString('<div tedi-sheet-footer-end style="display: flex; gap: var(--button-gutter-x); align-items: center">Rohkem</div>', $legacy);
    }

    public function test_close_marks_its_child(): void
    {
        $html = Blade::render('<tedi:sheet-close><button type="button">Tühista</button></tedi:sheet-close>');
        $this->assertSame('<button data-tedi-sheet-close type="button">Tühista</button>', trim($html));

        // Attributes go onto the child, so `tedi-sheet-footer-end` reaches the footer's child.
        $end = Blade::render('<tedi:sheet-close tedi-sheet-footer-end><tedi:button>X</tedi:button></tedi:sheet-close>');
        $this->assertMatchesRegularExpression('/^<button data-tedi-sheet-close tedi-sheet-footer-end="tedi-sheet-footer-end"\s/', trim($end));

        // Text first: nothing to mark, so a contents wrapper carries the marker.
        $text = Blade::render('<tedi:sheet-close>Sulge</tedi:sheet-close>');
        $this->assertMatchesRegularExpression('/^<span\s+data-tedi-contents data-tedi-sheet-close>Sulge<\/span>$/', trim($text));

        // `class` / `style` would shadow the child's own, so they go on a wrapper.
        $styled = Blade::render('<tedi:sheet-closer class="x"><button type="button" class="y">Tühista</button></tedi:sheet-closer>');
        $this->assertMatchesRegularExpression('/^<span\s+class="x" data-tedi-contents data-tedi-sheet-close><button type="button" class="y">/', trim($styled));

        $this->assertStringContainsString("target.closest('[data-tedi-sheet-close]')", $this->js());
    }

    public function test_closer_is_a_deprecated_alias_of_close(): void
    {
        $this->assertSame(
            Blade::render('<tedi:sheet-close><button type="button">Tühista</button></tedi:sheet-close>'),
            Blade::render('<tedi:sheet-closer><button type="button">Tühista</button></tedi:sheet-closer>'),
        );
    }

    public function test_behaviour_follows_upstream(): void
    {
        $js = $this->js();

        // The drag zone is the handle and Angular's header class.
        $this->assertStringContainsString("var DRAG_ZONE_SELECTOR = '.tedi-sheet__handle-zone, .tedi-sheet-header';", $js);
        // Escape without modifiers.
        $this->assertStringContainsString("event.key === 'Escape' && !hasModifierKey(event)", $js);
        // cdkFocusInitial, then the first tabbable element.
        $this->assertStringContainsString("panel.querySelector('[cdkFocusInitial], [cdkfocusinitial]')", $js);
        // Focus returns only while it is in the sheet or lost.
        $this->assertStringContainsString('if (active && active !== document.body && !(panel && panel.contains(active))) return;', $js);
    }

    /** sheet-group.directive.ts: a marker element with the group's behaviour. */
    public function test_sheet_group_wraps_sheets(): void
    {
        $html = Blade::render('<tedi:sheet-group class="flex gap-3">'
            .'<tedi:sheet><tedi:sheet-trigger><button type="button">A</button></tedi:sheet-trigger><tedi:sheet-content><tedi:sheet-header title="A" /></tedi:sheet-content></tedi:sheet>'
            .'<tedi:sheet><tedi:sheet-trigger><button type="button">B</button></tedi:sheet-trigger><tedi:sheet-content><tedi:sheet-header title="B" /></tedi:sheet-content></tedi:sheet>'
            .'</tedi:sheet-group>');

        $this->assertMatchesRegularExpression('/^<div class="flex gap-3" data-tedi-sheet-group x-data="tediSheetGroup">/', trim($html));
        $this->assertSame(2, substr_count($html, 'x-data="tediSheet('));

        $entry = file_get_contents(__DIR__.'/../../resources/js/tedi.js');
        $this->assertStringContainsString("Alpine.data('tediSheetGroup', sheetGroup);", $entry);
    }

    /** sheet-header.component.html: the group navigation, server-rendered as a template. */
    public function test_header_navigation_template(): void
    {
        $default = Blade::render('<tedi:sheet-header title="Mõõtmine" />');
        preg_match('/<h3[^>]*id="([^"]+)"/', $default, $title);
        $positionId = $title[1].'-position';

        $this->assertStringContainsString('x-effect="headerLayout($el)"', $default);
        $this->assertMatchesRegularExpression('/<template data-tedi-sheet-header-navigation>.*<\/template>/s', $default);
        foreach (['previous' => ['Previous sheet', 'arrow_back'], 'next' => ['Next sheet', 'arrow_forward']] as $direction => [$label, $icon]) {
            $arrow = $this->tag($default, 'data-sheet-navigation="'.$direction.'"');
            $this->assertSame(['tedi-button', 'no-print', 'tedi-button--neutral', 'tedi-button--default', 'tedi-button--icon-only'], $this->classesOf($arrow));
            $this->assertStringContainsString('aria-label="'.$label.'"', $arrow);
            $this->assertStringContainsString('aria-describedby="'.$positionId.'"', $arrow);
            $this->assertStringContainsString('x-on:click="move(\''.$direction.'\')"', $arrow);
            $this->assertStringContainsString('>'.$icon.'</tedi-icon>', $default);
        }
        $this->assertStringContainsString('<span class="tedi-sheet-header__position"><span class="tedi-text--secondary text-small" aria-hidden="true"></span>', $default);
        $this->assertStringContainsString('<span class="sr-only" id="'.$positionId.'"></span>', $default);
        // The position label, with placeholders headerLayout() fills in.
        $this->assertStringContainsString('&quot;positionLabel&quot;:&quot;Sheet __CURRENT__ of __TOTAL__&quot;', $default);
        $this->assertStringContainsString('&quot;dockedCloseButton&quot;:false', $default);

        // Brand: inverted arrows, white position.
        $brand = Blade::render('<tedi:sheet-header title="Mõõtmine" variant="brand" title-position="center" docked-close-button close-button />');
        $this->assertHasClass('tedi-button--neutral-inverted', $this->tag($brand, 'data-sheet-navigation="next"'));
        $this->assertStringContainsString('<span class="tedi-text--white text-small" aria-hidden="true"></span>', $brand);
        $this->assertStringContainsString('&quot;titlePosition&quot;:&quot;center&quot;,&quot;dockedCloseButton&quot;:true', $brand);
        // headerLayout() finds the close button by its marker.
        $this->assertStringContainsString('data-tedi-sheet-header-close', $this->tag($brand, 'tedi-closing-button'));
    }

    /** The grouped layouts and the state they follow, upstream's host bindings. */
    public function test_group_behaviour_follows_upstream(): void
    {
        $js = $this->js();

        // presented(), navigation(), dockedInGroup, trapFocus(), lockScroll().
        $this->assertStringContainsString('return this.open && (!group || group.state.active === key);', $js);
        $this->assertStringContainsString('return index < 0 ? null : { position: index + 1, total: sheets.length };', $js);
        $this->assertStringContainsString('return this.content.trapFocus !== false && !this.dockedInGroup;', $js);
        $this->assertStringContainsString('return this.content.lockScroll !== false && !this.dockedInGroup;', $js);
        // Host classes: --center only undocked, --multiple, --docked, --docked-center.
        $this->assertStringContainsString("classes.toggle('tedi-sheet-header--center', parts.options.titlePosition === 'center' && !docked);", $js);
        $this->assertStringContainsString("classes.toggle('tedi-sheet-header--multiple', !!navigation && !docked);", $js);
        $this->assertStringContainsString("classes.toggle('tedi-sheet-header--docked-center', mode === 'docked-center');", $js);
        // docked = navigation && collapsed && !customContent.
        $this->assertStringContainsString('var docked = !!navigation && collapsed && !parts.custom;', $js);
        // The close button stays while docked only with dockedCloseButton.
        $this->assertStringContainsString('if (parts.close && (!docked || parts.options.dockedCloseButton)) actions.push(parts.close);', $js);
        // The group: arrows wrap; closing the active sheet selects the next, or the previous if it was last.
        $this->assertStringContainsString('var index = (sheets.indexOf(state.active) + offset + sheets.length) % sheets.length;', $js);
        $this->assertStringContainsString('state.active = sheets.length ? sheets[Math.min(index, sheets.length - 1)] : null;', $js);
        // Docked in a group: outside presses and the backdrop leave it open; Escape only from inside while collapsed.
        $this->assertStringContainsString('if (!this.presented || this.dockedInGroup || cfg.closeOnBackdropClick === false || startedInside) return;', $js);
        $this->assertStringContainsString('(!self.collapsed || fromInside)', $js);
        // Another group member's trigger switches sheets instead of closing this one.
        $this->assertStringContainsString('if (group ? group.isTrigger(target) : rootElement._tediSheet.containsTrigger(target)) return;', $js);
    }

    /** The grouped layouts' classes are applied from JS, so the matrix cannot harvest them. */
    public function test_grouped_header_classes_exist_in_the_stylesheet(): void
    {
        $css = file_get_contents(__DIR__.'/../../dist/tedi.css');
        foreach ([
            'tedi-sheet-header--multiple', 'tedi-sheet-header--docked', 'tedi-sheet-header--docked-center',
            'tedi-sheet-header__navigation', 'tedi-sheet-header__navigation-group', 'tedi-sheet-header__edge',
            'tedi-sheet-header__end', 'tedi-sheet-header__center', 'tedi-sheet-header__position', 'text-extra-small',
        ] as $class) {
            $this->assertMatchesRegularExpression('/\.'.preg_quote($class, '/').'(?![\w-])/', $css, $class);
            $this->assertStringContainsString($class, $this->js(), $class);
        }
    }

    /** #979: reopened while closing, it slides back from where it is. */
    public function test_reopen_while_closing_does_not_restart_the_slide(): void
    {
        $this->assertStringContainsString("this.status = (group && group.state.switching) || this.status === 'close' ? 'open' : 'initial';", $this->js());
    }

    /** #977: the drag offset is a custom property the table of contents' panel also reads. */
    public function test_drag_offset_is_a_custom_property(): void
    {
        $js = $this->js();
        $this->assertStringContainsString("style['--tedi-sheet-drag-offset'] = this.dragOffset + 'px';", $js);
        $this->assertStringNotContainsString("translateY(' + this.dragOffset", $js);
        $this->assertStringContainsString('export var DRAG_EXPAND_THRESHOLD = 40;', $js);
    }

    public function test_trigger_aria_is_reapplied_after_a_livewire_morph(): void
    {
        // The trigger is the consumer's element, so tediSheet writes its ARIA
        // from JS; Livewire's morph strips it, so the hook must restore it and
        // be unregistered on destroy.
        $js = $this->js();

        $this->assertStringContainsString("livewire.hook('morph.updated'", $js);
        $this->assertStringContainsString('self._syncTrigger();', $js);
        $this->assertStringContainsString('if (this._offMorph) this._offMorph();', $js);
    }
}
