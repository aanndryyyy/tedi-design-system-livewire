<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Tedi\Livewire\Tests\TestCase;

/**
 * Parity for the TEDI-Ready `tedi:file-dropzone`, ported from
 * angular/src/tedi/components/form/file-dropzone (Angular 10.0.0). The
 * expected classes and attributes come from the component's `host` bindings
 * and its template; the behaviour cases follow file-dropzone.component.spec.ts
 * where the server render decides them.
 */
class FileDropzoneComponentsTest extends TestCase
{
    private const TWO = "[['name' => 'a.pdf'], ['name' => 'b.pdf']]";

    /** The inert prototype template is stripped, as in FileUploadComponentsTest. */
    private function render(string $attributes = '', ?string $wrapper = null): string
    {
        return preg_replace('#\s*<template x-ref="prototypes".*?</template>#s', '', $this->withPrototypes($attributes, $wrapper));
    }

    private function withPrototypes(string $attributes = '', ?string $wrapper = null): string
    {
        $tag = '<tedi:file-dropzone input-id="f" '.$attributes.' />';

        return Blade::render($wrapper ? sprintf($wrapper, $tag) : $tag);
    }

    private function clientState(string $html): array
    {
        $this->assertSame(1, preg_match('/<template x-ref="prototypes" data-state="([^"]*)">/', $html, $m));

        return json_decode(html_entity_decode($m[1], ENT_QUOTES), true);
    }

    private function alpineConfig(string $html): array
    {
        $this->assertSame(1, preg_match('/x-data="tediFileDropzone\(JSON\.parse\(\'(.*?)\'\)\)"/', $html, $m));

        return json_decode(json_decode('"'.html_entity_decode($m[1], ENT_QUOTES).'"'), true);
    }

    /** The zone's opening tag. */
    private function zone(string $html): string
    {
        $this->assertSame(1, preg_match('/<div\s[^>]*role="button"[^>]*>/s', $html, $m));

        return $m[0];
    }

    private function input(string $html): string
    {
        $this->assertSame(1, preg_match('/<input\s[^>]*type="file"[^>]*>/s', $html, $m));

        return $m[0];
    }

    // -- host ----------------------------------------------------------------

    public function test_root_is_the_angular_selector_element_with_the_host_classes(): void
    {
        $html = $this->render();

        $this->assertMatchesRegularExpression('/^\s*<tedi-file-dropzone class="/', $html);
        $this->assertSame(['tedi-file-dropzone'], $this->classesOf($html, 'tedi-file-dropzone'));
        $this->assertStringContainsString('x-data="tediFileDropzone(', $html);
        // The community scope attribute belongs to the deprecated dropzone only.
        $this->assertStringNotContainsString('data-tedi-community-file-dropzone', $html);

        $this->assertSame(
            ['tedi-file-dropzone', 'tedi-file-dropzone--disabled'],
            $this->classesOf($this->render('disabled'), 'tedi-file-dropzone'),
        );
    }

    // -- the zone ------------------------------------------------------------

    public function test_zone_is_a_focusable_button_with_the_instructions(): void
    {
        $html = $this->render();
        $zone = $this->zone($html);

        $this->assertSame(['tedi-file-dropzone__zone'], $this->classesOf($html, 'tedi-file-dropzone__zone'));
        $this->assertStringContainsString('tabindex="0"', $zone);
        $this->assertStringNotContainsString('aria-disabled', $zone);
        $this->assertStringNotContainsString('aria-invalid', $zone);
        // Nothing names the field, so the zone is left to its own content.
        $this->assertStringNotContainsString('aria-labelledby', $zone);
        $this->assertStringContainsString('x-on:click="openPicker()"', $zone);
        $this->assertStringContainsString('x-on:keydown="handleKeydown($event)"', $zone);
        $this->assertStringContainsString('x-on:drop="handleDrop($event)"', $zone);
        $this->assertStringContainsString("x-bind:class=\"{ 'tedi-file-dropzone__zone--drop-over': isDragActive }\"", $zone);

        $this->assertMatchesRegularExpression(
            '#<span id="f-instructions">'.preg_quote(e(__('tedi::tedi.file-dropzone.instructions')), '#').'</span>#',
            $html,
        );
        // `__icon` and `__instructions` have no rule and are dropped (§4).
        $this->assertStringNotContainsString('tedi-file-dropzone__icon', $html);
        $this->assertStringNotContainsString('tedi-file-dropzone__instructions', $html);
        $this->assertMatchesRegularExpression('/<tedi-icon[^>]*--icon-05[^>]*>attach_file</s', $html);
    }

