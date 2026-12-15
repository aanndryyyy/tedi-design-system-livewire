<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Angular 10.1.0-rc.3 / React 21.1.0-rc.3 (#950): `background` is deprecated
 * in favour of `backgroundColor` on card (and its content / header / icon
 * blocks), icon, pagination, horizontal-stepper and table-card-group. Both
 * names work; `backgroundColor` wins when both are given.
 */
class BackgroundColorTest extends TestCase
{
    // -- card / card-content ------------------------------------------------

    public function test_card_content_takes_its_own_background_color(): void
    {
        foreach (['background-color="secondary"', 'backgroundColor="secondary"', ':background-color="\'secondary\'"'] as $attr) {
            $html = Blade::render('<tedi:card-content '.$attr.'>x</tedi:card-content>');

            $this->assertHasClass('tedi-card-content--background--secondary', $html, 'tedi-card-content');
            $this->assertMissingClass('tedi-card-content--background--primary', $html, 'tedi-card-content');
        }
    }

    public function test_card_content_deprecated_background_still_works(): void
    {
        $html = Blade::render('<tedi:card-content background="accent">x</tedi:card-content>');

        $this->assertHasClass('tedi-card-content--background--accent', $html, 'tedi-card-content');
    }

    public function test_card_content_background_color_beats_background(): void
    {
        $html = Blade::render('<tedi:card-content background-color="tertiary" background="accent">x</tedi:card-content>');

        $this->assertHasClass('tedi-card-content--background--tertiary', $html, 'tedi-card-content');
        $this->assertMissingClass('tedi-card-content--background--accent', $html, 'tedi-card-content');
    }

    public function test_card_content_inherits_card_background_color(): void
    {
        foreach (['background-color="secondary"', 'backgroundColor="secondary"', 'background="secondary"'] as $attr) {
            $html = Blade::render('<tedi:card '.$attr.'><tedi:card-content>x</tedi:card-content></tedi:card>');

            $this->assertHasClass('tedi-card-content--background--secondary', $html, 'tedi-card-content');
        }
    }

    public function test_card_background_color_beats_card_background_for_children(): void
    {
        $html = Blade::render(
            '<tedi:card background-color="secondary" background="accent"><tedi:card-content>x</tedi:card-content></tedi:card>'
        );

        $this->assertHasClass('tedi-card-content--background--secondary', $html, 'tedi-card-content');
    }

    public function test_card_content_own_deprecated_background_beats_card_background_color(): void
    {
        // Angular: own backgroundColor ?? own background ?? card backgroundColor ?? card background.
        $html = Blade::render(
            '<tedi:card background-color="secondary"><tedi:card-content background="accent">x</tedi:card-content></tedi:card>'
        );

        $this->assertHasClass('tedi-card-content--background--accent', $html, 'tedi-card-content');
        $this->assertMissingClass('tedi-card-content--background--secondary', $html, 'tedi-card-content');
    }

    public function test_card_content_own_background_color_beats_card_background(): void
    {
        $html = Blade::render(
            '<tedi:card background="accent"><tedi:card-content background-color="tertiary">x</tedi:card-content></tedi:card>'
        );

        $this->assertHasClass('tedi-card-content--background--tertiary', $html, 'tedi-card-content');
    }

    public function test_card_background_color_is_not_emitted_on_the_card(): void
    {
        $html = Blade::render('<tedi:card background-color="secondary"><tedi:card-content>x</tedi:card-content></tedi:card>');

        $this->assertStringNotContainsString('background-color="', $html);
    }

    public function test_card_header_and_icon_take_background_color_but_never_inherit_it(): void
    {
        $html = Blade::render(
            '<tedi:card background-color="secondary">'
            .'<tedi:card-header background-color="tertiary">h</tedi:card-header>'
            .'<tedi:card-icon background="accent">i</tedi:card-icon>'
            .'</tedi:card>'
        );
        $this->assertHasClass('tedi-card-header--background--tertiary', $html, 'tedi-card-header');
        $this->assertHasClass('tedi-card-icon--background--accent', $html, 'tedi-card-icon');

        $html = Blade::render(
            '<tedi:card background-color="secondary">'
            .'<tedi:card-header>h</tedi:card-header><tedi:card-icon type="brand">i</tedi:card-icon>'
            .'</tedi:card>'
        );
        $this->assertHasClass('tedi-card-header--background--brand-primary', $html, 'tedi-card-header');
        $this->assertHasClass('tedi-card-icon--background--brand-primary', $html, 'tedi-card-icon');

        $html = Blade::render('<tedi:card-icon background-color="tertiary" background="accent">i</tedi:card-icon>');
        $this->assertHasClass('tedi-card-icon--background--tertiary', $html, 'tedi-card-icon');
    }

    // -- icon -----------------------------------------------------------------

    public function test_icon_background_color_and_deprecated_background(): void
    {
        foreach (['background-color="brand-primary"', 'background="brand-primary"'] as $attr) {
            $html = Blade::render('<tedi:icon name="info" '.$attr.' />');

            $this->assertHasClass('tedi-icon--bg', $html, 'tedi-icon');
            $this->assertHasClass('tedi-icon--bg-brand-primary', $html, 'tedi-icon');
        }

        $html = Blade::render('<tedi:icon name="info" background-color="secondary" background="brand-primary" />');
        $this->assertHasClass('tedi-icon--bg-secondary', $html, 'tedi-icon');
        $this->assertMissingClass('tedi-icon--bg-brand-primary', $html, 'tedi-icon');

        $html = Blade::render('<tedi:icon name="info" size="inherit" />');
        $this->assertMissingClass('tedi-icon--bg', $html, 'tedi-icon');
        $this->assertHasClass('tedi-icon--size-inherit', $html, 'tedi-icon');
    }

    // -- pagination -----------------------------------------------------------

    public function test_pagination_background_color_and_deprecated_background(): void
    {
        $cases = [
            '' => 'white',
            'background-color="transparent"' => 'transparent',
            'background="transparent"' => 'transparent',
            'background-color="white" background="transparent"' => 'white',
        ];

        foreach ($cases as $attr => $expected) {
            $html = Blade::render('<tedi:pagination :page-count="3" '.$attr.' />');

            $this->assertHasClass('tedi-pagination--bg-'.$expected, $html, 'tedi-pagination');
            $this->assertMissingClass('tedi-pagination--bg-'.($expected === 'white' ? 'transparent' : 'white'), $html, 'tedi-pagination');
        }
    }

    // -- horizontal-stepper ---------------------------------------------------

    public function test_horizontal_stepper_background_color_and_deprecated_background(): void
    {
        $cases = [
            '' => false,
            'background-color="transparent"' => true,
            'background="transparent"' => true,
            'background-color="default" background="transparent"' => false,
        ];

        foreach ($cases as $attr => $transparent) {
            $html = Blade::render('<tedi:horizontal-stepper '.$attr.'><tedi:horizontal-stepper-item label="A" :step-number="1" /></tedi:horizontal-stepper>');

            $transparent
                ? $this->assertHasClass('tedi-horizontal-stepper--transparent', $html, 'tedi-horizontal-stepper')
                : $this->assertMissingClass('tedi-horizontal-stepper--transparent', $html, 'tedi-horizontal-stepper');
        }
    }

    // -- table-card-group -----------------------------------------------------

    public function test_table_card_group_background_color_reaches_rows_and_actions(): void
    {
        $cases = [
            '' => 'tertiary',
            'background-color="primary"' => 'primary',
            'background="primary"' => 'primary',
            'background-color="secondary" background="primary"' => 'secondary',
        ];

        foreach ($cases as $attr => $expected) {
            $html = Blade::render(
                '<tedi:table-card><tedi:table-card-group '.$attr.'>'
                .'<tedi:table-card-row label="L">V</tedi:table-card-row>'
                .'<x-slot:actions><tedi:button>Act</tedi:button></x-slot:actions>'
                .'</tedi:table-card-group></tedi:table-card>'
            );

            $this->assertHasClass('tedi-card-content--background--'.$expected, $html, 'tedi-table-card-group__rows-content');
            $this->assertHasClass('tedi-card-content--background--'.$expected, $html, 'tedi-table-card-actions__content');
        }
    }
}
