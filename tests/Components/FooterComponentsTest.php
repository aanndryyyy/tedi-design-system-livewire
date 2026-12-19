<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tedi;
use Tedi\Livewire\Tests\TestCase;

/**
 * Parity tests for the footer family, ported from Angular 11
 * (layout/footer: #841 responsive layout, #959 footer list, #961 headings).
 *
 * The mobile layout is resolved client-side (see footer.blade.php), so the
 * server markup is upstream's desktop markup; the mobile classes are asserted
 * on their Alpine bindings.
 */
class FooterComponentsTest extends TestCase
{
    // -- footer ---------------------------------------------------------------

    public function test_footer_root_and_container(): void
    {
        $html = Blade::render('<tedi:footer>Body</tedi:footer>');

        $this->assertSame(['tedi-footer', 'no-print'], $this->classesOf($html, 'tedi-footer'));
        $this->assertSame(['tedi-footer__container'], $this->classesOf($html, 'tedi-footer__container'));
        $this->assertStringContainsString('x-data="tediFooter({ mobileBreakpoint: \'sm\' })"', $html);
        $this->assertStringContainsString("'tedi-footer__container--mobile': tediFooterMobile", $html);
        $this->assertStringNotContainsString('tedi-footer__center', $html);
        $this->assertStringNotContainsString('max-width', $html);
    }

    public function test_footer_mobile_breakpoint_reaches_the_scope(): void
    {
        foreach (['xs', 'sm', 'md', 'lg', 'xl', 'xxl'] as $breakpoint) {
            $html = Blade::render('<tedi:footer mobile-breakpoint="'.$breakpoint.'">x</tedi:footer>');
            $this->assertStringContainsString("tediFooter({ mobileBreakpoint: '{$breakpoint}' })", $html);
        }
    }

    public function test_footer_max_width_resolution(): void
    {
        // maxWidthValue() in footer.component.ts.
        $this->assertNull(Tedi::footerMaxWidth(null));
        $this->assertNull(Tedi::footerMaxWidth(''));
        $this->assertSame('1280px', Tedi::footerMaxWidth(1280));
        $this->assertSame('1280px', Tedi::footerMaxWidth('1280'));
        $this->assertSame('1280.5px', Tedi::footerMaxWidth('1280.5'));
        $this->assertSame('80rem', Tedi::footerMaxWidth('80rem'));
        $this->assertSame('-1', Tedi::footerMaxWidth('-1'));

        $html = Blade::render('<tedi:footer :max-width="1280">x</tedi:footer>');
        $this->assertStringContainsString('style="max-width: 1280px"', $html);
    }

    public function test_footer_slots_order(): void
    {
        $html = Blade::render(<<<'BLADE'
            <tedi:footer>
                <x-slot:start>START</x-slot:start>
                BODY
                <x-slot:end>END</x-slot:end>
                <x-slot:bottom>BOTTOM</x-slot:bottom>
            </tedi:footer>
        BLADE);

        $start = strpos($html, 'START');
        $body = strpos($html, 'BODY');
        $end = strpos($html, 'END');
        $containerEnd = strpos($html, '</div>', strpos($html, 'tedi-footer__container'));
        $bottom = strpos($html, 'BOTTOM');

        $this->assertTrue($start < $body && $body < $end && $end < $containerEnd && $containerEnd < $bottom);
    }

    // -- body -----------------------------------------------------------------

    public function test_footer_body_classes(): void
    {
        $html = Blade::render('<tedi:footer.body>Links</tedi:footer.body>');

        $this->assertStringStartsWith('<tedi-footer-body', trim($html));
        $this->assertSame(['tedi-footer-body'], $this->classesOf($html, 'tedi-footer-body'));
        $this->assertStringNotContainsString('--_columns', $html);
        $this->assertStringContainsString("'tedi-footer-body--mobile': \$data.tediFooterMobile === true", $html);
        $this->assertStringContainsString("'tedi-footer-body--compact': \$data.tediFooterMobile === true && \$el.querySelector('[data-tedi-footer-collapsible]') !== null", $html);
    }