    public function test_custom_instructions_replace_the_translation(): void
    {
        $html = $this->render('instructions="Lohista avaldus siia"');

        $this->assertStringContainsString('id="f-instructions">Lohista avaldus siia</span>', $html);
    }

    public function test_disabled_takes_the_zone_out_of_the_tab_order(): void
    {
        $html = $this->render('disabled');

        $this->assertStringContainsString('tabindex="-1"', $this->zone($html));
        $this->assertStringContainsString('aria-disabled="true"', $this->zone($html));
        $this->assertMatchesRegularExpression('/\sdisabled(\s|=|\/|>)/', $this->input($html));
        $this->assertTrue($this->clientState($this->withPrototypes('disabled'))['disabled']);
    }

    public function test_required_adds_a_screen_reader_note(): void
    {
        $html = $this->render('required');

        $this->assertStringContainsString('<span class="sr-only" id="f-required">'.e(__('tedi::tedi.file-dropzone.required')).'</span>', $html);
        $this->assertTrue($this->alpineConfig($html)['required']);
        // ARIA gives a button no aria-required, and the input must not block a submit.
        $this->assertStringNotContainsString('required', $this->input($html));

        $this->assertStringNotContainsString('f-required', $this->render());
    }

    // -- the input -----------------------------------------------------------

    public function test_input_is_hidden_out_of_the_tab_order_and_takes_the_attributes(): void
    {
        $html = $this->render('name="docs" accept=".pdf,.txt" wire:model="uploads"');
        $input = $this->input($html);

        $this->assertStringContainsString('tabindex="-1"', $input);
        $this->assertStringContainsString('aria-hidden="true"', $input);
        $this->assertStringContainsString('id="f"', $input);
        $this->assertStringContainsString('name="docs"', $input);
        $this->assertStringContainsString('accept=".pdf,.txt"', $input);
        $this->assertStringContainsString('wire:model="uploads"', $input);
        $this->assertSame(['tedi-file-dropzone__input'], $this->classesOf($input));
        $this->assertStringNotContainsString('wire:model', $this->zone($html));
    }

    public function test_a_plain_id_is_the_input_id(): void
    {
        $html = Blade::render('<tedi:file-dropzone id="avaldus" required />');

        $this->assertStringContainsString('id="avaldus"', $this->input($html));
        $this->assertStringContainsString('id="avaldus-instructions"', $html);
        $this->assertStringContainsString('id="avaldus-required"', $html);
        $this->assertSame(1, substr_count($html, 'id="avaldus"'));
    }

    public function test_generated_ids_differ_per_instance(): void
    {
        $html = Blade::render('<tedi:file-dropzone /><tedi:file-dropzone />');

        preg_match_all('/<input\s[^>]*\sid="([^"]+)"/s', $html, $m);
        $this->assertCount(2, $m[1]);
        $this->assertNotSame($m[1][0], $m[1][1]);
        $this->assertStringStartsWith('tedi-file-dropzone', $m[1][0]);
    }

    /** isMultiple(): own `multiple` wins; unset, a folder upload implies it. */
    public function test_multiple_follows_upload_folder_unless_set(): void
    {
        $this->assertDoesNotMatchRegularExpression('/\smultiple/', $this->input($this->render()));
        $this->assertMatchesRegularExpression('/\smultiple/', $this->input($this->render('multiple')));

        $folder = $this->render('upload-folder');
        $this->assertMatchesRegularExpression('/\smultiple/', $this->input($folder));
        $this->assertStringContainsString('webkitdirectory', $this->input($folder));
        $this->assertTrue($this->alpineConfig($folder)['multiple']);

        $single = $this->render('upload-folder :multiple="false"');
        $this->assertDoesNotMatchRegularExpression('/\smultiple/', $this->input($single));
        $this->assertStringContainsString('webkitdirectory', $this->input($single));
        $this->assertFalse($this->alpineConfig($single)['multiple']);
    }

