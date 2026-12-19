<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tedi;
use Tedi\Livewire\Tests\TestCase;

/**
 * Parity for `tedi:file-upload`, ported from
 * angular/src/tedi/components/form/file-upload (Angular 10). The expected
 * classes come from the component's `host` bindings and its template.
 */
class FileUploadComponentsTest extends TestCase
{
    private const TWO = "[['name' => 'a.pdf'], ['name' => 'b.pdf']]";

    /**
     * The inert prototype template is stripped: its tag, clear group and error
     * text are clones-in-waiting, not rendered markup, and would satisfy every
     * string assertion about the live field. `withPrototypes()` keeps it.
     */
    private function render(string $attributes = '', ?string $wrapper = null): string
    {
        return $this->stripPrototypes($this->withPrototypes($attributes, $wrapper));
    }

    private function withPrototypes(string $attributes = '', ?string $wrapper = null): string
    {
        $tag = '<tedi:file-upload input-id="f" '.$attributes.' />';

        return Blade::render($wrapper ? sprintf($wrapper, $tag) : $tag);
    }

    private function stripPrototypes(string $html): string
    {
        return preg_replace('#\s*<template x-ref="prototypes".*?</template>#s', '', $html);
    }

    /** The prototype template's `data-state`, decoded. */
    private function clientState(string $html): array
    {
        $this->assertSame(1, preg_match('/<template x-ref="prototypes" data-state="([^"]*)">/', $html, $m));

        return json_decode(html_entity_decode($m[1], ENT_QUOTES), true);
    }

    /** The x-data config, decoded. */
    private function alpineConfig(string $html): array
    {
        $this->assertSame(1, preg_match('/x-data="tediFileUpload\(JSON\.parse\(\'(.*?)\'\)\)"/', $html, $m));

        return json_decode(json_decode('"'.html_entity_decode($m[1], ENT_QUOTES).'"'), true);
    }

    // -- host ----------------------------------------------------------------

    public function test_root_is_the_angular_selector_element(): void
    {
        $html = $this->render();

        $this->assertMatchesRegularExpression('/^\s*<tedi-file-upload class="/', $html);
        $this->assertSame(['tedi-file-upload', 'tedi-file-upload--empty'], $this->classesOf($html, 'tedi-file-upload'));
        $this->assertStringContainsString('x-data="tediFileUpload(', $html);
    }

    public function test_host_modifiers(): void
    {
        $cases = [
            ['size="small"', 'tedi-file-upload--small'],
            ['disabled', 'tedi-file-upload--disabled'],
            ['read-only', 'tedi-file-upload--read-only'],
        ];

        foreach ($cases as [$attributes, $class]) {
            $html = $this->render($attributes.' :files="'.self::TWO.'"');
            $this->assertSame(['tedi-file-upload', $class], $this->classesOf($html, 'tedi-file-upload'), $attributes);
        }

        $this->assertSame(['tedi-file-upload'], $this->classesOf($this->render(':files="'.self::TWO.'"'), 'tedi-file-upload'));
    }

    /** resolvedSize(): own size, else the form field's when it is `small`, else `default`. */
    public function test_size_falls_back_to_the_form_field(): void
    {
        $small = $this->render('', '<tedi:form-field size="small">%s</tedi:form-field>');
        $this->assertHasClass('tedi-file-upload--small', $small, on: 'tedi-file-upload');

        $large = $this->render('', '<tedi:form-field size="large">%s</tedi:form-field>');
        $this->assertMissingClass('tedi-file-upload--small', $large, on: 'tedi-file-upload');

        $own = $this->render('size="default"', '<tedi:form-field size="small">%s</tedi:form-field>');
        $this->assertMissingClass('tedi-file-upload--small', $own, on: 'tedi-file-upload');
    }

    // -- the field surface ---------------------------------------------------