    public function test_footer_body_columns(): void
    {
        $html = Blade::render('<tedi:footer.body :columns="4">Links</tedi:footer.body>');

        $this->assertSame(['tedi-footer-body', 'tedi-footer-body--grid'], $this->classesOf($html, 'tedi-footer-body'));
        $this->assertStringContainsString('style="--_columns: 4;"', $html);
        // Upstream drops the grid below the footer's mobileBreakpoint.
        $this->assertStringContainsString("'tedi-footer-body--grid': \$data.tediFooterMobile !== true", $html);

        foreach ([':columns="0"', ':columns="-1"', 'columns=""'] as $none) {
            $html = Blade::render('<tedi:footer.body '.$none.'>Links</tedi:footer.body>');
            $this->assertSame(['tedi-footer-body'], $this->classesOf($html, 'tedi-footer-body'));
            $this->assertStringNotContainsString('--_columns', $html);
        }
    }

    // -- side -----------------------------------------------------------------

    public function test_footer_side_classes(): void
    {
        $html = Blade::render('<tedi:footer.side>Logo</tedi:footer.side>');
        $this->assertStringStartsWith('<tedi-footer-side', trim($html));
        $this->assertSame(['tedi-footer-side', 'tedi-footer-side--start'], $this->classesOf($html, 'tedi-footer-side'));
        $this->assertStringContainsString("'tedi-footer-side--mobile': \$data.tediFooterMobile === true", $html);

        foreach (['start', 'end'] as $placement) {
            foreach (['start', 'end'] as $position) {
                $html = Blade::render("<tedi:footer.side placement=\"{$placement}\" position=\"{$position}\">Logo</tedi:footer.side>");
                $this->assertSame(
                    ['tedi-footer-side', 'tedi-footer-side--'.$placement, 'tedi-footer-side--vertical-'.$position],
                    $this->classesOf($html, 'tedi-footer-side'),
                );
            }
        }

        // `--vertical-center` has no rule in the vendored SCSS (see side.blade.php).
        $center = Blade::render('<tedi:footer.side position="center">Logo</tedi:footer.side>');
        $this->assertMissingClass('tedi-footer-side--vertical-center', $center, on: 'tedi-footer-side');
    }

    // -- section --------------------------------------------------------------

    public function test_footer_section_desktop_markup(): void
    {
        $html = Blade::render('<tedi:footer.section heading="Kontakt" icon="call">Links</tedi:footer.section>');

        $this->assertStringStartsWith('<tedi-footer-section', trim($html));
        $this->assertSame(['tedi-footer-section'], $this->classesOf($html, 'tedi-footer-section'));
        $this->assertHasClass('tedi-footer-section__icon', $html, on: 'tedi-footer-section__icon');
        $this->assertHasClass('tedi-icon--color-white', $html, on: 'tedi-footer-section__icon');
        $this->assertMatchesRegularExpression('/<h2 class="tedi-text--white tedi-footer-section__heading">Kontakt<\/h2>/', $html);
        $this->assertHasClass('tedi-footer-section__content', $html, on: 'tedi-footer-section__content');
        $this->assertStringNotContainsString('tedi-collapse', $html);
        $this->assertStringNotContainsString('data-tedi-footer-collapsible', $html);
        $this->assertStringContainsString("'tedi-footer-section--mobile': \$data.tediFooterMobile === true", $html);
    }

    public function test_footer_section_heading_levels(): void
    {
        foreach (['h2', 'h3', 'h4', 'h5', 'h6'] as $level) {
            $html = Blade::render('<tedi:footer.section heading="X" heading-level="'.$level.'">L</tedi:footer.section>');
            $this->assertMatchesRegularExpression('/<'.$level.' class="tedi-text--white tedi-footer-section__heading">X<\/'.$level.'>/', $html);

            $html = Blade::render('<tedi:footer.section heading="X" heading-level="'.$level.'" collapsible>L</tedi:footer.section>');
            $this->assertMatchesRegularExpression('/<'.$level.' class="tedi-collapse__heading"[^>]*>\s*<button\s+tedi-collapse-button/', $html);
        }

        // Upstream's @default is h2.
        $html = Blade::render('<tedi:footer.section heading="X" heading-level="h1">L</tedi:footer.section>');
        $this->assertMatchesRegularExpression('/<h2 class="tedi-text--white tedi-footer-section__heading">X<\/h2>/', $html);
    }