    public function test_a_consumer_change_handler_lands_on_the_input(): void
    {
        $input = $this->input($this->render('x-on:change="picked = true"'));

        $this->assertStringContainsString('x-on:change="picked = true"', $input);
    }

    // -- feedback ------------------------------------------------------------

    public function test_hint_summarises_the_restrictions_then_the_consumer_hint(): void
    {
        $html = $this->render('accept=".pdf,.txt" :max-size="1024 * 1024" hint="Lisa allkirjastatud koopia."');

        $expected = __('tedi::tedi.file-upload.accept').' .pdf, .txt. '
            .__('tedi::tedi.file-upload.max-size').' '.\Tedi\Livewire\Tedi::formatFileSize(1024 * 1024)
            .'. Lisa allkirjastatud koopia.';
        $this->assertMatchesRegularExpression('#<tedi-feedback-text\s+id="f-hint"[^>]*>'.preg_quote(e($expected), '#').'</tedi-feedback-text>#s', $html);
        $this->assertStringContainsString('aria-describedby="f-hint"', $this->zone($html));
    }

    public function test_a_max_size_of_zero_is_a_limit(): void
    {
        $html = $this->render(':max-size="0"');

        $this->assertStringContainsString(__('tedi::tedi.file-upload.max-size').' '.\Tedi\Livewire\Tedi::formatFileSize(0), $html);
        $this->assertSame(0, $this->alpineConfig($html)['maxSize']);
    }

    public function test_show_restrictions_off_keeps_the_consumer_hint(): void
    {
        $html = $this->render('accept=".pdf" :max-size="1024" hint="Vihje" :show-restrictions="false"');

        $this->assertMatchesRegularExpression('#id="f-hint"[^>]*>Vihje</tedi-feedback-text>#s', $html);
        $this->assertStringNotContainsString(__('tedi::tedi.file-upload.accept'), $html);

        $none = $this->render('accept=".pdf" :show-restrictions="false"');
        $this->assertStringNotContainsString('f-hint', $none);
        // The input still filters.
        $this->assertStringContainsString('accept=".pdf"', $this->input($none));
    }

    public function test_error_marks_the_zone_invalid_and_describes_it_before_the_hint(): void
    {
        $html = $this->render('error="Viga" success="Korras" accept=".pdf"');
        $zone = $this->zone($html);

        $this->assertSame(['tedi-file-dropzone__zone', 'tedi-file-dropzone__zone--invalid'], $this->classesOf($html, 'tedi-file-dropzone__zone'));
        $this->assertStringContainsString('aria-invalid="true"', $zone);
        $this->assertStringContainsString('aria-describedby="f-error f-hint"', $zone);
        $this->assertMatchesRegularExpression('#<tedi-feedback-text\s+id="f-error"[^>]*class="tedi-feedback-text tedi-feedback-text--error[^"]*"[^>]*>Viga</tedi-feedback-text>#s', $html);
        // Success hides while there is an error.
        $this->assertStringNotContainsString('Korras', $html);
    }

    public function test_success_paints_the_zone_valid_in_the_errors_place(): void
    {
        $html = $this->render('success="Korras"');

        $this->assertSame(['tedi-file-dropzone__zone', 'tedi-file-dropzone__zone--valid'], $this->classesOf($html, 'tedi-file-dropzone__zone'));
        $this->assertMatchesRegularExpression('#<tedi-feedback-text\s+id="f-success"[^>]*tedi-feedback-text--valid[^>]*>Korras</tedi-feedback-text>#s', $html);
        $this->assertStringContainsString('aria-describedby="f-success"', $this->zone($html));

        // `invalid` alone hides it too.
        $invalid = $this->render('success="Korras" invalid');
        $this->assertStringNotContainsString('Korras', $invalid);
        $this->assertHasClass('tedi-file-dropzone__zone--invalid', $invalid, on: 'tedi-file-dropzone__zone');
        $this->assertMissingClass('tedi-file-dropzone__zone--valid', $invalid, on: 'tedi-file-dropzone__zone');
    }