    public function test_field_paints_the_surface_with_its_state_modifiers(): void
    {
        $this->assertSame(
            ['tedi-file-upload__field', 'tedi-field-surface'],
            $this->classesOf($this->render(), 'tedi-file-upload__field'),
        );

        $cases = [
            'invalid' => 'tedi-field-surface--invalid',
            'error="Viga"' => 'tedi-field-surface--invalid',
            'success="Korras"' => 'tedi-field-surface--valid',
            'disabled' => 'tedi-field-surface--disabled',
        ];

        foreach ($cases as $attributes => $class) {
            $this->assertSame(
                ['tedi-file-upload__field', 'tedi-field-surface', $class],
                $this->classesOf($this->render($attributes), 'tedi-file-upload__field'),
                $attributes,
            );
        }

        // valid(): never while invalid.
        $both = $this->render('error="Viga" success="Korras"');
        $this->assertMissingClass('tedi-field-surface--valid', $both, on: 'tedi-file-upload__field');
    }

    public function test_field_takes_state_from_the_form_field(): void
    {
        $invalid = $this->render('', '<tedi:form-field :invalid="true">%s</tedi:form-field>');
        $this->assertHasClass('tedi-field-surface--invalid', $invalid, on: 'tedi-file-upload__field');

        $disabled = $this->render('', '<tedi:form-field :disabled="true">%s</tedi:form-field>');
        $this->assertHasClass('tedi-file-upload--disabled', $disabled, on: 'tedi-file-upload');
        $this->assertHasClass('tedi-field-surface--disabled', $disabled, on: 'tedi-file-upload__field');
    }

    /** paintsSurface(): not when the form field's box owns it (an icon). */
    public function test_field_leaves_the_surface_to_a_form_field_box(): void
    {
        $html = $this->render('invalid', '<tedi:form-field icon="attach_file">%s</tedi:form-field>');

        $this->assertSame(['tedi-file-upload__field'], $this->classesOf($html, 'tedi-file-upload__field'));
        $this->assertHasClass('tedi-field-surface', $html, on: 'tedi-form-field__box');
    }

    /** ownsClearButton: the form field never draws its own clear button for it. */
    public function test_form_field_draws_no_clear_button_or_box(): void
    {
        $html = $this->render(':files="'.self::TWO.'"', '<tedi:form-field>%s</tedi:form-field>');

        $this->assertStringNotContainsString('tedi-form-field__clear', $html);
        $this->assertStringNotContainsString('tedi-form-field__box', $html);
        $this->assertHasClass('tedi-field-surface', $html, on: 'tedi-file-upload__field');
    }

    // -- the file list -------------------------------------------------------

    public function test_a_single_file_is_a_name_and_several_are_tags(): void
    {
        $one = $this->render(":files=\"[['name' => 'a.pdf']]\"");
        $this->assertSame(['tedi-file-upload__name'], $this->classesOf($one, 'tedi-file-upload__name'));
        $this->assertStringNotContainsString('tedi-file-upload__tags', $one);
        $this->assertStringNotContainsString('tedi-tag', $one);

        $two = $this->render(':files="'.self::TWO.'"');
        $this->assertMatchesRegularExpression('/<ul class="tedi-file-upload__tags" role="list">/', $two);
        $this->assertSame(2, substr_count($two, '<li class="tedi-file-upload__tag">'));
        $this->assertStringNotContainsString('tedi-file-upload__name', $two);

        // showTags(): a multiple field shows even one file as a tag.
        $multiple = $this->render("multiple :files=\"[['name' => 'a.pdf']]\"");
        $this->assertSame(1, substr_count($multiple, '<li class="tedi-file-upload__tag">'));
        $this->assertHasClass('tedi-tag--closable', $multiple, on: 'tedi-tag');

        $none = $this->render();
        $this->assertStringNotContainsString('tedi-file-upload__tags', $none);
        $this->assertStringNotContainsString('tedi-file-upload__name', $none);
    }