    public function test_footer_section_icon_breakpoint(): void
    {
        $html = Blade::render('<tedi:footer.section heading="X" icon="call">L</tedi:footer.section>');
        $this->assertStringContainsString('x-show="! ($data.tediFooterBreakpoint &lt; 3)"', $html);

        $html = Blade::render('<tedi:footer.section heading="X" icon="call" icon-breakpoint="md">L</tedi:footer.section>');
        $this->assertStringContainsString('x-show="! ($data.tediFooterBreakpoint &lt; 2)"', $html);

        // Nothing is below xs.
        $html = Blade::render('<tedi:footer.section heading="X" icon="call" icon-breakpoint="xs">L</tedi:footer.section>');
        $this->assertStringNotContainsString('tediFooterBreakpoint', $html);
    }

    public function test_footer_section_collapsible_renders_the_slot_once(): void
    {
        foreach (['collapsible', ':collapse="true"'] as $flag) {
            $html = Blade::render('<tedi:footer.section heading="Kontakt" '.$flag.'><a href="#" id="only-once">L</a></tedi:footer.section>');

            $this->assertSame(1, substr_count($html, 'id="only-once"'));
            $this->assertStringContainsString('data-tedi-footer-collapsible', $html);
            $this->assertStringContainsString('x-data="{ tediFooterSectionOpen: false }"', $html);
            $this->assertStringContainsString("'tedi-footer-section--collapsible': \$data.tediFooterMobile === true", $html);

            // Desktop heading, shown off mobile.
            $this->assertMatchesRegularExpression('/<h2 class="tedi-text--white tedi-footer-section__heading" x-show="! \(\$data.tediFooterMobile === true\)">Kontakt<\/h2>/', $html);

            // The accordion's toggle is server-rendered with its real class list.
            $this->assertSame(
                ['tedi-collapse-button', 'no-print', 'tedi-collapse-button--inverted', 'tedi-collapse-button--no-underline'],
                $this->classesOf($html, 'tedi-collapse-button'),
            );
            $this->assertStringContainsString('x-on:click="tediFooterSectionOpen = ! tediFooterSectionOpen"', $html);
            $this->assertStringContainsString('>Kontakt</span>', $html);
            $this->assertStringContainsString('--_tedi-icon-size: var(--icon-03)', $html);

            // The accordion wrappers' classes are bound to the mobile layout.
            $this->assertStringContainsString("'tedi-collapse': \$data.tediFooterMobile === true", $html);
            $this->assertStringContainsString("'tedi-footer-section__collapse': \$data.tediFooterMobile === true", $html);
            $this->assertStringContainsString("'tedi-collapse--inverted': \$data.tediFooterMobile === true", $html);
            $this->assertStringContainsString("'tedi-collapse--open': \$data.tediFooterMobile === true && tediFooterSectionOpen", $html);
            $this->assertStringContainsString("'tedi-collapse__content': \$data.tediFooterMobile === true", $html);
            $this->assertStringContainsString("'tedi-collapse__extender': \$data.tediFooterMobile === true", $html);

            // aria-controls points at the content wrapper.
            preg_match('/aria-controls="([^"]+)"/', $html, $m);
            $this->assertStringContainsString('id="'.$m[1].'"', $html);
        }
    }

    public function test_footer_section_default_open(): void
    {
        $html = Blade::render('<tedi:footer.section heading="X" collapsible default-open>L</tedi:footer.section>');

        $this->assertStringContainsString('x-data="{ tediFooterSectionOpen: true }"', $html);
        $this->assertHasClass('tedi-collapse-button--open', $html, on: 'tedi-collapse-button');
        $this->assertStringContainsString('aria-expanded="true"', $html);
    }

