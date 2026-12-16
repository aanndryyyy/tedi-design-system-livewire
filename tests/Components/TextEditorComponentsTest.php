<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * `tedi:text-editor`, the port of Angular's community text-editor
 * (angular/src/community/text-editor). The editor itself is Quill, built in
 * the browser by dist/tedi-text-editor.js; these tests pin the server half:
 * the host markup and classes, the state the module reads (`data-state`),
 * the loader config, the value binding and the form field integration.
 */
class TextEditorComponentsTest extends TestCase
{
    private function render(string $attributes = '', string $wrapper = '%s'): string
    {
        return Blade::render(sprintf($wrapper, '<tedi:text-editor input-id="kirjeldus" '.$attributes.' />'));
    }

    /** The decoded `data-state` of the first editor in $html. */
    private function state(string $html): array
    {
        $this->assertMatchesRegularExpression('/<tedi-text-editor[^>]*data-state="([^"]*)"/', $html);
        preg_match('/<tedi-text-editor[^>]*data-state="([^"]*)"/', $html, $m);

        return json_decode(html_entity_decode($m[1], ENT_QUOTES), true);
    }

    /** The object passed to `tediTextEditor(...)`. */
    private function config(string $html): array
    {
        preg_match('/x-data="tediTextEditor\(JSON\.parse\(\'(.*?)\'\)\)"/s', $html, $m);
        $this->assertNotEmpty($m, 'Expected x-data="tediTextEditor(JSON.parse(...))".');

        // Js::from(): a JSON string inside a single-quoted JS literal, HTML-escaped.
        $json = json_decode('"'.str_replace('"', '\"', html_entity_decode($m[1], ENT_QUOTES)).'"');

        return json_decode($json, true);
    }

    public function test_renders_the_host_and_quill_editor_with_the_upstream_classes(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('<tedi-text-editor', $html);
        $this->assertSame(['tedi-text-editor'], $this->classesOf($html, 'tedi-text-editor'));
        $this->assertSame(['tedi-text-editor__editor'], $this->classesOf($html, 'tedi-text-editor__editor'));
        $this->assertMatchesRegularExpression('/<quill-editor[^>]*wire:ignore/', $html);
        $this->assertMatchesRegularExpression('/<div quill-editor-element class="ql-container ql-snow">/', $html);
        $this->assertHasClass('ql-blank', $html, 'ql-editor');
    }

    public function test_min_rows_defaults_to_ten_on_the_host_style(): void
    {
        $this->assertStringContainsString('--_tedi-text-editor-min-rows: 10;', $this->render());
        $this->assertStringContainsString('--_tedi-text-editor-min-rows: 4;', $this->render(':min-rows="4"'));
    }

    public function test_state_modifiers_on_the_quill_editor_host(): void
    {
        $invalid = $this->render(':invalid="true"');
        $this->assertHasClass('tedi-text-editor__editor--error', $invalid, 'tedi-text-editor__editor');
        $this->assertMissingClass('tedi-text-editor__editor--disabled', $invalid, 'tedi-text-editor__editor');

        $disabled = $this->render(':disabled="true"');
        $this->assertHasClass('tedi-text-editor__editor--disabled', $disabled, 'tedi-text-editor__editor');
        // ngx-quill's setDisabledState() marks its host.
        $this->assertMatchesRegularExpression('/<quill-editor[^>]*disabled="disabled"/', $disabled);

        $plain = $this->render();
        $this->assertMissingClass('tedi-text-editor__editor--error', $plain, 'tedi-text-editor__editor');
        $this->assertDoesNotMatchRegularExpression('/<quill-editor[^>]*disabled=/', $plain);
    }

    public function test_state_carries_the_editing_area_attributes(): void
    {
        $state = $this->state($this->render(
            'aria-labelledby="silt" aria-label="Kirjeldus" aria-describedby="vihje" placeholder="Sisesta" :required="true"'
        ));

        $this->assertSame('kirjeldus', $state['inputId']);
        $this->assertSame('silt', $state['ariaLabelledby']);
        $this->assertSame('Kirjeldus', $state['ariaLabel']);
        $this->assertSame('vihje', $state['describedBy']);
        $this->assertSame('Sisesta', $state['placeholder']);
        $this->assertTrue($state['required']);
        $this->assertFalse($state['invalid']);
        $this->assertFalse($state['disabled']);
        $this->assertNull($state['characterLimit']);
    }

    public function test_aria_describedby_does_not_land_on_the_host(): void
    {
        $this->assertDoesNotMatchRegularExpression('/<tedi-text-editor[^>]*aria-describedby=/', $this->render('aria-describedby="vihje"'));
    }

    public function test_input_id_is_required(): void
    {
        $this->expectException(\Throwable::class);
        $this->expectExceptionMessage('requires an input-id');

        Blade::render('<tedi:text-editor />');
    }

    public function test_loader_config_points_at_the_published_editor_assets(): void
    {
        $config = $this->config($this->render());

        $this->assertSame(asset('vendor/tedi/tedi-text-editor.js'), $config['module']);
        $this->assertSame(asset('vendor/tedi/tedi-text-editor.css'), $config['style']);
        $this->assertNull($config['modules']);
        $this->assertArrayNotHasKey('value', $config, 'The value would make the x-data expression change on every morph.');

        config(['tedi.asset_path' => 'assets/tedi']);
        $this->assertSame(asset('assets/tedi/tedi-text-editor.js'), $this->config($this->render())['module']);
    }

