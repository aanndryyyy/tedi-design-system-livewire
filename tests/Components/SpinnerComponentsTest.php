<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Parity with angular/src/tedi/components/loader/spinner (Angular 11: every
 * Figma size, the stroke width set on the circle per size).
 */
class SpinnerComponentsTest extends TestCase
{
    /** spinner.component.ts strokeWidthPx */
    private const STROKE_WIDTH_PX = [8 => 1, 10 => 1, 12 => 1.5, 16 => 2, 18 => 2, 24 => 2.5, 36 => 3, 48 => 4];

    public function test_every_figma_size_has_its_class_and_stroke_width(): void
    {
        foreach (self::STROKE_WIDTH_PX as $size => $px) {
            $html = Blade::render('<tedi:spinner :size="'.$size.'" />');

            $this->assertSame(['tedi-spinner', 'tedi-spinner--size-'.$size, 'tedi-spinner--color-primary'], $this->classesOf($html, 'tedi-spinner'));

            $strokeWidth = round($px * 44 / $size, 4);
            $r = round((44 - $strokeWidth) / 2, 4);
            $this->assertStringContainsString('stroke-width="'.$strokeWidth.'"', $html, "size {$size}");
            $this->assertStringContainsString('r="'.$r.'"', $html, "size {$size}");
        }
    }

    public function test_size_16_matches_upstream_numbers(): void
    {
        $html = Blade::render('<tedi:spinner />');

        $this->assertHasClass('tedi-spinner--size-16', $html, 'tedi-spinner');
        $this->assertStringContainsString('stroke-width="5.5"', $html);
        $this->assertStringContainsString('r="19.25"', $html);
    }

    public function test_unknown_size_falls_back_to_16(): void
    {
        $html = Blade::render('<tedi:spinner :size="20" />');

        $this->assertHasClass('tedi-spinner--size-16', $html, 'tedi-spinner');
        $this->assertMissingClass('tedi-spinner--size-20', $html, 'tedi-spinner');
    }

    public function test_every_size_class_has_a_rule(): void
    {
        $scss = file_get_contents(__DIR__.'/../../resources/scss/components/loader/spinner/spinner.component.scss');

        $this->assertStringContainsString('$spinner-sizes: (8, 10, 12, 16, 18, 24, 36, 48);', $scss);
    }

    public function test_tag_loading_spinner_is_size_12(): void
    {
        $html = Blade::render('<tedi:tag loading>Laeb</tedi:tag>');

        $this->assertHasClass('tedi-spinner--size-12', $html, 'tedi-spinner');
    }
}