    public function test_a_consumer_aria_describedby_is_merged_onto_the_zone(): void
    {
        $html = $this->render('aria-describedby="oma" error="Viga"');

        $this->assertStringContainsString('aria-describedby="oma f-error"', $this->zone($html));
        $this->assertStringNotContainsString('aria-describedby', $this->input($html));
        $this->assertSame(['oma'], $this->clientState($this->withPrototypes('aria-describedby="oma"'))['describedBy']);
    }

    // -- the file list -------------------------------------------------------

    public function test_no_list_without_files(): void
    {
        $this->assertStringNotContainsString('tedi-file-dropzone__files', $this->render());
    }

    public function test_list_is_labelled_and_renders_an_attachment_per_file(): void
    {
        $html = $this->render(':files="'.self::TWO.'"');

        $this->assertStringContainsString('<ul class="tedi-file-dropzone__files" role="list" aria-label="'.e(__('tedi::tedi.file-dropzone.selected-files')).'">', $html);
        $this->assertSame(2, substr_count($html, '<li class="tedi-file-dropzone__file">'));
        $this->assertSame(2, substr_count($html, 'class="tedi-attachment"'));
        $this->assertStringContainsString('<span class="tedi-attachment__title">a.pdf</span>', $html);
    }

    public function test_remove_button_is_named_and_carries_a_non_describing_tooltip(): void
    {
        $html = $this->render(":files=\"[['name' => 'a.pdf', 'removeAttributes' => ['wire:click' => 'remove(0)']]]\"");
        $label = e(__('tedi::tedi.remove').' a.pdf');

        $this->assertSame(1, preg_match('/<button\s[^>]*tedi-button--icon-only[^>]*>/s', $html, $m));
        $button = $m[0];
        $this->assertStringContainsString('aria-label="'.$label.'"', $button);
        $this->assertStringContainsString('wire:click="remove(0)"', $button);
        $this->assertStringContainsString("x-on:click=\"fileRemoved('a.pdf', \$event)\"", $button);
        $this->assertHasClass('tedi-button--neutral', $button);
        // Non-interactive trigger: no aria-describedby wiring for the button.
        $this->assertStringNotContainsString('aria-describedby', $button);
        $this->assertStringNotContainsString("setAttribute('aria-describedby'", $html);
        $this->assertMatchesRegularExpression('#<tedi-tooltip-content[^>]*>'.preg_quote($label, '#').'</tedi-tooltip-content>#', $html);
        $this->assertMatchesRegularExpression('/<tedi-icon[^>]*--icon-03[^>]*>delete</s', $html);
    }

    public function test_a_consumer_click_runs_after_the_ports_own(): void
    {
        $html = $this->render(":files=\"[['name' => 'a.pdf', 'removeAttributes' => ['x-on:click' => 'gone = true']]]\"");

        $this->assertStringContainsString("x-on:click=\"fileRemoved('a.pdf', \$event); gone = true\"", $html);
    }

    /** Nothing removes a row without removeAttributes, so no client hook either. */
    public function test_a_row_without_remove_attributes_gets_no_removal_hook(): void
    {
        $html = $this->render(':files="'.self::TWO.'"');

        $this->assertStringNotContainsString('fileRemoved(', $html);
    }

    public function test_remove_buttons_are_disabled_with_the_zone(): void
    {
        $html = $this->render('disabled :files="'.self::TWO.'"');

        $this->assertSame(2, preg_match_all('/<button\s[^>]*\sdisabled[^>]*tedi-button--icon-only/s', $html));
    }

