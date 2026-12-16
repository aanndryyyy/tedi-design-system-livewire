<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Markup parity for React's community vertical progress (CONVENTIONS.md §13):
 * react/src/community/components/vertical-progress/vertical-progress.tsx and
 * vertical-progress-item.tsx. The status circle follows the item header's
 * getTagColor / getTagType / getIcon, and the edit button its
 * `isToggable && !isDisabled && !isActive`.
 */
class VerticalProgressComponentsTest extends TestCase
{
    private function item(string $attributes = '', string $content = ''): string
    {
        return Blade::render('<tedi:vertical-progress-item :index="2" title="Samm" '.$attributes.'>'.$content.'</tedi:vertical-progress-item>');
    }

    /** The opening tag of the first element whose attributes match. */
    private function tag(string $html, string $pattern): string
    {
        $this->assertSame(1, preg_match('/<[a-z0-9-]+\b(?=[^>]*'.$pattern.')[^>]*>/s', $html, $match), 'No element matches '.$pattern);

        return $match[0];
    }

    public function test_root_is_a_half_em_vertical_spacing(): void
    {
        $html = Blade::render('<tedi:vertical-progress class="mine" x-on:tedi:item-open="open($event.detail.index)"><p>Samm</p></tedi:vertical-progress>');

        $this->assertSame(['tedi-vertical-spacing', 'mine'], $this->classesOf($html, 'tedi-vertical-spacing'));
        $root = $this->tag($html, 'tedi-vertical-spacing');
        $this->assertStringContainsString('style="--vertical-spacing-internal: 0.5em;"', $root);
        $this->assertStringContainsString('role="presentation"', $root);
        $this->assertStringContainsString('x-on:tedi:item-open="open($event.detail.index)"', $root);
    }

    public function test_item_is_a_card_scoped_for_the_status_circle(): void
    {
        $html = $this->item('class="mine" id="samm-3"');

        $this->assertSame(['tedi-card', 'mine'], $this->classesOf($html, 'tedi-card'));
        $card = $this->tag($html, 'data-tedi-vertical-progress-item');
        $this->assertStringContainsString('data-tedi-vertical-progress-item', $card);
        $this->assertStringContainsString('id="samm-3"', $card);
    }

    public function test_status_circle_follows_the_state(): void
    {
        $cases = [
            '' => ['ghost', 'default', 'chevron_right'],
            'active' => ['default', 'primary', 'chevron_right'],
            'completed' => ['default', 'positive', 'check'],
            'error' => ['default', 'important', 'exclamation'],
            'disabled' => ['ghost', 'default', 'chevron_right'],
        ];

        foreach ($cases as $state => [$type, $color, $icon]) {
            $html = $this->item($state === '' ? '' : 'state="'.$state.'"');

            $this->assertSame(
                ['tag', 'tag--type-'.$type, 'tag--color-'.$color, 'tag--rounded', 'tag--icon-only'],
                $this->classesOf($html, 'tag'),
                'state '.($state ?: 'null'),
            );
            $this->assertMatchesRegularExpression('#<div class="tag [^"]*">\s*<tedi-icon[^>]*aria-hidden="true"[^>]*style="--_tedi-icon-size: var\(--icon-02\)"[^>]*class="[^"]*tedi-icon--color-inherit"\s*>'.$icon.'</tedi-icon>#', $html);
        }
    }

    public function test_status_circle_classes_are_styled_under_the_scope(): void
    {
        $css = @file_get_contents(__DIR__.'/../../dist/tedi.css');

        if ($css === false) {
            $this->markTestSkipped('dist/tedi.css not built — run `npm run build`.');
        }

        foreach (['tag', 'tag--type-ghost', 'tag--rounded', 'tag--icon-only', 'tag--color-default', 'tag--color-primary', 'tag--color-positive', 'tag--color-important'] as $class) {
            $this->assertMatchesRegularExpression('/\[data-tedi-vertical-progress-item\] [^{},]*\.'.preg_quote($class, '/').'[{,.:\s]/', $css, $class);
        }

        // Scoped, never global.
        $this->assertDoesNotMatchRegularExpression('/(^|[},])\.tag[\s.,{:-]/', $css);
    }