    public function test_an_invalid_file_is_a_danger_tag_with_a_screen_reader_note(): void
    {
        $note = '<span class="sr-only"> ('.e(__('tedi::tedi.file-upload.failed')).')</span>';

        $tags = $this->render(":files=\"[['name' => 'a.pdf'], ['name' => 'b.pdf', 'isValid' => false]]\"");
        $this->assertSame(1, substr_count($tags, $note));
        $this->assertStringContainsString('b.pdf'.$note, $tags);
        $this->assertSame(1, substr_count($tags, 'tedi-tag--danger'));
        $this->assertMatchesRegularExpression('/class="tedi-tag tedi-tag--danger tedi-tag--closable"/', $tags);

        $single = $this->render(":files=\"[['name' => 'b.pdf', 'isValid' => false]]\"");
        $this->assertStringContainsString('<span class="tedi-file-upload__name">b.pdf'.$note.'</span>', $single);

        // Only an explicit false marks a file invalid.
        $valid = $this->render(":files=\"[['name' => 'a.pdf', 'isValid' => true], ['name' => 'b.pdf']]\"");
        $this->assertStringNotContainsString('tedi-tag--danger', $valid);
        $this->assertStringNotContainsString('sr-only"> (', $valid);
    }

    /** A loading file has a spinner and no remove button; the clear button stays. */
    public function test_a_loading_file_is_not_closable(): void
    {
        $html = $this->render(":files=\"[['name' => 'a.pdf', 'isLoading' => true], ['name' => 'b.pdf']]\"");

        $this->assertMatchesRegularExpression('/class="tedi-tag tedi-tag--loading"/', $html);
        $this->assertMatchesRegularExpression('/class="tedi-tag tedi-tag--closable"/', $html);
        $this->assertStringContainsString('tedi-file-upload__clear', $html);
    }

    /** isEditable(): no remove buttons while disabled or read-only. */
    public function test_tags_are_not_closable_when_not_editable(): void
    {
        foreach (['disabled', 'read-only'] as $attributes) {
            $html = $this->render($attributes.' :files="'.self::TWO.'"');

            $this->assertStringNotContainsString('tedi-tag--closable', $html, $attributes);
            $this->assertStringNotContainsString('tedi-closing-button', $html, $attributes);
        }
    }

    public function test_remove_attributes_reach_the_tag_remove_button_alongside_the_announcement(): void
    {
        $html = $this->render(":files=\"[['name' => 'a.pdf', 'removeAttributes' => ['wire:click' => 'remove(0)', 'x-on:click' => 'mine()']], ['name' => 'b.pdf']]\"");

        $this->assertStringContainsString('x-on:click="fileRemoved(&#039;a.pdf&#039;); mine()"', $html);
        $this->assertStringContainsString('wire:click="remove(0)"', $html);
        $this->assertStringContainsString('x-on:click="fileRemoved(&#039;b.pdf&#039;)"', $html);
    }

    // -- read-only -----------------------------------------------------------

    public function test_read_only_renders_only_the_list_and_the_disabled_input(): void
    {
        $several = $this->render('read-only :files="'.self::TWO.'"');

        foreach (['tedi-file-upload__field', 'tedi-file-upload__actions', 'tedi-file-upload__add', 'tedi-feedback-text'] as $absent) {
            $this->assertStringNotContainsString($absent, $several);
        }
        $this->assertMatchesRegularExpression('/<ul class="tedi-file-upload__tags" role="list" x-ref="list">/', $several);
        $this->assertMatchesRegularExpression('/<input[^>]*\sdisabled[\s>]/', $several);

        // A single read-only file is still a list, so the label can name it.
        $single = $this->render("read-only :files=\"[['name' => 'a.pdf']]\"");
        $this->assertMatchesRegularExpression(
            '/<ul class="tedi-file-upload__tags" role="list" x-ref="list">\s*<li class="tedi-file-upload__tag">\s*<span class="tedi-file-upload__name">a\.pdf<\/span>/',
            $single,
        );

        // hintText(): none in read-only mode.
        $this->assertStringNotContainsString('tedi-feedback-text', $this->render('read-only accept=".pdf" hint="Vihje"'));
    }

    // -- the clear button ----------------------------------------------------