    /** fileRows(): rejected files lead the list, each group in its own order. */
    public function test_rejected_files_lead_the_list_with_a_dismiss_icon(): void
    {
        $html = $this->render(":files=\"[['name' => 'a.pdf'], ['name' => 'b.png', 'isValid' => false, 'error' => 'Vale vorming'], ['name' => 'c.pdf'], ['name' => 'd.png', 'isValid' => false]]\"");

        preg_match_all('#<span class="tedi-attachment__title">([^<]+)</span>#', $html, $m);
        $this->assertSame(['b.png', 'd.png', 'a.pdf', 'c.pdf'], $m[1]);

        $this->assertSame(2, substr_count($html, 'tedi-attachment tedi-attachment--error'));
        $this->assertMatchesRegularExpression('#tedi-attachment__feedback"\s*>Vale vorming</tedi-feedback-text>#', $html);
        $this->assertSame(2, preg_match_all('/<tedi-icon[^>]*>close</s', $html));
        $this->assertSame(2, preg_match_all('/<tedi-icon[^>]*>delete</s', $html));

        // An explicit false marks a file rejected; `isValid => true` alone does not.
        $valid = $this->render(":files=\"[['name' => 'a.pdf', 'isValid' => true]]\"");
        $this->assertStringNotContainsString('tedi-attachment--error', $valid);
    }

    /** isRejectedFile() (Angular 11): a file that only carries an `error` is rejected too. */
    public function test_a_file_with_only_an_error_is_rejected(): void
    {
        $html = $this->withPrototypes(":files=\"[['name' => 'a.pdf'], ['name' => 'b.pdf', 'error' => 'Üleslaadimine ebaõnnestus']]\"");

        preg_match_all('#<span class="tedi-attachment__title">([^<]+)</span>#', $html, $m);
        $this->assertSame(['b.pdf', 'a.pdf'], array_slice($m[1], 0, 2));
        $this->assertSame(1, $this->clientState($html)['invalidCount']);
        // The prototype template holds a rejected row of its own; count outside it.
        $rows = preg_replace('#\s*<template x-ref="prototypes".*?</template>#s', '', $html);
        $this->assertSame(1, substr_count($rows, 'tedi-attachment tedi-attachment--error'));
    }

    /** zoneClass (Angular 11): classes for the drop zone alone. */
    public function test_zone_class_lands_on_the_zone_only(): void
    {
        $html = $this->render('zone-class="kitsas" error="Viga" :files="'.self::TWO.'"');

        $this->assertSame(
            ['tedi-file-dropzone__zone', 'kitsas', 'tedi-file-dropzone__zone--invalid'],
            $this->classesOf($html, 'tedi-file-dropzone__zone'),
        );
        $this->assertSame(1, substr_count($html, 'kitsas'));
    }

    /** upload-results.ts: the labels the client announces upload results with, and what it follows files by. */
    public function test_upload_result_labels_and_tracked_files(): void
    {
        $html = $this->withPrototypes(":files=\"[['id' => 'x1', 'name' => 'a.pdf', 'size' => 10, 'isLoading' => true], ['name' => 'b.pdf', 'error' => 'Viga']]\"");
        $config = $this->alpineConfig($html);

        $this->assertSame(trans_choice('tedi::tedi.file-upload.uploaded', 1, ['files' => ':files', 'count' => ':count']), $config['labels']['uploaded']);
        $this->assertSame(trans_choice('tedi::tedi.file-upload.uploaded', 2, ['files' => ':files', 'count' => ':count']), $config['labels']['uploadedPlural']);
        $this->assertSame(__('tedi::tedi.file-upload.upload-failed', ['file' => ':file']), $config['labels']['uploadFailed']);

        $this->assertSame([
            ['id' => 'x1', 'name' => 'a.pdf', 'size' => 10, 'isLoading' => true],
            ['name' => 'b.pdf', 'isLoading' => false, 'error' => 'Viga'],
        ], $this->clientState($html)['files']);
    }

    /** The dev-mode asterisk warning runs only for a required zone, and only with app.debug. */
    public function test_required_warning_follows_app_debug(): void
    {
        config(['app.debug' => true]);
        $this->assertTrue($this->alpineConfig($this->render('required'))['warnRequired']);
        $this->assertFalse($this->alpineConfig($this->render())['warnRequired']);

        config(['app.debug' => false]);
        $this->assertFalse($this->alpineConfig($this->render('required'))['warnRequired']);
    }