    public function test_edit_button_shows_only_for_a_step_that_can_be_reopened(): void
    {
        foreach (['' => true, 'completed' => true, 'error' => true, 'active' => false, 'disabled' => false] as $state => $shown) {
            $html = $this->item($state === '' ? '' : 'state="'.$state.'"');
            $this->assertSame($shown ? 1 : 0, substr_count($html, 'class="tedi-link '), 'state '.($state ?: 'null'));

            $html = $this->item(($state === '' ? '' : 'state="'.$state.'" ').':is-toggable="false"');
            $this->assertSame(0, substr_count($html, 'class="tedi-link '), 'state '.($state ?: 'null').', not toggable');
        }
    }

    public function test_edit_button_dispatches_item_open_with_the_index(): void
    {
        $html = $this->item('state="completed" :edit-attributes="[\'wire:click\' => \'open(2)\', \'data-x\' => \'<b>\']"');

        $this->assertSame(['tedi-link', 'tedi-link--no-underline'], $this->classesOf($html, 'tedi-link'));
        $button = $this->tag($html, 'tedi-link');
        $this->assertStringStartsWith('<button', $button);
        $this->assertStringContainsString('type="button"', $button);
        $this->assertStringContainsString('x-on:click="$dispatch(\'tedi:item-open\', { index: 2 })"', $button);
        $this->assertStringContainsString('wire:click="open(2)"', $button);
        $this->assertStringContainsString('data-x="&lt;b&gt;"', $button);
        $this->assertMatchesRegularExpression('#<span><span>Edit</span><tedi-icon[^>]*style="--_tedi-icon-size: var\(--icon-02\)"[^>]*>edit</tedi-icon></span>#', $html);
    }

    public function test_edit_label_is_translated(): void
    {
        app()->setLocale('et');

        $this->assertStringContainsString('<span>Muuda</span>', $this->item());
    }

    public function test_padding_is_the_base_value(): void
    {
        $html = $this->item('', '<p>Sisu</p>');

        $this->assertSame(2, preg_match_all('#<div\s+style="([^"]+)"\s+class="tedi-card-content tedi-card-content--background--primary"#', $html, $matches));
        $this->assertSame('--card-content-padding-top: 0.75rem; --card-content-padding-right: 0.75rem; --card-content-padding-bottom: 0.75rem; --card-content-padding-left: 0.75rem', $matches[1][0]);
        $this->assertSame('--card-content-padding-top: 1rem; --card-content-padding-right: 0rem; --card-content-padding-bottom: 0rem; --card-content-padding-left: 0rem', $matches[1][1]);
        $this->assertMatchesRegularExpression('#--card-content-padding-left: 0rem"\s+class="[^"]+"\s*>\s*<p>Sisu</p>#', $html);
    }

    public function test_content_block_is_omitted_without_content(): void
    {
        $this->assertSame(1, substr_count($this->item(), 'class="tedi-card-content '));
        $this->assertSame(1, substr_count($this->item('', '   '), 'class="tedi-card-content '));
        // Livewire's morph markers round a consumer's @if are not content.
        $this->assertSame(1, substr_count($this->item('', '<!--[if BLOCK]><![endif]--> <!--[if ENDBLOCK]><![endif]-->'), 'class="tedi-card-content '));
    }

    public function test_title_as_string_or_slot(): void
    {
        $this->assertMatchesRegularExpression('#<div>Samm &amp; teine</div>#', Blade::render('<tedi:vertical-progress-item :index="0" title="Samm & teine" />'));
        $this->assertMatchesRegularExpression('#<div><h4>Samm</h4></div>#', Blade::render('<tedi:vertical-progress-item :index="0"><x-slot:title><h4>Samm</h4></x-slot:title> </tedi:vertical-progress-item>'));
    }

    public function test_header_layout(): void
    {
        $html = $this->item();

        $this->assertSame(['justify-content-between', 'align-items-center', 'flex-wrap'], $this->classesOf($html, 'justify-content-between'));
        $this->assertStringContainsString('style="display: flex; column-gap: 1.5rem"', $this->tag($html, 'justify-content-between'));
        $this->assertSame(['align-items-center', 'flex-nowrap', 'gap-3'], $this->classesOf($html, 'flex-nowrap'));
    }
}