    public function test_toolbar_labels_are_translated(): void
    {
        app()->setLocale('et');
        $labels = $this->config($this->render())['labels'];

        $this->assertCount(17, $labels);
        $this->assertSame(__('tedi::tedi.text-editor.bold'), $labels['text-editor.bold']);
        $this->assertSame('Paks kiri', $labels['text-editor.bold']);
        $this->assertSame(__('tedi::tedi.text-editor.indent.increase'), $labels['text-editor.indent.increase']);
    }

    public function test_custom_modules_are_passed_through(): void
    {
        $config = $this->config(Blade::render(
            '<tedi:text-editor input-id="k" :modules="[\'toolbar\' => [[\'bold\', \'link\']]]" />'
        ));

        $this->assertSame(['toolbar' => [['bold', 'link']]], $config['modules']);
    }

    public function test_wire_model_lands_on_the_modelable_root(): void
    {
        $html = $this->render('wire:model.live="body"');

        $this->assertMatchesRegularExpression('/<tedi-text-editor[^>]*wire:model\.live="body"/', $html);
        $this->assertStringContainsString('x-modelable="editorValue"', $html);
    }

    public function test_the_value_is_data_never_markup(): void
    {
        $html = $this->render('value="<p>Tere <img src=x onerror=alert(1)></p>"');

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('data-value="&lt;p&gt;Tere &lt;img src=x onerror=alert(1)&gt;&lt;/p&gt;"', $html);
        $this->assertMissingClass('ql-blank', $html, 'ql-editor');
    }

    public function test_hidden_input_only_with_a_name(): void
    {
        $this->assertStringNotContainsString('type="hidden"', $this->render());

        $html = $this->render('name="body" value="<p>Tere</p>"');
        $this->assertMatchesRegularExpression('/<input type="hidden" name="body" value="&lt;p&gt;Tere&lt;\/p&gt;" x-bind:value="editorValue"/', $html);

        $this->assertMatchesRegularExpression('/<input type="hidden"[^>]*disabled/', $this->render('name="body" :disabled="true"'));
    }

    public function test_in_a_form_field_it_gets_no_clear_button_or_box(): void
    {
        $html = Blade::render('<tedi:form-field><tedi:text-editor input-id="k" value="<p>Tere</p>" /></tedi:form-field>');

        $this->assertStringNotContainsString('tedi-form-field__box', $html);
        $this->assertStringNotContainsString('tedi-form-field__clear', $html);
    }

    public function test_the_counter_counts_visible_text_not_markup(): void
    {
        $html = Blade::render(
            '<tedi:form-field :character-limit="400"><tedi:text-editor input-id="k" value="<p>Kirjeldan oma &amp; <strong>olukorda</strong>.</p>" /></tedi:form-field>'
        );

        // "Kirjeldan oma & olukorda." is 25 characters.
        $this->assertMatchesRegularExpression('/tedi-form-field__character-count"[^>]*>25\/400</', $html);

        $state = $this->state($html);
        $this->assertSame(400, $state['characterLimit']);
        $this->assertNotNull($state['counterId']);
        $this->assertSame($state['counterId'], $state['describedBy']);
        $this->assertStringContainsString('id="'.$state['counterId'].'"', $html);
    }

    public function test_an_exceeded_limit_is_invalid_on_the_server_but_not_in_the_live_state(): void
    {
        $html = Blade::render(
            '<tedi:form-field :character-limit="3"><tedi:text-editor input-id="k" value="<p>Pikk tekst</p>" /></tedi:form-field>'
        );

        $this->assertHasClass('tedi-text-editor__editor--error', $html, 'tedi-text-editor__editor');
        $this->assertHasClass('tedi-form-field__character-count--error', $html, 'tedi-form-field__character-count');
        // The module re-derives the limit half as the user types.
        $this->assertFalse($this->state($html)['invalid']);
    }

    public function test_form_field_invalid_and_disabled_reach_the_editor(): void
    {
        $html = Blade::render('<tedi:form-field :invalid="true" :disabled="true"><tedi:text-editor input-id="k" /></tedi:form-field>');

        $this->assertHasClass('tedi-text-editor__editor--error', $html, 'tedi-text-editor__editor');
        $this->assertHasClass('tedi-text-editor__editor--disabled', $html, 'tedi-text-editor__editor');
        $state = $this->state($html);
        $this->assertTrue($state['invalid']);
        $this->assertTrue($state['disabled']);
    }

    public function test_the_behaviour_bundle_only_carries_the_loader(): void
    {
        $bundle = file_get_contents(__DIR__.'/../../dist/tedi.js');

        $this->assertStringContainsString("Alpine.data(\"tediTextEditor\"", str_replace("'", '"', $bundle));
        $this->assertStringNotContainsStringIgnoringCase('quill', $bundle, 'Quill must stay out of dist/tedi.js.');

        $module = file_get_contents(__DIR__.'/../../dist/tedi-text-editor.js');
        $this->assertMatchesRegularExpression('/export\s*\{[^}]*\bmount\b/', $module);
        $this->assertFileExists(__DIR__.'/../../dist/tedi-text-editor.css');
    }
}