    public function test_file_size_shows_only_with_show_file_size(): void
    {
        $files = ":files=\"[['name' => 'a.pdf', 'size' => 1200000]]\"";

        $this->assertStringNotContainsString('tedi-attachment__size', $this->render($files));

        $html = $this->render('show-file-size '.$files);
        $this->assertStringContainsString('<span class="tedi-attachment__size">'.e(\Tedi\Livewire\Tedi::formatFileSize(1200000)).'</span>', $html);
    }

    public function test_file_size_follows_the_app_locale(): void
    {
        app()->setLocale('et');
        $html = $this->render("show-file-size :files=\"[['name' => 'a.pdf', 'size' => 1572864]]\"");
        $this->assertStringContainsString('1,5 MB', $html);
    }

    public function test_a_file_template_replaces_the_attachment(): void
    {
        $template = fn (array $file, array $row) => new HtmlString(
            '<span class="row">'.e($file['name']).'|'.e($row['removeLabel']).'|'.$row['removeIcon'].'|'.($row['disabled'] ? 'off' : 'on').'</span>'
            .'<button '.$row['removeAttributes'].'>x</button>'
        );

        $html = Blade::render(
            '<tedi:file-dropzone input-id="f" :files="$files" :file-template="$template" />',
            ['template' => $template, 'files' => [['name' => 'a.pdf'], ['name' => 'b.pdf', 'isValid' => false, 'removeAttributes' => ['wire:click' => 'drop(1)']]]],
        );
        $html = preg_replace('#\s*<template x-ref="prototypes".*?</template>#s', '', $html);

        $this->assertStringNotContainsString('tedi-attachment', $html);
        $remove = __('tedi::tedi.remove');
        // Rejected first, as with the built-in row.
        $this->assertMatchesRegularExpression('#b\.pdf\|'.preg_quote(e($remove), '#').' b\.pdf\|close\|on.*a\.pdf\|'.preg_quote(e($remove), '#').' a\.pdf\|delete\|on#s', $html);
        $this->assertStringContainsString('wire:click="drop(1)"', $html);
        $this->assertStringContainsString("x-on:click=\"fileRemoved('b.pdf', \$event)\"", $html);
        $this->assertSame(2, substr_count($html, '<li class="tedi-file-dropzone__file">'));

        // Plain text is escaped.
        $text = Blade::render('<tedi:file-dropzone :files="[[\'name\' => \'a.pdf\']]" :file-template="fn () => \'<b>x</b>\'" />');
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $text);
    }

    // -- the client pipeline's config and state ------------------------------

    public function test_alpine_config_carries_the_pipeline_props(): void
    {
        $config = $this->alpineConfig($this->render(
            'multiple keep-rejected-files duplicates="rename" accept=".pdf,.tar.gz" :max-size="2048" validator="(file) => null"'
        ));

        $this->assertSame('f', $config['inputId']);
        $this->assertTrue($config['multiple']);
        $this->assertTrue($config['keepRejectedFiles']);
        $this->assertSame('rename', $config['duplicates']);
        $this->assertSame('.pdf,.tar.gz', $config['accept']);
        $this->assertSame(2048, $config['maxSize']);
        $this->assertSame('(file) => null', $config['validator']);
        $this->assertSame(__('tedi::tedi.file-dropzone.single-file-kept'), $config['labels']['singleFileKept']);
        $this->assertSame(__('tedi::tedi.file-dropzone.file-rejected-extension'), $config['labels']['fileRejectedExtension']);
        $this->assertSame(__('tedi::tedi.file-dropzone.file-rejected-size'), $config['labels']['fileRejectedSize']);
        $this->assertSame(__('tedi::tedi.remove'), $config['labels']['remove']);

        $defaults = $this->alpineConfig($this->render());
        $this->assertSame('skip', $defaults['duplicates']);
        $this->assertNull($defaults['maxSize']);
        $this->assertNull($defaults['accept']);
        $this->assertFalse($defaults['multiple']);

        // An unknown strategy falls back to upstream's default.
        $this->assertSame('skip', $this->alpineConfig($this->render('duplicates="merge"'))['duplicates']);
    }

    public function test_count_worded_labels_carry_both_forms(): void
    {
        $config = $this->alpineConfig($this->render());

        $this->assertSame(trans_choice('tedi::tedi.file-upload.added', 1, ['count' => ':count']), $config['labels']['added']);
        $this->assertSame(trans_choice('tedi::tedi.file-upload.added', 2, ['count' => ':count']), $config['labels']['addedPlural']);
        $this->assertStringContainsString(':files', $config['labels']['extensionRejectedPlural']);
    }

    public function test_client_state_describes_the_server_render(): void
    {
        $state = $this->clientState($this->withPrototypes(
            "error=\"Viga\" accept=\".pdf\" :files=\"[['name' => 'a.pdf'], ['name' => 'b.png', 'isValid' => false]]\""
        ));

        $this->assertSame(2, $state['count']);
        $this->assertSame(1, $state['invalidCount']);
        $this->assertSame(['a.pdf', 'b.png'], $state['names']);
        $this->assertSame('Viga', $state['error']);
        $this->assertTrue($state['invalid']);
        $this->assertTrue($state['hint']);
        $this->assertFalse($state['success']);
        $this->assertFalse($state['disabled']);
    }

    public function test_prototypes_hold_a_rejected_row_the_list_and_the_error_text(): void
    {
        $html = $this->withPrototypes();
        $this->assertSame(1, preg_match('#<template x-ref="prototypes"[^>]*>(.*?)</template>#s', $html, $m));
        $prototypes = $m[1];

        $this->assertStringContainsString('<ul class="tedi-file-dropzone__files" role="list"', $prototypes);
        $this->assertStringContainsString('data-prototype="list"', $prototypes);
        $this->assertStringContainsString('<li class="tedi-file-dropzone__file" data-prototype="row">', $prototypes);
        $this->assertStringContainsString('tedi-attachment tedi-attachment--error', $prototypes);
        $this->assertStringContainsString('x-on:click="removeRejected($event)"', $prototypes);
        $this->assertMatchesRegularExpression('/<tedi-icon[^>]*>close</s', $prototypes);
        $this->assertMatchesRegularExpression('/<tedi-feedback-text\s+id="f-error"[^>]*data-prototype="error"/s', $prototypes);
        // The error icon is not named: the row's feedback text says it.
        $this->assertStringNotContainsString(__('tedi::tedi.file-attachment.invalid'), $prototypes);
    }

    // -- the community dropzone ----------------------------------------------

    public function test_the_community_dropzone_keeps_its_markup_under_the_new_tag(): void
    {
        $html = Blade::render('<tedi:community-file-dropzone />');

        $this->assertMatchesRegularExpression('/^\s*<tedi-file-dropzone\s+data-tedi-community-file-dropzone\s/', $html);
        $this->assertHasClass('tedi-file-dropzone', $html, 'tedi-file-dropzone');
        $this->assertStringContainsString('tedi-file-dropzone__label-wrapper', $html);
        $this->assertStringNotContainsString('tedi-file-dropzone__zone', $html);
    }

    /** The community sheets are loaded scoped, so they cannot style the TEDI-Ready host. */
    public function test_community_rules_are_scoped_in_the_stylesheet(): void
    {
        $css = @file_get_contents(__DIR__.'/../../dist/tedi.css');
        if ($css === false) {
            $this->markTestSkipped('dist/tedi.css not built — run `npm run build`.');
        }

        foreach (['__label-wrapper', '--drop-over', '__file-list'] as $suffix) {
            $this->assertMatchesRegularExpression(
                '/\[data-tedi-community-file-dropzone\] \.tedi-file-dropzone'.preg_quote($suffix, '/').'/',
                $css,
                $suffix,
            );
        }

        // No unscoped community rule: `.tedi-file-dropzone--disabled` exists
        // only as the TEDI-Ready descendant rule and the scoped community one.
        preg_match_all('/(^|[}\s,])([^{}]*\.tedi-file-dropzone--disabled[^{}]*)\{/', $css, $m);
        foreach ($m[2] as $selector) {
            foreach (explode(',', $selector) as $part) {
                $part = trim($part);
                $this->assertTrue(
                    str_starts_with($part, '[data-tedi-community-file-dropzone]') || str_contains($part, '.tedi-file-dropzone__zone'),
                    'Unscoped community selector: '.$part,
                );
            }
        }
    }
}