    public function test_clear_button_shows_only_with_files_while_enabled_and_clearable(): void
    {
        $html = $this->render(':files="'.self::TWO.'"');
        $this->assertSame(['tedi-file-upload__clear-group'], $this->classesOf($html, 'tedi-file-upload__clear-group'));
        $this->assertSame(
            ['no-print', 'tedi-closing-button', 'tedi-closing-button--small', 'tedi-file-upload__clear'],
            $this->classesOf($html, 'tedi-file-upload__clear'),
        );
        // Angular 11: named "Remove", and "Remove all files" while files show as tags.
        $this->assertStringContainsString('title="'.e(__('tedi::tedi.file-upload.remove-all')).'"', $html);
        $this->assertStringContainsString('x-on:click="clearFiles()"', $html);

        $single = $this->render(":files=\"[['name' => 'a.pdf']]\"");
        $this->assertStringContainsString('title="'.e(__('tedi::tedi.remove')).'"', $single);
        $this->assertSame(
            ['tedi-separator', 'tedi-separator--primary', 'tedi-separator--vertical', 'tedi-separator--thickness-1'],
            $this->classesOf($html, 'tedi-separator'),
        );
        $this->assertStringContainsString('height: 1.5rem', $html);

        foreach (['', 'disabled :files="'.self::TWO.'"', ':clearable="false" :files="'.self::TWO.'"'] as $attributes) {
            $this->assertStringNotContainsString('tedi-file-upload__clear', $this->render($attributes), $attributes);
        }
    }

    /** clearableResolved(): own `clearable` wins, then the form field's. */
    public function test_clearable_falls_back_to_the_form_field(): void
    {
        $inherited = $this->render(':files="'.self::TWO.'"', '<tedi:form-field :clearable="false">%s</tedi:form-field>');
        $this->assertStringNotContainsString('tedi-file-upload__clear', $inherited);

        $own = $this->render(':clearable="true" :files="'.self::TWO.'"', '<tedi:form-field :clearable="false">%s</tedi:form-field>');
        $this->assertStringContainsString('tedi-file-upload__clear', $own);
    }

    /** isStacked(): the spelled-out neutral clear button and a default-size add button. */
    public function test_stacked_swaps_the_clear_and_add_buttons(): void
    {
        $html = $this->render('stacked :files="'.self::TWO.'"');

        $this->assertSame(
            ['tedi-button', 'no-print', 'tedi-button--neutral', 'tedi-button--default', 'tedi-button--pr', 'tedi-file-upload__clear'],
            $this->classesOf($html, 'tedi-file-upload__clear'),
        );
        // Angular 11: the text is "Remove", the name "Remove all files" while files show as tags.
        $this->assertMatchesRegularExpression('/>close<\/tedi-icon>\s*'.preg_quote(e(__('tedi::tedi.remove')), '/').'\s*<\/button>/', $html);
        $this->assertStringContainsString('aria-label="'.e(__('tedi::tedi.file-upload.remove-all')).'"', $this->between($html, 'tedi-file-upload__clear', '</button>'));
        $this->assertStringNotContainsString('tedi-closing-button', $this->between($html, 'tedi-file-upload__actions', '</tedi-file-upload>'));
        $this->assertHasClass('tedi-button--default', $html, on: 'tedi-file-upload__add');
    }

    public function test_clear_attributes_are_forwarded_and_keep_our_handler(): void
    {
        foreach (['', 'stacked'] as $stacked) {
            $html = $this->render($stacked.' :files="'.self::TWO.'" :clear-attributes="[\'wire:click\' => \'clearAll\', \'@click\' => \'mine()\']"');

            $this->assertStringContainsString('x-on:click="clearFiles(); mine()"', $html, $stacked);
            $this->assertStringContainsString('wire:click="clearAll"', $html, $stacked);
        }
    }

    // -- the add button ------------------------------------------------------

    public function test_add_button(): void
    {
        $html = $this->render();

        $this->assertSame(
            ['tedi-button', 'no-print', 'tedi-button--neutral', 'tedi-button--small', 'tedi-button--pr', 'tedi-file-upload__add'],
            $this->classesOf($html, 'tedi-file-upload__add'),
        );
        $this->assertStringContainsString('>file_upload</tedi-icon>', $html);
        $this->assertStringContainsString('<span id="f-add">'.e(__('tedi::tedi.file-upload.add')).'</span>', $html);
        $this->assertStringContainsString('x-ref="add" x-on:click="openPicker()"', $html);
        $this->assertStringNotContainsString('aria-describedby', $html);

        $this->assertMatchesRegularExpression('/<button\s+type="button"\s+disabled/', $this->render('disabled'));
    }