    // -- bottom ---------------------------------------------------------------

    public function test_footer_bottom_markup(): void
    {
        $html = Blade::render('<tedi:footer.bottom><a href="#">A</a></tedi:footer.bottom>');

        $this->assertStringStartsWith('<tedi-footer-bottom', trim($html));
        $this->assertSame(['tedi-footer-bottom'], $this->classesOf($html, 'tedi-footer-bottom'));
        $this->assertSame(['tedi-footer-bottom__inner'], $this->classesOf($html, 'tedi-footer-bottom__inner'));
        $this->assertStringContainsString("'tedi-footer-bottom--mobile': \$data.tediFooterMobile === true", $html);
        $this->assertStringNotContainsString('tediFooterBottom', $html);
    }

    public function test_footer_bottom_separator(): void
    {
        $html = Blade::render('<tedi:footer.bottom separator><a href="#">A</a><a href="#">B</a></tedi:footer.bottom>');

        $this->assertSame(
            ['tedi-footer-bottom__inner', 'tedi-footer-bottom__inner--with-separators'],
            $this->classesOf($html, 'tedi-footer-bottom__inner'),
        );
        $this->assertStringContainsString('x-data="tediFooterBottom"', $html);
        // The dots are drawn by the client, never by the server.
        $this->assertStringNotContainsString('tedi-footer-bottom__dot', $html);
    }

    // -- list -----------------------------------------------------------------

    public function test_footer_list_markup(): void
    {
        $html = Blade::render('<tedi:footer.list class="mine"><tedi:footer.list-item>A</tedi:footer.list-item></tedi:footer.list>');

        $this->assertStringStartsWith('<tedi-footer-list', trim($html));
        $this->assertSame(['tedi-footer-list-host', 'mine'], $this->classesOf($html, 'tedi-footer-list-host'));
        $this->assertSame(['tedi-footer-list'], $this->classesOf($html, 'tedi-footer-list'));
        $this->assertMatchesRegularExpression('/<ul\s+class="tedi-footer-list"\s+role="list"\s*>/', $html);
        $this->assertStringNotContainsString('<nav', $html);
        $this->assertStringNotContainsString('tediFooterList', $html);
        $this->assertMatchesRegularExpression('/<li tedi-footer-list-item class="tedi-footer-list__item">A<\/li>/', $html);
    }

    public function test_footer_list_options(): void
    {
        $html = Blade::render('<tedi:footer.list separator navigation-label="Jaluse lingid" aria-label="Uuri lähemalt"><tedi:footer.list-item>A</tedi:footer.list-item></tedi:footer.list>');

        $this->assertSame(['tedi-footer-list', 'tedi-footer-list--separator'], $this->classesOf($html, 'tedi-footer-list'));
        $this->assertStringContainsString('<nav aria-label="Jaluse lingid"><ul', $html);
        $this->assertStringContainsString('aria-label="Uuri lähemalt"', $html);
        $this->assertStringContainsString('x-data="tediFooterList"', $html);
        $this->assertStringContainsString('</ul></nav></tedi-footer-list>', $html);
    }

    public function test_footer_list_item_merges_classes(): void
    {
        $html = Blade::render('<tedi:footer.list-item class="mine">A</tedi:footer.list-item>');

        $this->assertSame(['tedi-footer-list__item', 'mine'], $this->classesOf($html, 'tedi-footer-list__item'));
    }

    // -- composition ----------------------------------------------------------

    public function test_footer_matrix_renders(): void
    {
        $out = Blade::render(file_get_contents(__DIR__.'/../fixtures/matrices/layout.blade.php'));

        $this->assertHasClass('tedi-footer', $out, 'tedi-footer');
        $this->assertHasClass('tedi-footer-body--grid', $out, 'tedi-footer-body--grid');
        $this->assertHasClass('tedi-footer-list--separator', $out, 'tedi-footer-list--separator');
        $this->assertHasClass('tedi-footer-bottom__inner--with-separators', $out, 'tedi-footer-bottom__inner');
    }
}
