<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Parity for `tedi:inline-edit`, ported from
 * angular/src/tedi/components/form/inline-edit (Angular 10.0.0).
 */
class InlineEditComponentsTest extends TestCase
{
    private const CONTROL = '<x-slot:control><tedi:text-field aria-label="Nimi" /></x-slot:control>';

    private function render(string $props = '', string $body = self::CONTROL): string
    {
        return Blade::render('<tedi:inline-edit label="Nimi" display-value="Mari Maasikas" '.$props.'>'.$body.'</tedi:inline-edit>');
    }

    /** The config handed to tediInlineEdit. */
    private function config(string $html): array
    {
        preg_match("/tediInlineEdit\\(JSON\\.parse\\('(.*?)'\\)\\)/", $html, $m);
        $this->assertNotEmpty($m, 'no tediInlineEdit config');

        // @js() emits a JS string literal of JSON with \uXXXX escapes.
        $json = json_decode('"'.html_entity_decode($m[1]).'"', flags: JSON_THROW_ON_ERROR);

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_resolves_to_its_class_in_both_syntaxes(): void
    {
        $compiler = new \Illuminate\View\Compilers\ComponentTagCompiler(
            Blade::getClassComponentAliases(), Blade::getClassComponentNamespaces(), app('blade.compiler')
        );

        $this->assertSame(\Tedi\Livewire\View\Components\InlineEdit::class, $compiler->componentClass('tedi::inline-edit'));

        $short = preg_replace('/tedi-inline-edit-feedback-[0-9a-f]+/', 'ID', $this->render('size="small"'));
        $long = preg_replace('/tedi-inline-edit-feedback-[0-9a-f]+/', 'ID', Blade::render(
            '<x-tedi::inline-edit label="Nimi" display-value="Mari Maasikas" size="small"><x-slot:control><x-tedi::text-field aria-label="Nimi" /></x-slot:control></x-tedi::inline-edit>'
        ));

        $this->assertSame($short, $long);
    }

    public function test_root_is_the_custom_element_with_the_alpine_behaviour(): void
    {
        $html = $this->render();

        $this->assertMatchesRegularExpression('/^<tedi-inline-edit\s+class="[^"]*"/', trim($html));
        $this->assertStringContainsString('x-data="tediInlineEdit(', $html);
        $this->assertStringContainsString('x-on:keydown="handleKeydown($event)"', $html);
    }

    /** The host bindings: every value of every class-affecting input. */
    public function test_host_class_matrix(): void
    {
        foreach (['default', 'small'] as $size) {
            foreach (['end', 'inline'] as $position) {
                foreach ([false, true] as $fit) {
                    foreach ([false, true] as $invalid) {
                        $html = $this->render(
                            'size="'.$size.'" edit-icon-position="'.$position.'"'
                            .' :fit-content="'.var_export($fit, true).'" :invalid="'.var_export($invalid, true).'"'
                        );

                        $expected = array_values(array_filter([
                            'tedi-inline-edit',
                            $size === 'small' ? 'tedi-inline-edit--small' : null,
                            $fit ? 'tedi-inline-edit--fit-content' : null,
                            $position === 'end' ? 'tedi-inline-edit--icon-end' : null,
                            $invalid ? 'tedi-inline-edit--invalid' : null,
                        ]));

                        $this->assertSame($expected, $this->classesOf($html, 'tedi-inline-edit'), "size={$size} position={$position} fit={$fit} invalid={$invalid}");
                    }
                }
            }
        }
    }

    public function test_consumer_classes_and_attributes_merge_onto_the_root(): void
    {
        $html = $this->render('class="extra" id="ie-name"');

        $this->assertHasClass('extra', $html, on: 'tedi-inline-edit');
        $this->assertMatchesRegularExpression('/<tedi-inline-edit[^>]*id="ie-name"/', $html);
    }

    public function test_trigger_reads_value_label_and_action(): void
    {
        $html = $this->render();

        $this->assertMatchesRegularExpression('/<button\s+type="button"\s+class="tedi-inline-edit__trigger"/', $html);
        $this->assertStringContainsString('aria-label="Nimi: Mari Maasikas, '.__('tedi::tedi.inline-edit.edit').'"', $html);
        $this->assertStringContainsString('x-on:click="startEditing()"', $html);
        $this->assertSame(['tedi-inline-edit__value'], $this->classesOf($html, 'tedi-inline-edit__value'));
        $this->assertStringContainsString('>Mari Maasikas</span>', $html);
        $this->assertHasClass('tedi-inline-edit__icon', $html, on: 'tedi-inline-edit__icon');
        $this->assertMatchesRegularExpression('/<tedi-icon[^>]*class="[^"]*tedi-inline-edit__icon/', $html);
    }

    public function test_label_is_trimmed_and_falls_back_to_the_value(): void
    {
        $edit = __('tedi::tedi.inline-edit.edit');

        $html = Blade::render('<tedi:inline-edit label="  Nimi  " display-value="Mari">'.self::CONTROL.'</tedi:inline-edit>');
        $this->assertStringContainsString('aria-label="Nimi: Mari, '.$edit.'"', $html);

        $html = Blade::render('<tedi:inline-edit display-value="Mari">'.self::CONTROL.'</tedi:inline-edit>');
        $this->assertStringContainsString('aria-label="Mari, '.$edit.'"', $html);

        $html = Blade::render('<tedi:inline-edit label="Nimi">'.self::CONTROL.'</tedi:inline-edit>');
        $this->assertStringContainsString('aria-label="Nimi, '.$edit.'"', $html);
    }

    public function test_blank_value_shows_the_placeholder_muted(): void
    {
        $html = Blade::render('<tedi:inline-edit label="Nimi" display-value="   " placeholder="Sisesta nimi">'.self::CONTROL.'</tedi:inline-edit>');

        $this->assertSame(
            ['tedi-inline-edit__value', 'tedi-inline-edit__value--placeholder'],
            $this->classesOf($html, 'tedi-inline-edit__value')
        );
        $this->assertStringContainsString('>Sisesta nimi</span>', $html);
        $this->assertStringContainsString('aria-label="Nimi: Sisesta nimi, ', $html);
    }

    public function test_value_slot_replaces_the_text_and_is_never_a_placeholder(): void
    {
        $html = $this->render('display-value=""', '<x-slot:value><tedi:tag>Figma</tedi:tag></x-slot:value>'.self::CONTROL);

        $this->assertSame(['tedi-inline-edit__value'], $this->classesOf($html, 'tedi-inline-edit__value'));
        $this->assertMatchesRegularExpression('/class="tedi-inline-edit__value">\s*<[^>]*tedi-tag/', $html);
    }

    public function test_editor_is_rendered_hidden_and_holds_the_control(): void
    {
        $html = $this->render('', '<x-slot:control><tedi:text-field wire:model.live.blur="name" aria-label="Nimi" /></x-slot:control>');

        $this->assertMatchesRegularExpression('/class="tedi-inline-edit__editor"\s+x-show="editing"\s+style="display: none"/', $html);
        $this->assertStringContainsString('wire:model.live.blur="name"', $html);
        $this->assertMatchesRegularExpression('/x-show="! editing"\s+x-on:click/', $html);
    }

    public function test_initially_editing_shows_the_editor_and_hides_the_trigger(): void
    {
        $html = $this->render(':editing="true"');

        $this->assertMatchesRegularExpression('/class="tedi-inline-edit__editor"\s+x-show="editing"\s+>/', $html);
        $this->assertMatchesRegularExpression('/x-show="! editing"\s+style="display: none"/', $html);
        $this->assertTrue($this->config($html)['editing']);
    }

    /** Without `tediInlineEditControl` there is nothing to edit: no editor, `editing` ignored. */
    public function test_without_a_control_slot_there_is_no_editor(): void
    {
        $html = $this->render(':editing="true"', '');

        $this->assertStringNotContainsString('tedi-inline-edit__editor', $html);
        $this->assertStringNotContainsString('style="display: none"', $html);
        $this->assertFalse($this->config($html)['editing']);
    }

    public function test_read_only_renders_static_text_only(): void
    {
        $html = $this->render('read-only :editing="true"');

        $this->assertHasClass('tedi-inline-edit__static', $html, on: 'tedi-inline-edit__static');
        $this->assertStringNotContainsString('<button', $html);
        $this->assertStringNotContainsString('tedi-inline-edit__editor', $html);
        $this->assertStringNotContainsString('tedi-inline-edit__icon', $html);
        $this->assertMatchesRegularExpression('/tedi-inline-edit__static">\s*<span class="tedi-inline-edit__value">Mari Maasikas<\/span>/', $html);
    }

    public function test_disabled_disables_the_trigger(): void
    {
        $html = $this->render('disabled');

        $this->assertMatchesRegularExpression('/class="tedi-inline-edit__trigger"\s+disabled/', $html);
        $this->assertHasClass('tedi-inline-edit__icon', $html, on: 'tedi-inline-edit__icon');
    }

    public function test_invalid_drops_the_edit_icon(): void
    {
        $html = $this->render('invalid');

        $this->assertStringNotContainsString('tedi-inline-edit__icon', $html);
        $this->assertHasClass('tedi-inline-edit--invalid', $html, on: 'tedi-inline-edit');
    }

    public function test_feedback_text_is_linked_to_the_trigger(): void
    {
        $html = $this->render('invalid', self::CONTROL.'<tedi:feedback-text text="Sisesta korrektne väärtus" type="error" />');

        $this->assertMatchesRegularExpression('/aria-describedby="(tedi-inline-edit-feedback-[0-9a-f]+)"/', $html);
        preg_match('/aria-describedby="(tedi-inline-edit-feedback-[0-9a-f]+)"/', $html, $m);
        $this->assertMatchesRegularExpression('/<div id="'.$m[1].'">\s*<tedi-feedback-text/', $html);

        $bare = $this->render();
        $this->assertStringNotContainsString('aria-describedby', $bare);
        $this->assertMatchesRegularExpression('/<div id="tedi-inline-edit-feedback-[0-9a-f]+">\s*<\/div>/', $bare);
    }

    /** `childContext`: small, its own surface, the row's invalid / disabled, no clear button. */
    public function test_editor_gets_the_inline_edit_field_context(): void
    {
        $html = $this->render('invalid');

        $this->assertHasClass('tedi-text-field--small', $html, on: 'tedi-text-field');
        $this->assertHasClass('tedi-field-surface', $html, on: 'tedi-text-field');
        $this->assertMatchesRegularExpression('/<input[^>]*aria-invalid="true"/', $html);

        $explicit = $this->render('', '<x-slot:control><tedi:text-field size="large" aria-label="Nimi" /></x-slot:control>');
        $this->assertHasClass('tedi-text-field--large', $explicit, on: 'tedi-text-field');

        $disabled = $this->render('disabled', '<x-slot:control><tedi:textarea aria-label="Nimi" /></x-slot:control>');
        $this->assertMatchesRegularExpression('/<textarea[^>]*disabled/', $disabled);
    }

    /** The row's own `size` never reaches the editor through `@aware`. */
    public function test_row_size_does_not_override_the_editor_default(): void
    {
        $html = $this->render('size="default"');

        $this->assertHasClass('tedi-text-field--small', $html, on: 'tedi-text-field');
    }

    public function test_written_disabled_reaches_aware_descendants(): void
    {
        $html = $this->render('disabled', '<x-slot:control><tedi:checkbox name="a" value="1" /></x-slot:control>');

        $this->assertMatchesRegularExpression('/<input[^>]*type="checkbox"[^>]*disabled|<input[^>]*disabled[^>]*type="checkbox"/', $html);
    }

    /** Angular injects the parent field context (skipSelf). */
    public function test_inherits_a_wrapping_form_fields_state(): void
    {
        $html = Blade::render('<tedi:form-field invalid disabled><tedi:inline-edit label="Nimi" display-value="Mari">'.self::CONTROL.'</tedi:inline-edit></tedi:form-field>');

        $this->assertHasClass('tedi-inline-edit--invalid', $html, on: 'tedi-inline-edit');
        $this->assertMatchesRegularExpression('/class="tedi-inline-edit__trigger"\s+disabled/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*aria-invalid="true"/', $html);
    }

    public function test_exit_options_reach_the_behaviour(): void
    {
        $html = $this->render(':close-on-enter="false" :close-on-escape="false" :close-on-blur="false" :revert-on-cancel="false" sync-display placeholder="—"');

        $config = $this->config($html);

        foreach (['closeOnEnter' => false, 'closeOnEscape' => false, 'closeOnBlur' => false, 'revertOnCancel' => false, 'syncDisplay' => true] as $key => $value) {
            $this->assertSame($value, $config[$key], $key);
        }
        $this->assertSame('—', $config['placeholder']);
        $this->assertSame('Nimi', $config['label']);
        $this->assertSame(__('tedi::tedi.inline-edit.edit'), $config['action']);
    }

    /** A custom read view cannot be rewritten from the control's value. */
    public function test_sync_display_is_off_with_a_value_slot(): void
    {
        $html = $this->render('sync-display', '<x-slot:value>x</x-slot:value>'.self::CONTROL);

        $this->assertFalse($this->config($html)['syncDisplay']);
    }

    /** Dropped: upstream emits them, the vendored SCSS has no rule (CONVENTIONS.md §4). */
    public function test_unstyled_upstream_classes_are_not_emitted(): void
    {
        $html = $this->render(':editing="true"', self::CONTROL.'<tedi:feedback-text text="x" />');

        $this->assertMissingClass('tedi-inline-edit--editing', $html, on: 'tedi-inline-edit');
        $this->assertStringNotContainsString('tedi-inline-edit__feedback', $html);
    }

    /** README → Livewire: the binding lands on the control inside the editor. */
    public function test_readme_livewire_example_binds_wire_model_to_the_control(): void
    {
        $errors = (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['name' => ['Nimi on kohustuslik']]));

        $html = Blade::render(<<<'BLADE'
            <tedi:inline-edit label="Nimi" :display-value="$name" placeholder="Sisesta nimi" :invalid="$errors->has('name')">
                <x-slot:control>
                    <tedi:text-field wire:model.live.blur="name" :value="$name" aria-label="Nimi" />
                </x-slot:control>
                @error('name') <tedi:feedback-text :text="$message" type="error" /> @enderror
            </tedi:inline-edit>
            BLADE, ['name' => 'Mari', 'errors' => $errors]);

        $this->assertMatchesRegularExpression('/<input[^>]*wire:model\.live\.blur="name"/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*value="Mari"/', $html);
        $this->assertHasClass('tedi-inline-edit--invalid', $html, on: 'tedi-inline-edit');
        $this->assertStringContainsString('Nimi on kohustuslik', $html);
    }
}