    /** describedBy: own ids, the form field's, then error / success / hint. */
    public function test_add_button_is_described_by_the_feedback_texts(): void
    {
        $html = $this->render('aria-describedby="own" error="Viga" success="Korras" accept=".pdf"');
        $this->assertStringContainsString('aria-describedby="own f-error f-hint"', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*aria-describedby/', $html);

        $this->assertStringContainsString('aria-describedby="f-success"', $this->render('success="Korras"'));

        $counted = $this->render('hint="Vihje"', '<tedi:form-field :character-limit="5">%s</tedi:form-field>');
        $this->assertMatchesRegularExpression('/aria-describedby="tedi-form-field-[^" ]+-character-count f-hint"/', $counted);
    }

    // -- feedback ------------------------------------------------------------

    public function test_feedback_texts(): void
    {
        $error = $this->render('error="Viga" success="Korras" hint="Vihje"');
        $this->assertMatchesRegularExpression('/<tedi-feedback-text\s+id="f-error"[^>]*class="tedi-feedback-text tedi-feedback-text--error tedi-feedback-text--left"\s*>Viga</', $error);
        $this->assertStringNotContainsString('Korras', $error);
        $this->assertMatchesRegularExpression('/<tedi-feedback-text\s+id="f-hint"[^>]*class="tedi-feedback-text tedi-feedback-text--hint tedi-feedback-text--left"\s*>Vihje</', $error);

        $success = $this->render('success="Korras"');
        $this->assertMatchesRegularExpression('/<tedi-feedback-text\s+id="f-success"[^>]*class="tedi-feedback-text tedi-feedback-text--valid tedi-feedback-text--left"\s*>Korras</', $success);

        $this->assertStringNotContainsString('tedi-feedback-text', $this->render());
    }

    public function test_hint_lists_the_restrictions_before_the_hint(): void
    {
        $html = $this->render('accept=".pdf,.txt" :max-size="1024" hint="Vihje"');
        $expected = __('tedi::tedi.file-upload.accept').' .pdf, .txt. '.__('tedi::tedi.file-upload.max-size').' 1 kB. Vihje';
        $this->assertStringContainsString('>'.e($expected).'</tedi-feedback-text>', $html);

        $off = $this->render('accept=".pdf" :max-size="1024" :show-restrictions="false" hint="Vihje"');
        $this->assertStringContainsString('>Vihje</tedi-feedback-text>', $off);
        $this->assertStringNotContainsString(__('tedi::tedi.file-upload.accept'), $off);

        $this->assertStringNotContainsString('tedi-feedback-text', $this->render('accept=".pdf" :show-restrictions="false"'));
    }

    /** utils/file.util.ts formatFileSize(), as the hint renders it (app locale `en`). */
    public function test_format_file_size_in_the_hint(): void
    {
        $cases = [
            0 => "0\u{00A0}B", // a max size of 0 is a limit, not "unlimited" (Angular 10.0.0)
            512 => "512\u{00A0}B",
            1023 => "1,023\u{00A0}B",
            1024 => '1 kB',
            1536 => '1.5 kB',
            1_000_000 => '976.6 kB',
            1024 ** 2 => '1 MB',
            (int) (2.5 * 1024 ** 2) => '2.5 MB',
            1024 ** 3 => '1 GB',
            1024 ** 4 => '1 TB',
            1024 ** 5 => '1,024 TB',
        ];

        foreach ($cases as $bytes => $expected) {
            $html = $this->render(':max-size="'.$bytes.'"');
            $this->assertStringContainsString('>'.__('tedi::tedi.file-upload.max-size').' '.$expected.'</tedi-feedback-text>', $html, (string) $bytes);
        }

        $this->assertStringNotContainsString('tedi-feedback-text', $this->render(''));
        $this->assertStringContainsString('\u0022maxSize\u0022:0,', $this->render(':max-size="0"'));
    }

    /** file.util.spec.ts, case for case. */
    public function test_format_file_size_follows_the_language(): void
    {
        $this->assertSame("512\u{00A0}B", Tedi::formatFileSize(512, 'en'));
        $this->assertSame('1 kB', Tedi::formatFileSize(1024, 'en'));
        $this->assertSame('1 MB', Tedi::formatFileSize(1024 ** 2, 'en'));
        $this->assertSame('1 GB', Tedi::formatFileSize(1024 ** 3, 'en'));
        $this->assertSame('1 TB', Tedi::formatFileSize(1024 ** 4, 'en'));

        // Terabytes in every language (Angular 11).
        $this->assertSame('1,5 TB', Tedi::formatFileSize(1.5 * 1024 ** 4, 'et'));
        $this->assertSame('1.5 TB', Tedi::formatFileSize(1.5 * 1024 ** 4, 'en'));
        $this->assertSame('1,5 ТБ', Tedi::formatFileSize(1.5 * 1024 ** 4, 'ru'));

        // A no-break space before the English byte unit, which Intl's narrow
        // pattern leaves out (Angular 11).
        $this->assertSame("1,023\u{00A0}B", Tedi::formatFileSize(1023, 'en'));

        $bytes = 1.5 * 1024 ** 2;
        $this->assertSame('1,5 MB', Tedi::formatFileSize($bytes, 'et'));
        $this->assertSame('1.5 MB', Tedi::formatFileSize($bytes, 'en'));
        $this->assertSame('1,5 МБ', Tedi::formatFileSize($bytes, 'ru'));

        $this->assertSame('100 B', Tedi::formatFileSize(100, 'et'));
        $this->assertSame('100 Б', Tedi::formatFileSize(100, 'ru'));

        // Falls back to Estonian, like the translation service.
        $this->assertSame('1,5 MB', Tedi::formatFileSize($bytes, 'de'));
        $this->assertSame('976.6 kB', Tedi::formatFileSize(1_000_000, 'en'));

        $this->assertSame('', Tedi::formatFileSize(-1, 'et'));
        $this->assertSame('', Tedi::formatFileSize(NAN, 'et'));

        // Intl's grouping: Estonian from five digits, Russian with a no-break space.
        $this->assertSame('1023 B', Tedi::formatFileSize(1023, 'et'));
        $this->assertSame("1\u{00A0}023 Б", Tedi::formatFileSize(1023, 'ru'));
        $this->assertSame("12\u{00A0}345 TB", Tedi::formatFileSize(12345 * 1024 ** 4, 'et'));
    }

    public function test_success_is_hidden_while_the_field_is_invalid(): void
    {
        $this->assertStringContainsString('Kõik korras', $this->render('success="Kõik korras"'));
        $this->assertStringNotContainsString('Kõik korras', $this->render('success="Kõik korras" invalid'));
    }

    // -- the native input ----------------------------------------------------

    public function test_native_input_carries_the_attributes(): void
    {
        $html = $this->render('name="manused" accept=".pdf" multiple wire:model="files"');

        $this->assertMatchesRegularExpression('/<input\s+type="file"\s+tabindex="-1"\s+aria-hidden="true"\s+multiple\s+x-ref="input"\s+id="f" name="manused" accept=".pdf" class="tedi-file-upload__input" wire:model="files"\s*\/>/', $html);

        $bare = $this->render();
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*\s(multiple|disabled|name=|accept=)/', $bare);
        $this->assertMatchesRegularExpression('/<input[^>]*\sdisabled[\s>]/', $this->render('disabled'));
    }

    public function test_input_id_is_generated_when_omitted(): void
    {
        $html = Blade::render('<tedi:file-upload hint="Vihje" />');

        $this->assertMatchesRegularExpression('/id="(tedi-file-upload-[^"]+)"/', $html);
        preg_match('/<input[^>]*\sid="([^"]+)"/', $html, $match);
        $this->assertStringContainsString('<span id="'.$match[1].'-add">', $html);
        $this->assertStringContainsString('id="'.$match[1].'-hint"', $html);
    }

    public function test_a_plain_id_is_the_input_id(): void
    {
        $html = Blade::render('<tedi:file-upload id="x" hint="Vihje" />');

        $this->assertMatchesRegularExpression('/<input[^>]*\sid="x"/', $html);
        $this->assertSame(1, substr_count($html, ' id="x"'));
        $this->assertStringContainsString('<span id="x-add">', $html);
        $this->assertStringContainsString('id="x-hint"', $html);
        $this->assertStringContainsString('\u0022inputId\u0022:\u0022x\u0022', $html);
    }

    /**
     * The pipeline runs in a capture listener on the root, so the input carries
     * only a consumer's own change handlers, joined, and none otherwise.
     */
    public function test_a_consumer_change_handler_stays_on_the_input(): void
    {
        $html = $this->render('x-on:change="mine()" @change="theirs()"');

        $this->assertSame(1, substr_count($html, 'x-on:change='));
        $this->assertStringContainsString('x-on:change="mine(); theirs()"', $html);
        $this->assertStringNotContainsString('@change', $html);

        $this->assertStringNotContainsString('x-on:change', $this->render());
    }

    // -- the client-side selection pipeline -----------------------------------

    public function test_the_pipeline_config_reaches_the_behaviour(): void
    {
        $config = $this->alpineConfig($this->render('multiple keep-rejected-files accept=".pdf,image/*" :max-size="1024" validator="noSpaces"'));

        $this->assertSame('f', $config['inputId']);
        $this->assertTrue($config['multiple']);
        $this->assertSame('.pdf,image/*', $config['accept']);
        $this->assertSame(1024, $config['maxSize']);
        $this->assertTrue($config['keepRejectedFiles']);
        $this->assertSame('noSpaces', $config['validator']);

        $bare = $this->alpineConfig($this->render());
        $this->assertNull($bare['accept']);
        $this->assertNull($bare['maxSize']);
        $this->assertFalse($bare['keepRejectedFiles']);
        $this->assertNull($bare['validator']);
    }

    /** Upstream's translate(key, files, count) compares the count as a string: "1" picks the singular. */
    public function test_rejection_and_duplicate_messages_have_singular_and_plural_forms(): void
    {
        $labels = $this->alpineConfig($this->render())['labels'];

        $this->assertSame('File :files has the wrong extension', $labels['extensionRejected']);
        $this->assertSame('Files :files have the wrong extension', $labels['extensionRejectedPlural']);
        $this->assertSame('File :files is too large', $labels['sizeRejected']);
        $this->assertSame('Files :files are too large', $labels['sizeRejectedPlural']);
        $this->assertSame('File :files has already been added', $labels['duplicatesSkipped']);
        $this->assertSame('Files :files have already been added', $labels['duplicatesSkippedPlural']);
        $this->assertSame('File :file removed', $labels['removed']);
        $this->assertSame('All files removed', $labels['cleared']);
    }

    /** The template is inert: its id and clones never reach the document until the behaviour clones them. */
    public function test_prototypes_are_tedi_tag_and_feedback_text_markup(): void
    {
        $html = $this->withPrototypes('multiple');

        $this->assertSame(1, preg_match('#<template x-ref="prototypes"[^>]*>(.*?)</template>#s', $html, $m));
        $template = $m[1];

        // A rejected file: a danger tag whose remove button drops it from the state.
        $this->assertMatchesRegularExpression('/<li class="tedi-file-upload__tag" data-prototype="tag">\s*<span class="tedi-tag tedi-tag--danger tedi-tag--closable">/', $template);
        $this->assertStringContainsString('x-on:click="removeRejected($event)"', $template);
        $this->assertStringContainsString('<span class="sr-only"> ('.e(__('tedi::tedi.file-upload.failed')).')</span>', $template);

        // The clear group, the same markup as the live one.
        $this->assertStringContainsString('<div class="tedi-file-upload__clear-group" data-prototype="clear">', $template);
        $this->assertStringContainsString('x-on:click="clearFiles()"', $template);

        // The error text the rejection summary fills.
        $this->assertSame(['tedi-feedback-text', 'tedi-feedback-text--error', 'tedi-feedback-text--left'], $this->classesOf($template, 'tedi-feedback-text'));
        $this->assertStringContainsString('data-prototype="error"', $template);

        // Not editable: the tag prototype has no remove button either.
        $this->assertStringNotContainsString('removeRejected', $this->withPrototypes('multiple disabled'));
        // Read-only renders no prototypes: nothing can be selected.
        $this->assertStringNotContainsString('x-ref="prototypes"', $this->withPrototypes('read-only'));
    }

    /** Angular 11: the add button carries `aria-invalid` while the field is invalid. */
    public function test_add_button_is_aria_invalid_while_invalid(): void
    {
        $this->assertMatchesRegularExpression('/<button[^>]*aria-invalid="true"[^>]*tedi-file-upload__add|<button[^>]*tedi-file-upload__add[^>]*aria-invalid="true"/s', $this->render('error="Viga"'));
        $this->assertMatchesRegularExpression('/aria-invalid="true"/', $this->render('invalid'));
        $this->assertStringNotContainsString('aria-invalid', $this->render(''));
    }

    /** upload-results.ts: the labels the client announces upload results with. */
    public function test_upload_result_labels(): void
    {
        $html = $this->render();
        $this->assertSame(1, preg_match('/x-data="tediFileUpload\(JSON\.parse\(\'(.*?)\'\)\)"/', $html, $m));
        $config = json_decode(json_decode('"'.html_entity_decode($m[1], ENT_QUOTES).'"'), true);

        $this->assertSame(trans_choice('tedi::tedi.file-upload.uploaded', 1, ['files' => ':files', 'count' => ':count']), $config['labels']['uploaded']);
        $this->assertSame(trans_choice('tedi::tedi.file-upload.uploaded', 2, ['files' => ':files', 'count' => ':count']), $config['labels']['uploadedPlural']);
        $this->assertSame(__('tedi::tedi.file-upload.upload-failed', ['file' => ':file']), $config['labels']['uploadFailed']);
    }

    /** The server state `apply()` combines with, refreshed by every Livewire morph. */
    public function test_client_state_describes_the_server_render(): void
    {
        $state = $this->clientState($this->withPrototypes(
            "aria-describedby=\"own\" error=\"Bad\" hint=\"h\" :files=\"[['name' => 'a.pdf'], ['name' => 'b.pdf', 'isValid' => false]]\"",
            '<tedi:form-field :clearable="false">%s</tedi:form-field>',
        ));

        $this->assertSame([
            'count' => 2,
            'invalidCount' => 1,
            'files' => [
                ['name' => 'a.pdf', 'isLoading' => false],
                ['name' => 'b.pdf', 'isLoading' => false, 'isValid' => false],
            ],
            'error' => 'Bad',
            'success' => false,
            'hint' => true,
            'invalid' => true,
            'valid' => false,
            'clearable' => false,
            'disabled' => false,
            'describedBy' => ['own'],
        ], $state);

        $valid = $this->clientState($this->withPrototypes('success="Ok"'));
        $this->assertTrue($valid['valid']);
        $this->assertTrue($valid['success']);
        $this->assertSame(0, $valid['count']);
    }

    private function between(string $html, string $from, string $to): string
    {
        $start = strpos($html, $from);

        return substr($html, $start, strpos($html, $to, $start) - $start);
    }

    public function test_added_announcement_has_singular_and_plural_forms(): void
    {
        // "1 file added" / "2 files added": the browser picks by the selection's count.
        $html = html_entity_decode(Blade::render('<tedi:file-upload input-id="f" multiple />'), ENT_QUOTES);
        $this->assertStringContainsString('"added":":count file added"', str_replace('\\u0022', '"', $html));
        $this->assertStringContainsString('"addedPlural":":count files added"', str_replace('\\u0022', '"', $html));
    }
}
