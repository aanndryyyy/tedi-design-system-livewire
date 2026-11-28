<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Parity for `tedi:skip-links` / `tedi:skip-link`, ported from
 * angular/src/tedi/components/layout/skip-links (Angular 10.0.0-rc.32).
 */
class SkipLinksComponentsTest extends TestCase
{
    public function test_root_is_the_custom_element_with_the_host_class(): void
    {
        $html = Blade::render('<tedi:skip-links />');

        $this->assertMatchesRegularExpression('/^<tedi-skip-links\s+class="tedi-skip-links"/', trim($html));
        $this->assertHasClass('tedi-skip-links__list', $html, on: 'tedi-skip-links__list');
        $this->assertStringContainsString('x-data="tediSkipLinks"', $html);
        $this->assertStringContainsString('x-on:click="handleClick($event)"', $html);
    }

    /** The template's `@empty` branch: one link to #main-content. */
    public function test_without_links_renders_the_default_main_content_link(): void
    {
        $html = Blade::render('<tedi:skip-links />');

        $this->assertSame(1, substr_count($html, '<li>'));
        $this->assertMatchesRegularExpression('/<a[^>]*href="#main-content"/', $html);
        $this->assertHasClass('tedi-link', $html, on: 'tedi-link');
        $this->assertStringContainsString(__('tedi::tedi.skip-links.main-content'), $html);
    }

    public function test_projected_links_replace_the_default_each_in_an_item(): void
    {
        $html = Blade::render(
            '<tedi:skip-links>'
            .'<tedi:skip-link href="#pohisisu">Liigu edasi põhisisu juurde</tedi:skip-link>'
            .'<tedi:skip-link href="#jalus" target="_blank">Liigu edasi jaluse juurde</tedi:skip-link>'
            .'</tedi:skip-links>'
        );

        $this->assertSame(2, substr_count($html, '<li>'));
        $this->assertStringNotContainsString('#main-content', $html);
        $this->assertMatchesRegularExpression('/<li>\s*<a[^>]*href="#pohisisu"/', $html);
        $this->assertMatchesRegularExpression('/<a[^>]*href="#jalus"[^>]*target="_blank"|<a[^>]*target="_blank"[^>]*href="#jalus"/', $html);
        $this->assertStringContainsString('Liigu edasi jaluse juurde', $html);
    }

    public function test_consumer_classes_merge_onto_the_root(): void
    {
        $html = Blade::render('<tedi:skip-links class="extra" />');

        $this->assertHasClass('tedi-skip-links', $html, on: 'tedi-skip-links');
        $this->assertHasClass('extra', $html, on: 'tedi-skip-links');
    }
}
