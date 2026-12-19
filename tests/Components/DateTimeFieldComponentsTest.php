<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * Class-string parity for `tedi:date-time-field` and its range switch, ported
 * from @tedi-design-system/angular form/date-time-field (Angular 11.0.0, #522).
 *
 * Expectations come from date-time-field.component.{ts,html},
 * date-time-field-modal.component.html and
 * date-time-field-range-switch.component.html.
 */
class DateTimeFieldComponentsTest extends TestCase
{
    private const SLOTS = ':available-times="[\'09:30\', \'10:00\', \'11:30\']"';

    private function render(string $props = ''): string
    {
        return Blade::render('<tedi:date-time-field input-id="dtf" '.$props.' />');
    }

    /** The first opening tag carrying $class. */
    private function tagOf(string $html, string $class): string
    {
        preg_match('/<[a-z0-9-]+\s[^>]*class="[^"]*\b'.preg_quote($class, '/').'\b[^"]*"[^>]*>/s', $html, $tag);

        return $tag[0] ?? '';
    }

    public function test_host_is_the_field_surface_with_the_date_input_inside(): void
    {
        $html = $this->render('value="2026-03-04 10:30"');

        $this->assertMatchesRegularExpression('/^<tedi-date-time-field class="tedi-date-time-field tedi-field-surface">\s*<div class="tedi-date-input">/', trim($html));
        $this->assertStringNotContainsString('style=""', $html);
        $this->assertStringNotContainsString('tedi-date-time-field__overlay', $html);
        // displayValue(): the et-EE default format.
        $this->assertStringContainsString('value="04.03.2026 10:30"', $html);
    }

    public function test_host_classes_follow_size_and_state(): void
    {
        $this->assertSame(
            ['tedi-date-time-field', 'tedi-field-surface', 'tedi-field-surface--invalid', 'tedi-field-surface--disabled', 'tedi-date-time-field--small'],
            $this->classesOf($this->render('size="small" :invalid="true" :input-disabled="true"'), 'tedi-date-time-field'),
        );

        // Inside a form-field without an icon the field still paints its surface.
        $wrapped = Blade::render('<tedi:form-field size="small" :valid="true"><tedi:date-time-field /></tedi:form-field>');
        $this->assertSame(
            ['tedi-date-time-field', 'tedi-field-surface', 'tedi-field-surface--valid', 'tedi-date-time-field--small'],
            $this->classesOf($wrapped, 'tedi-date-time-field'),
        );

        // A form-field box (icon) owns the surface.
        $boxed = Blade::render('<tedi:form-field icon="info"><tedi:date-time-field /></tedi:form-field>');
        $this->assertSame(['tedi-date-time-field'], $this->classesOf($boxed, 'tedi-date-time-field'));
    }

    public function test_the_react_era_disabled_alias_still_disables(): void
    {
        $html = $this->render(':open="true" :disabled="true"');

        $this->assertHasClass('tedi-field-surface--disabled', $html, on: 'tedi-date-time-field');
        $this->assertStringNotContainsString('tedi-date-time-field__overlay', $html);
    }

    public function test_range_text_is_read_only_and_keeps_the_dash(): void
    {
        $html = $this->render('mode="range" :value="[\'from\' => \'2026-03-04 10:00\', \'to\' => null]"');

        $this->assertMatchesRegularExpression('/<input[^>]*readonly/s', $html);
        $this->assertMatchesRegularExpression('/value="04.03.2026 10:00 – ?"/', $html);
    }

    public function test_can_clear_follows_clearable_and_read_only(): void
    {
        $this->assertStringContainsString('tedi-date-input__clear', $this->render('value="2026-03-04 10:30"'));
        $this->assertStringNotContainsString('tedi-date-input__clear', $this->render('value="2026-03-04 10:30" :clearable="false"'));
        $this->assertStringNotContainsString('tedi-date-input__clear', $this->render('value="2026-03-04 10:30" :read-only="true"'));
        $this->assertStringNotContainsString('tedi-date-input__clear', Blade::render('<tedi:form-field :clearable="false"><tedi:date-time-field value="2026-03-04 10:30" /></tedi:form-field>'));
    }

    public function test_single_side_by_side_overlay(): void
    {
        $html = $this->render(':open="true" value="2026-03-04 10:30"');

        $this->assertMatchesRegularExpression('/<div class="tedi-date-time-field__overlay"[^>]*role="dialog"[^>]*aria-label="Choose date and time"/s', $html);
        $this->assertMatchesRegularExpression('/<div class="tedi-date-time-field__split">\s*<div[^>]*data-calendar[^>]*class="tedi-calendar"/s', $html);
        $this->assertMatchesRegularExpression('/<div class="tedi-date-time-field__split-separator" aria-hidden="true"><\/div>\s*<div class="tedi-date-time-field__split-time">\s*<span class="tedi-date-time-field__split-heading">Time<\/span>/s', $html);
        $this->assertSame(['tedi-time-picker', 'tedi-time-picker--scroll'], $this->classesOf($html, 'tedi-time-picker'));
        $this->assertHasClass('tedi-calendar', $html, on: 'tedi-calendar');
        $this->assertMissingClass('tedi-calendar--bordered', $html, on: 'tedi-calendar');
    }

    public function test_single_slots_are_a_named_group_with_the_grid_variant(): void
    {
        $html = $this->render(':open="true" '.self::SLOTS.' time-heading="Kellaaeg"');

        $picker = $this->tagOf($html, 'tedi-time-picker');
        $this->assertSame(['tedi-time-picker', 'tedi-time-picker--slots', 'tedi-time-picker--empty'], $this->classesOf($html, 'tedi-time-picker'));
        $this->assertStringContainsString('role="group"', $picker);
        $this->assertStringContainsString('aria-label="Kellaaeg"', $picker);
        // slotColumnsResolved(): 4.
        $this->assertStringContainsString('--tedi-time-picker-grid-columns: 4', $html);
        $this->assertHasClass('tedi-radio-card--hide-indicator', $html, on: 'tedi-radio-card');

        $radio = $this->render(':open="true" '.self::SLOTS.' time-grid-variant="radio" :slot-columns="3"');
        $this->assertMissingClass('tedi-radio-card--hide-indicator', $radio, on: 'tedi-radio-card');
        $this->assertStringContainsString('--tedi-time-picker-grid-columns: 3', $radio);
    }

    public function test_available_times_callable_gets_the_day(): void
    {
        $html = Blade::render('<tedi:date-time-field :open="true" value="2026-03-07 10:00" :available-times="fn ($day) => [$day === \'2026-03-07\' ? \'10:00\' : \'08:00\']" />');

        $this->assertStringContainsString('value="10:00"', $html);
        $this->assertStringNotContainsString('value="08:00"', $html);
    }

    public function test_multi_step_date_step_has_the_select_time_button(): void
    {
        $empty = $this->render(':open="true" layout="multi-step"');
        $wrapper = '/<div class="tedi-calendar__footer"><div class="tedi-date-time-field__select-time-wrapper"><button[^>]*disabled[^>]*class="tedi-button no-print tedi-button--neutral tedi-button--small tedi-button--pr"[^>]*data-date-time-field-step="time"/s';
        // datesPicked() is false: the button is disabled.
        $this->assertMatchesRegularExpression($wrapper, $empty);
        $this->assertStringContainsString('Select time', $empty);
        $this->assertStringNotContainsString('tedi-date-time-field__time-step', $empty);

        $picked = $this->render(':open="true" layout="multi-step" draft="2026-03-04" select-time-label="Vali aeg"');
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*disabled[^>]*data-date-time-field-step="time"/s', $picked);
        $this->assertStringContainsString('Vali aeg', $picked);
    }

    public function test_multi_step_single_time_step(): void
    {
        $html = $this->render(':open="true" layout="multi-step" step="time" draft="2026-03-04" '.self::SLOTS);

        $this->assertMatchesRegularExpression('/<div class="tedi-date-time-field__time-step">\s*<header class="tedi-date-time-field__time-header">\s*<button[^>]*class="tedi-button no-print tedi-button--neutral tedi-button--small tedi-button--pr tedi-date-time-field__time-back"[^>]*data-date-time-field-step="date"/s', $html);
        // shortSelectedDate(): dd.mm.yy.
        $this->assertStringContainsString('<span class="tedi-date-time-field__time-date">04.03.26</span>', $html);
        // resolvedGridVariant(): radio in multi-step; the date is pending its time.
        $this->assertMissingClass('tedi-radio-card--hide-indicator', $html, on: 'tedi-radio-card');
        $this->assertHasClass('tedi-time-picker--empty', $html, on: 'tedi-time-picker');
        $this->assertStringContainsString('Back', $html);
    }

    public function test_range_side_by_side_stacks_the_two_ends(): void
    {
        $html = $this->render(':open="true" mode="range" :value="[\'from\' => \'2026-03-04 10:00\', \'to\' => \'2026-03-04 12:00\']"');

        $this->assertStringContainsString('<div class="tedi-date-time-field__range tedi-date-time-field__range--single-month">', $html);
        $this->assertStringContainsString('<div class="tedi-date-time-field__range-separator" aria-hidden="true"></div>', $html);
        $this->assertSame(2, substr_count($html, 'class="tedi-date-time-field__range-time-header"'));
        $this->assertMatchesRegularExpression('/Start time<\/span>\s*<span class="tedi-date-time-field__range-date">04.03.26 10:00<\/span>/', $html);
        $this->assertMatchesRegularExpression('/End time<\/span>\s*<span class="tedi-date-time-field__range-date">04.03.26 12:00<\/span>/', $html);
        // Bordered wheels; the end's minTime is the start time on the same day.
        $from = $this->tagOf(substr($html, strpos($html, 'Start time</span>')), 'tedi-time-picker');
        foreach (['role="group"', 'aria-label="Start time"', 'data-time-kind="from"', 'class="tedi-time-picker tedi-time-picker--scroll tedi-time-picker--bordered"'] as $needle) {
            $this->assertStringContainsString($needle, $from);
        }
        $to = substr($html, strpos($html, 'data-time-kind="to"'));
        $this->assertMatchesRegularExpression('/class="tedi-time-picker__item tedi-time-picker__item--disabled"[^>]*hour-9"/s', $to);

        $twoMonths = $this->render(':open="true" mode="range" :number-of-months="2"');
        $this->assertStringContainsString('<div class="tedi-date-time-field__range">', $twoMonths);
        // No dates yet: centred headings, no date labels.
        $this->assertSame(2, substr_count($twoMonths, 'class="tedi-date-time-field__range-time-header tedi-date-time-field__range-time-header--centered"'));
    }

    public function test_range_end_label_shows_an_empty_time(): void
    {
        $html = $this->render(':open="true" mode="range" :draft="[\'from\' => \'2026-03-04 10:00\', \'to\' => \'2026-03-06\']"');

        $this->assertStringContainsString('<span class="tedi-date-time-field__range-date">06.03.26 --:--</span>', $html);
    }

    public function test_range_button_group_switch_and_panel(): void
    {
        $empty = $this->render(':open="true" mode="range" range-time-layout="button-group" '.self::SLOTS);

        $this->assertMatchesRegularExpression('/<tedi-date-time-field-range-switch class="tedi-date-time-field-range-switch">/', $empty);
        // No dates: no summary, the empty state in the panel.
        $this->assertStringNotContainsString('tedi-date-time-field-range-switch__summary', $empty);
        $this->assertMatchesRegularExpression('/<div class="tedi-date-time-field-range-panel" role="tabpanel" id="dtf-range-time" aria-labelledby="dtf-range-time-from-tab">\s*<div[^>]*class="tedi-empty-state tedi-empty-state--inside/s', $empty);
        $this->assertStringContainsString('first pick the start and end dates', $empty);
        $this->assertMatchesRegularExpression('/role="tablist" aria-label="Time to set" class="tedi-button-group tedi-button-group--stretch tedi-button-group--segmented tedi-date-time-field-range-switch__group"/s', $empty);
        $this->assertMatchesRegularExpression('/role="tab" data-value="from" aria-selected="true" aria-controls="dtf-range-time" tabindex="0"[^>]*id="dtf-range-time-from-tab" data-date-time-field-range-end="from"/s', $empty);

        $picked = $this->render(':open="true" mode="range" range-time-layout="button-group" :number-of-months="2" active-range-end="to" :draft="[\'from\' => \'2026-03-04 09:30\', \'to\' => \'2026-03-06\']" '.self::SLOTS);
        $this->assertMatchesRegularExpression('/<span class="tedi-date-time-field-range-switch__end">04.03.26 09:30<\/span>\s*<span class="tedi-date-time-field-range-switch__end tedi-date-time-field-range-switch__end--active">06.03.26 --:--<\/span>/', $picked);
        $this->assertStringContainsString('<span class="sr-only" id="dtf-range-time-to-summary">06.03.26 time not selected</span>', $picked);
        $this->assertMatchesRegularExpression('/aria-labelledby="dtf-range-time-to-tab">\s*<div[^>]*data-time-kind="to"/s', $picked);
        // slotColumnsResolved(): 9 for a two-month button-group.
        $this->assertStringContainsString('--tedi-time-picker-grid-columns: 9', $picked);
    }

    public function test_range_multi_step_time_step(): void
    {
        $html = $this->render(':open="true" mode="range" layout="multi-step" step="time" :number-of-months="2" step-width="640px" :draft="[\'from\' => \'2026-03-04 10:00\', \'to\' => \'2026-03-06 12:00\']"');

        $this->assertMatchesRegularExpression('/<div class="tedi-date-time-field__time-step tedi-date-time-field__time-step--wide"\s+style="--_tedi-date-time-field-step-width: 640px"\s*>/', $html);
        $this->assertStringContainsString('<header class="tedi-date-time-field__time-header tedi-date-time-field__time-header--range">', $html);
        $this->assertStringNotContainsString('tedi-date-time-field__time-date', $html);
        $this->assertSame(2, substr_count($html, 'data-time-kind='));
    }

    public function test_modal_renders_the_angular_modal_content(): void
    {
        $html = $this->render(':open="true" :modal="true" value="2026-03-04 10:30"');

        $this->assertStringNotContainsString('tedi-date-time-field__overlay', $html);
        $this->assertHasClass('tedi-date-time-field-modal', $html, on: 'tedi-modal');
        $this->assertStringContainsString('<h2 id="dtf-modal-title">Date and time</h2>', $html);
        $this->assertSame(['tedi-modal-content', 'tedi-date-time-field-modal__content'], $this->classesOf($html, 'tedi-modal-content'));
        $this->assertHasClass('tedi-date-time-field-modal__calendar', $html, on: 'tedi-calendar');
        $this->assertStringContainsString('<span class="tedi-date-time-field-modal__separator-line"></span>', $html);
        $this->assertStringContainsString('<span class="tedi-date-time-field-modal__heading">', $html);
        $this->assertStringContainsString('tedi-date-time-field-confirm', $html);

        $range = $this->render(':open="true" :modal="true" mode="range"');
        $this->assertSame(
            ['tedi-modal-content', 'tedi-date-time-field-modal__content', 'tedi-date-time-field-modal__content--range', 'tedi-date-time-field-modal__content--single-month'],
            $this->classesOf($range, 'tedi-modal-content'),
        );
        $this->assertSame(2, substr_count($range, 'tedi-date-time-field-modal__time-header tedi-date-time-field-modal__time-header--centered'));

        $step = $this->render(':open="true" :modal="true" layout="multi-step" mode="range" :number-of-months="2"');
        $this->assertSame(
            ['tedi-modal-content', 'tedi-date-time-field-modal__content', 'tedi-date-time-field-modal__content--step', 'tedi-date-time-field-modal__content--wide-step'],
            $this->classesOf($step, 'tedi-modal-content'),
        );
        // title(): the date step is the date field's title; Next is disabled until the dates are picked.
        $this->assertStringContainsString('>Date</h2>', $step);
        $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*data-date-time-field-step="time"/s', $step);

        $time = $this->render(':open="true" :modal="true" layout="multi-step" step="time" draft="2026-03-04"');
        $this->assertMatchesRegularExpression('/<button[^>]*class="[^"]*tedi-button--icon-only tedi-date-time-field-modal__back"[^>]*aria-label="Back"[^>]*data-date-time-field-step="date"/s', $time);
        // canConfirm(): the date is still waiting for its time.
        $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*tedi-date-time-field-confirm/s', $time);
    }

    public function test_a_breakpoint_modal_renders_both_and_lets_the_browser_pick(): void
    {
        $html = $this->render(':open="true" modal="md"');

        $this->assertStringContainsString('x-data="tediDateField({ modal: &#039;md&#039; })"', $html);
        $this->assertStringContainsString('x-show="! modalActive &amp;&amp; ! fieldOverlayHidden"', $html);
        $this->assertHasClass('tedi-date-time-field-modal', $html, on: 'tedi-modal');
    }

    public function test_aria_describedby_goes_to_the_input(): void
    {
        $html = $this->render('aria-describedby="hint"');

        $this->assertMatchesRegularExpression('/<input[^>]*aria-describedby="hint"/s', $html);
        $this->assertDoesNotMatchRegularExpression('/<tedi-date-time-field[^>]*aria-describedby/s', $html);
    }

    public function test_day_constraints_reach_the_calendar(): void
    {
        $html = $this->render(':open="true" current-month="2026-03-01" min-date="2026-03-10" :disabled-days="[\'2026-03-12\']"');

        $this->assertMatchesRegularExpression('/data-date="2026-03-09"[^>]*aria-disabled="true"|aria-disabled="true"[^>]*data-date="2026-03-09"/s', $html);
        $this->assertMatchesRegularExpression('/data-date="2026-03-12"[^>]*aria-disabled="true"|aria-disabled="true"[^>]*data-date="2026-03-12"/s', $html);
    }
}
