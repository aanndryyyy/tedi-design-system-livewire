<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

class TimeComponentsTest extends TestCase
{
    /** Isolate one element from a rendered fragment so classesOf() inspects it alone. */
    private function element(string $pattern, string $html): string
    {
        $this->assertMatchesRegularExpression($pattern, $html);
        preg_match($pattern, $html, $matches);

        return $matches[0];
    }

    // -- time-picker ------------------------------------------------------

    public function test_time_picker_root_is_a_div_with_the_host_class(): void
    {
        $html = Blade::render('<tedi:time-picker />');

        $this->assertHasClass('tedi-time-picker', $html);
        $this->assertMatchesRegularExpression('/^\s*<div[^>]*class="[^"]*tedi-time-picker/', $html);
    }

    /**
     * Angular's host emits `--scroll` / `--slots` / `--dropdown`. Since Angular
     * 11 (#522) the date-time-field sheet styles `--scroll` and `--slots`, so
     * those are emitted; `--dropdown` still has no rule and stays dropped
     * (CONVENTIONS.md §4).
     */
    public function test_time_picker_variant_classes(): void
    {
        foreach (['scroll', 'slots', 'dropdown'] as $variant) {
            $html = Blade::render('<tedi:time-picker variant="'.$variant.'" />');

            foreach (['scroll', 'slots'] as $styled) {
                $variant === $styled
                    ? $this->assertHasClass('tedi-time-picker--'.$styled, $html, on: 'tedi-time-picker')
                    : $this->assertMissingClass('tedi-time-picker--'.$styled, $html, on: 'tedi-time-picker');
            }
            $this->assertMissingClass('tedi-time-picker--dropdown', $html, on: 'tedi-time-picker');
        }
    }

    /** `[class.tedi-time-picker--empty]="!safeValue()"` (Angular 11, #522). */
    public function test_time_picker_empty_class_follows_the_value(): void
    {
        $this->assertHasClass('tedi-time-picker--empty', Blade::render('<tedi:time-picker />'), on: 'tedi-time-picker');
        $this->assertHasClass('tedi-time-picker--empty', Blade::render('<tedi:time-picker value="25:00" />'), on: 'tedi-time-picker');
        $this->assertMissingClass('tedi-time-picker--empty', Blade::render('<tedi:time-picker value="10:30" />'), on: 'tedi-time-picker');
    }

    /** minTime / maxTime (Angular 11, #522): isHourDisabled / isMinuteDisabled / isTimeDisabled. */
    public function test_time_picker_bounds_disable_items_outside_them(): void
    {
        $html = Blade::render('<tedi:time-picker min-time="10:30" max-time="11:15" :minute-step="15" />');

        // Hours 10 and 11 hold an allowed minute; 9 and 12 do not.
        $this->assertMatchesRegularExpression('/class="tedi-time-picker__item tedi-time-picker__item--disabled"[^>]*hour-9"[^>]*aria-disabled="true"/s', $html);
        $this->assertMatchesRegularExpression('/class="tedi-time-picker__item"[^>]*hour-10"/s', $html);
        // No value: parkedTime() clamps 12:00 to the last allowed wheel time, 11:15.
        $this->assertMatchesRegularExpression('/class="tedi-time-picker__item tedi-time-picker__item--selected"[^>]*hour-11"/s', $html);
        $this->assertMatchesRegularExpression('/class="tedi-time-picker__item tedi-time-picker__item--selected"[^>]*minute-1"/s', $html);
        // Minutes in the parked hour 11: 00 and 15 allowed, 30 and 45 not.
        $this->assertMatchesRegularExpression('/class="tedi-time-picker__item tedi-time-picker__item--disabled"[^>]*minute-2"/s', $html);

        $slots = Blade::render('<tedi:time-picker variant="slots" min-time="10:00" :time-slots="[\'09:30\', \'10:00\']" />');
        $this->assertMatchesRegularExpression('/value="09:30"[^>]*disabled|disabled[^>]*value="09:30"/', $slots);
        $this->assertDoesNotMatchRegularExpression('/value="10:00"[^>]*disabled|disabled[^>]*value="10:00"/', $slots);

        $dropdown = Blade::render('<tedi:time-picker variant="dropdown" min-time="10:00" :time-slots="[\'09:30\', \'10:00\']" />');
        $this->assertMatchesRegularExpression('/tedi-time-picker__dropdown-item--disabled"[^>]*aria-disabled="true"[^>]*tabindex="-1"\s*>09:30/', $dropdown);
        $this->assertMatchesRegularExpression('/class="tedi-time-picker__dropdown-item"[^>]*tabindex="0"\s*>10:00/', $dropdown);
    }

    public function test_time_picker_disabled_and_bordered_classes(): void
    {
        $html = Blade::render('<tedi:time-picker />');
        $this->assertMissingClass('tedi-time-picker--disabled', $html, on: 'tedi-time-picker');
        $this->assertMissingClass('tedi-time-picker--bordered', $html, on: 'tedi-time-picker');

        $html = Blade::render('<tedi:time-picker :disabled="true" :border="true" />');
        $this->assertHasClass('tedi-time-picker--disabled', $html, on: 'tedi-time-picker');
        $this->assertHasClass('tedi-time-picker--bordered', $html, on: 'tedi-time-picker');
    }

    public function test_time_picker_scroll_branch_structure(): void
    {
        $html = Blade::render('<tedi:time-picker variant="scroll" />');

        $this->assertHasClass('tedi-time-picker__columns', $html, on: 'tedi-time-picker__columns');
        $this->assertHasClass('tedi-time-picker__separator', $html, on: 'tedi-time-picker__separator');
        $this->assertSame(2, substr_count($html, 'class="tedi-time-picker__column"'));
        $this->assertSame(24, preg_match_all('/id="[^"]*hour-\d+"/', $html));
        $this->assertSame(60, preg_match_all('/id="[^"]*minute-\d+"/', $html));
    }

    public function test_time_picker_minute_step_controls_the_minute_column(): void
    {
        $html = Blade::render('<tedi:time-picker :minute-step="15" />');

        $this->assertSame(4, preg_match_all('/id="[^"]*minute-\d+"/', $html));
        $this->assertStringContainsString('>45</button>', $html);
    }

    /**
     * CALENDAR-SPEC §3.1: `--selected` follows the scroll index, which seeds
     * from `selectedHour() ?? 12` / `floor(selectedMinute / minuteStep)`. With
     * no value Angular parks the wheel on hour 12 / minute index 0.
     */
    public function test_time_picker_parks_on_hour_twelve_when_there_is_no_value(): void
    {
        $html = Blade::render('<tedi:time-picker />');

        $this->assertMatchesRegularExpression('/aria-activedescendant="[^"]*hour-12"/', $html);
        $this->assertMatchesRegularExpression('/aria-activedescendant="[^"]*minute-0"/', $html);

        $twelve = $this->element('/<button[^>]*id="[^"]*hour-12"[^>]*>/', $html);
        $this->assertHasClass('tedi-time-picker__item--selected', $twelve);

        // …and nothing is reported as *selected* to assistive tech.
        $this->assertStringNotContainsString('aria-selected="true"', $html);
    }

    public function test_time_picker_highlights_the_value_when_one_is_given(): void
    {
        $html = Blade::render('<tedi:time-picker value="00:00" />');

        $this->assertMatchesRegularExpression('/aria-activedescendant="[^"]*hour-0"/', $html);
        $this->assertHasClass('tedi-time-picker__item--selected', $html, on: 'tedi-time-picker__item');

        $html = Blade::render('<tedi:time-picker />');
        $this->assertMissingClass('tedi-time-picker__item--selected', $html, on: 'tedi-time-picker__item');
    }

    public function test_time_picker_invalid_value_collapses_to_no_selection(): void
    {
        $html = Blade::render('<tedi:time-picker value="25:99" />');

        $this->assertMatchesRegularExpression('/aria-activedescendant="[^"]*hour-12"/', $html);
        $this->assertStringNotContainsString('aria-selected="true"', $html);
    }

    public function test_time_picker_scroll_aria_disabled_is_the_string_false_when_enabled(): void
    {
        // §0.7 trap 2: Angular binds a raw boolean here, so the attribute is
        // always present. A PHP `false` would be filtered out entirely.
        $html = Blade::render('<tedi:time-picker />');
        $this->assertSame(2, substr_count($html, 'aria-disabled="false"'));
        $this->assertStringContainsString('tabindex="0"', $html);

        $html = Blade::render('<tedi:time-picker :disabled="true" />');
        $this->assertSame(2, substr_count($html, 'aria-disabled="true"'));
        $this->assertStringContainsString('tabindex="-1"', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*\sdisabled/s', $html);
    }

    public function test_time_picker_dropdown_branch(): void
    {
        $html = Blade::render('<tedi:time-picker variant="dropdown" value="13:30" :time-slots="[\'12:30\', \'13:30\']" />');

        $this->assertHasClass('tedi-time-picker__dropdown', $html, on: 'tedi-time-picker__dropdown');

        $selected = $this->element('/<div[^>]*>13:30/', $html);
        $this->assertHasClass('tedi-time-picker__dropdown-item--selected', $selected);
        $this->assertStringContainsString('tabindex="0"', $selected);

        $other = $this->element('/<div[^>]*>12:30/', $html);
        $this->assertMissingClass('tedi-time-picker__dropdown-item--selected', $other);
        $this->assertStringContainsString('tabindex="-1"', $other);
    }

    public function test_time_picker_dropdown_roving_tabindex_falls_back_to_the_first_item(): void
    {
        $html = Blade::render('<tedi:time-picker variant="dropdown" :time-slots="[\'12:30\', \'13:30\']" />');

        $first = $this->element('/<div[^>]*>12:30/', $html);
        $this->assertStringContainsString('tabindex="0"', $first);
    }

    public function test_time_picker_dropdown_aria_disabled_is_omitted_when_enabled(): void
    {
        // Angular uses `isDisabled() ? true : null` here — the opposite of the
        // scroll columns' raw boolean binding.
        $html = Blade::render('<tedi:time-picker variant="dropdown" :time-slots="[\'12:30\']" />');
        $this->assertStringNotContainsString('aria-disabled', $html);

        $html = Blade::render('<tedi:time-picker variant="dropdown" :disabled="true" :time-slots="[\'12:30\']" />');
        $this->assertSame(2, substr_count($html, 'aria-disabled="true"'));
    }

    public function test_time_picker_empty_state_for_slot_variants(): void
    {
        foreach (['slots', 'dropdown'] as $variant) {
            $html = Blade::render('<tedi:time-picker variant="'.$variant.'" />');

            $this->assertHasClass('tedi-time-picker__empty', $html, on: 'tedi-time-picker__empty');
            $this->assertStringContainsString('No times available', $html);
        }
    }

    public function test_time_picker_slots_branch_composes_radio_cards(): void
    {
        $html = Blade::render('<tedi:time-picker variant="slots" value="11:30" :columns="2" :time-slots="[\'11:30\', \'12:00\']" />');

        $this->assertHasClass('tedi-time-picker__grid', $html, on: 'tedi-radio-card-group');
        $this->assertStringContainsString('role="radiogroup"', $html);
        $this->assertStringContainsString('style="display: grid; --tedi-time-picker-grid-columns: 2;"', $html);
        $this->assertHasClass('tedi-radio-card--secondary', $html, on: 'tedi-radio-card');
        $this->assertSame(2, substr_count($html, 'type="radio"'));
        $this->assertStringContainsString('value="11:30"', $html);
        $this->assertStringContainsString('checked', $html);
    }

    /** `tedi-time-picker__slot` is styled since Angular 11 (#522), so each card carries it. */
    public function test_time_picker_slot_class_is_on_each_card(): void
    {
        $html = Blade::render('<tedi:time-picker variant="slots" :time-slots="[\'11:30\']" />');

        $this->assertHasClass('tedi-time-picker__slot', $html, on: 'tedi-radio-card');
    }

    public function test_time_picker_slot_indicator_is_hidden_by_default(): void
    {
        $html = Blade::render('<tedi:time-picker variant="slots" :time-slots="[\'11:30\']" />');
        $this->assertHasClass('tedi-radio-card--hide-indicator', $html, on: 'tedi-radio-card');

        $html = Blade::render('<tedi:time-picker variant="slots" :show-slot-indicator="true" :time-slots="[\'11:30\']" />');
        $this->assertMissingClass('tedi-radio-card--hide-indicator', $html, on: 'tedi-radio-card');
    }

    public function test_time_picker_slots_share_a_radio_group_name(): void
    {
        $html = Blade::render('<tedi:time-picker variant="slots" name="shift" :time-slots="[\'11:30\', \'12:00\']" />');

        $this->assertSame(2, substr_count($html, 'name="shift"'));
    }

    public function test_time_picker_merges_consumer_attributes_on_the_root(): void
    {
        $html = Blade::render('<tedi:time-picker class="mine" data-x="1" />');

        $this->assertHasClass('mine', $html, on: 'tedi-time-picker');
        $this->assertStringContainsString('data-x="1"', $html);
    }

    // -- time-field -------------------------------------------------------

    public function test_time_field_root_carries_the_host_class(): void
    {
        $html = Blade::render('<tedi:time-field />');

        $this->assertHasClass('tedi-time-field', $html, on: 'tedi-time-field');
        // The default `modal="md"` is resolved in the browser by tediTimeField.
        $this->assertMatchesRegularExpression('/^\s*<div class="tedi-time-field"\s+x-data="tediTimeField\(\{ modal: \'md\' \}\)"\s*>/', $html);

        $html = Blade::render('<tedi:time-field :modal="false" />');
        $this->assertMatchesRegularExpression('/^\s*<div class="tedi-time-field"\s*>/', $html);

        // The root is static apart from the size modifiers (attributes go on the input).
        $html = Blade::render('<tedi:time-field class="mine" />');
        $this->assertSame(['tedi-time-field'], $this->classesOf($html, 'tedi-time-field'));
    }

    public function test_time_field_puts_wire_model_on_the_input(): void
    {
        $html = Blade::render('<tedi:time-field wire:model.live="algus" />');

        $this->assertMatchesRegularExpression(
            '/<input[^>]*wire:model\.live="algus"/', $html,
            'wire:model must land on the <input>, not a wrapper.'
        );
        $this->assertHasClass('tedi-time-field__input', $html, on: 'tedi-time-field__input');
    }

    public function test_time_field_input_base_attributes(): void
    {
        $html = Blade::render('<tedi:time-field input-id="aeg" placeholder="tt:mm" />');

        $input = $this->element('/<input[^>]*>/s', $html);
        $this->assertStringContainsString('type="text"', $input);
        $this->assertStringContainsString('inputmode="numeric"', $input);
        $this->assertStringContainsString('id="aeg"', $input);
        $this->assertStringContainsString('placeholder="tt:mm"', $input);
    }

    public function test_time_field_auto_generates_an_input_id(): void
    {
        $html = Blade::render('<tedi:time-field />');

        $this->assertMatchesRegularExpression('/id="tedi-time-field-[0-9a-f]{8}"/', $html);
    }

    /** BRIEF's value ruling: never emit value="" — it would blank a bound field. */
    public function test_time_field_emits_value_only_when_non_empty(): void
    {
        // Scoped to the <input>: other nested components legitimately emit
        // `value=` (the slots radios) and would make a document-wide assertion
        // pass or fail for the wrong reason.
        $input = $this->element('/<input[^>]*>/s', Blade::render('<tedi:time-field />'));
        $this->assertStringNotContainsString('value=', $input);

        $input = $this->element('/<input[^>]*>/s', Blade::render('<tedi:time-field value="13:30" />'));
        $this->assertStringContainsString('value="13:30"', $input);
    }

    public function test_time_field_aria_invalid_is_absent_unless_invalid(): void
    {
        $input = $this->element('/<input[^>]*>/s', Blade::render('<tedi:time-field />'));
        $this->assertStringNotContainsString('aria-invalid', $input);

        $input = $this->element('/<input[^>]*>/s', Blade::render('<tedi:time-field :invalid="true" />'));
        $this->assertStringContainsString('aria-invalid="true"', $input);
    }

    public function test_time_field_popover_branch_and_button_trigger_class(): void
    {
        $html = Blade::render('<tedi:time-field />');
        $this->assertSame(['tedi-popover', 'tedi-time-field__popover'], $this->classesOf($html, 'tedi-time-field__popover'));
        $this->assertHasClass('tedi-time-field__field--button-trigger', $html, on: 'tedi-time-field__field');

        $html = Blade::render('<tedi:time-field picker-trigger="input" />');
        $this->assertMissingClass('tedi-time-field__field--button-trigger', $html, on: 'tedi-time-field__field');
    }

    public function test_time_field_input_trigger_makes_the_input_readonly(): void
    {
        $input = $this->element('/<input[^>]*>/s', Blade::render('<tedi:time-field />'));
        $this->assertStringNotContainsString('readonly', $input);

        $input = $this->element('/<input[^>]*>/s', Blade::render('<tedi:time-field picker-trigger="input" />'));
        $this->assertStringContainsString('readonly', $input);

        // …but not when there is no picker to open.
        $input = $this->element('/<input[^>]*>/s', Blade::render('<tedi:time-field picker-trigger="input" picker-variant="none" />'));
        $this->assertStringNotContainsString('readonly', $input);
    }

    public function test_time_field_open_renders_the_picker_inline(): void
    {
        $html = Blade::render('<tedi:time-field />');
        $this->assertStringNotContainsString('tedi-time-field__popover-content', $html);
        $this->assertStringNotContainsString('aria-expanded', $html);
        $this->assertMissingClass('tedi-time-field__icon--open', $html, on: 'tedi-time-field__icon');

        $html = Blade::render('<tedi:time-field :open="true" />');
        $this->assertHasClass('tedi-time-field__popover-content', $html, on: 'tedi-time-field__popover-content');
        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertHasClass('tedi-time-field__icon--open', $html, on: 'tedi-time-field__icon');
        $this->assertHasClass('tedi-time-picker', $html, on: 'tedi-time-picker');
    }

    public function test_time_field_forwards_picker_props(): void
    {
        $html = Blade::render(
            '<tedi:time-field :open="true" picker-variant="dropdown" value="13:30" :time-slots="[\'12:30\', \'13:30\']" />'
        );

        $this->assertHasClass('tedi-time-picker__dropdown', $html, on: 'tedi-time-picker__dropdown');
        $this->assertStringContainsString('>13:30</div>', $html);
    }

    public function test_time_field_without_a_picker_renders_a_static_icon(): void
    {
        $html = Blade::render('<tedi:time-field picker-variant="none" />');

        $this->assertStringNotContainsString('class="tedi-time-field__popover"', $html);
        $this->assertHasClass('tedi-time-field__icon--static', $html, on: 'tedi-time-field__icon');
        $this->assertStringContainsString('aria-hidden="true"', $html);
    }

    public function test_time_field_disabled_drops_the_popover_and_disables_the_icon(): void
    {
        $html = Blade::render('<tedi:time-field :disabled="true" />');

        $this->assertStringNotContainsString('class="tedi-time-field__popover"', $html);
        $this->assertMissingClass('tedi-time-field__field--button-trigger', $html, on: 'tedi-time-field__field');
        $this->assertMissingClass('tedi-time-field__icon--static', $html, on: 'tedi-time-field__icon');
        $this->assertMatchesRegularExpression('/<input[^>]*disabled/s', $html);
        $this->assertStringContainsString('tedi-button--neutral', $html);
    }

    public function test_time_field_clear_button_visibility(): void
    {
        $html = Blade::render('<tedi:time-field />');
        $this->assertStringNotContainsString('tedi-time-field__clear', $html);

        $html = Blade::render('<tedi:time-field value="13:30" />');
        $this->assertHasClass('tedi-time-field__clear', $html, on: 'tedi-time-field__clear');
        $this->assertHasClass('tedi-separator--vertical', $html, on: 'tedi-separator');

        $html = Blade::render('<tedi:time-field value="13:30" :clearable="false" />');
        $this->assertStringNotContainsString('tedi-time-field__clear', $html);

        // Angular 9.0: a disabled field hides the button rather than disabling it.
        $html = Blade::render('<tedi:time-field value="13:30" :disabled="true" />');
        $this->assertStringNotContainsString('tedi-time-field__clear', $html);
        $html = Blade::render('<tedi:time-field value="13:30" />');
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*tedi-time-field__clear[^>]*disabled/s', $html);

        // clearable is set once on the form-field (#572); the field's own wins.
        $html = Blade::render('<tedi:form-field :clearable="false"><tedi:time-field value="13:30" /></tedi:form-field>');
        $this->assertStringNotContainsString('tedi-time-field__clear', $html);
        $html = Blade::render('<tedi:form-field :clearable="false"><tedi:time-field value="13:30" :clearable="true" /></tedi:form-field>');
        $this->assertHasClass('tedi-time-field__clear', $html, on: 'tedi-time-field__clear');
    }

    /** resolvedSize(): own `size`, then the wrapping form-field's, then `default`. */
    public function test_time_field_size_classes(): void
    {
        $html = Blade::render('<tedi:time-field />');
        $this->assertSame(['tedi-time-field'], $this->classesOf($html, 'tedi-time-field'));

        $html = Blade::render('<tedi:time-field size="small" />');
        $this->assertHasClass('tedi-time-field--small', $html, on: 'tedi-time-field');

        $html = Blade::render('<tedi:form-field size="large"><tedi:time-field /></tedi:form-field>');
        $this->assertHasClass('tedi-time-field--large', $html, on: 'tedi-time-field');

        $html = Blade::render('<tedi:form-field size="small"><tedi:time-field size="default" /></tedi:form-field>');
        $this->assertMissingClass('tedi-time-field--small', $html, on: 'tedi-time-field');
    }

    /** Angular 8.0: `.tedi-time-field__field` paints the surface on both branches. */
    public function test_time_field_paints_its_own_surface(): void
    {
        foreach (['', 'picker-variant="none"'] as $branch) {
            $html = Blade::render('<tedi:time-field '.$branch.' />');
            $this->assertHasClass('tedi-field-surface', $html, on: 'tedi-time-field__field');
        }

        $html = Blade::render('<tedi:time-field :invalid="true" :disabled="true" />');
        $this->assertHasClass('tedi-field-surface--invalid', $html, on: 'tedi-time-field__field');
        $this->assertHasClass('tedi-field-surface--disabled', $html, on: 'tedi-time-field__field');

        $html = Blade::render('<tedi:form-field :valid="true"><tedi:time-field /></tedi:form-field>');
        $this->assertHasClass('tedi-field-surface--valid', $html, on: 'tedi-time-field__field');

        $html = Blade::render('<tedi:form-field :invalid="true"><tedi:time-field /></tedi:form-field>');
        $this->assertHasClass('tedi-field-surface--invalid', $html, on: 'tedi-time-field__field');
        $this->assertStringContainsString('aria-invalid="true"', $html);

        // A form-field with an icon renders a box that owns the surface.
        $html = Blade::render('<tedi:form-field icon="info"><tedi:time-field /></tedi:form-field>');
        $this->assertMissingClass('tedi-field-surface', $html, on: 'tedi-time-field__field');
    }

    public function test_time_field_icon_is_labelled(): void
    {
        $html = Blade::render('<tedi:time-field />');

        $this->assertStringContainsString('aria-label="Select time"', $html);
        $this->assertStringContainsString('aria-haspopup="dialog"', $html);
        $this->assertStringContainsString('>schedule</tedi-icon>', $html);
    }

    public function test_time_field_input_takes_name_required_and_described_by(): void
    {
        // Angular 10 (#801): the feedback text is linked to the input, and the
        // input carries name / required for native form submission.
        $html = Blade::render('<tedi:form-field><tedi:time-field input-id="t" name="algus" required aria-describedby="t-feedback" /></tedi:form-field>');
        $this->assertSame(1, preg_match('/<input[^>]*tedi-time-field__input[^>]*>/s', $html, $m));
        $this->assertStringContainsString('name="algus"', $m[0]);
        $this->assertStringContainsString('required', $m[0]);
        $this->assertStringContainsString('aria-describedby="t-feedback"', $m[0]);
    }

    // -- time-field: the popover panel and its placement -------------------

    /** `<tedi-popover>`'s panel: the container around a maxWidth="none" popover content. */
    public function test_time_field_popover_panel_markup(): void
    {
        $html = Blade::render('<tedi:time-field :open="true" :modal="false" />');

        $this->assertMatchesRegularExpression('/<div class="tedi-time-field__field[^"]*"\s+id="(tedi-time-field-popover-[0-9a-f]{8})_trigger"/', $html);
        preg_match('/id="(tedi-time-field-popover-[0-9a-f]{8})_trigger"/', $html, $m);
        $id = $m[1];

        $panel = $this->element('/<div\s+id="'.$id.'"[^>]*>/s', $html);
        $this->assertSame(['tedi-popover__container'], $this->classesOf($panel));
        $this->assertStringContainsString('role="dialog"', $panel);
        $this->assertStringContainsString('tabindex="-1"', $panel);
        $this->assertStringContainsString('aria-labelledby="'.$id.'_trigger"', $panel);
        $this->assertStringContainsString('data-placement="bottom"', $panel);
        $this->assertStringContainsString('x-bind:data-placement="fieldOverlaySide"', $panel);
        // Escape and an outside press hide it on the client (tediFieldOverlay).
        $this->assertStringContainsString('x-show="! fieldOverlayHidden"', $panel);
        $this->assertStringNotContainsString('modalActive', $panel);

        $content = $this->classesOf($html, 'tedi-time-field__popover-content');
        sort($content);
        // No width preset class: upstream's maxWidth="none".
        $this->assertSame(['tedi-popover-content', 'tedi-time-field__popover-content'], $content);
    }

    /** popoverPosition() run through toConnectedPositions(…, preventOverflow), the popover's 8px and push. */
    public function test_time_field_popover_position_list(): void
    {
        $config = function (string $html): array {
            $this->assertMatchesRegularExpression('/tediFieldOverlay\(JSON\.parse\(\'(.*?)\'\)\)/', $html);
            preg_match('/tediFieldOverlay\(JSON\.parse\(\'(.*?)\'\)\)/', $html, $m);

            return json_decode(json_decode('"'.$m[1].'"'), true);
        };

        $this->assertSame([
            'anchor' => '.tedi-time-field__field',
            'positions' => ['bottom-end', 'bottom-start', 'top-end', 'top-start'],
            'gap' => 8,
            'push' => true,
            'closeEvent' => 'tedi-time-field-close',
            'host' => '.tedi-time-field',
            'returnFocus' => '.tedi-time-field__input',
            'initialFocus' => '[data-unit="hour"]|.tedi-time-picker input:checked|.tedi-time-picker input:not([disabled])|.tedi-time-picker [role="option"][tabindex="0"]',
        ], $config(Blade::render('<tedi:time-field :open="true" />')));

        $this->assertSame(
            ['bottom-start', 'bottom-end', 'top-start', 'top-end'],
            $config(Blade::render('<tedi:time-field :open="true" picker-trigger="input" />'))['positions'],
        );
    }

    // -- time-field: the modal branch (time-picker-modal) ----------------

    public function test_time_field_modal_true_renders_only_the_modal(): void
    {
        $html = Blade::render('<tedi:time-field :open="true" :modal="true" value="09:30" />');

        $this->assertStringNotContainsString('tedi-popover__container', $html);
        $this->assertStringNotContainsString('x-data="tediTimeField', $html);
        $this->assertSame(
            ['tedi-modal', 'tedi-modal--small', 'tedi-modal--sm', 'tedi-modal--center', 'tedi-modal--open', 'tedi-time-picker-modal'],
            $this->classesOf($html, 'tedi-time-picker-modal'),
        );

        $modal = $this->element('/<tedi-modal\b[^>]*>/s', $html);
        $this->assertStringContainsString('style="--_tedi-modal-max-width: var(--tedi-containers-03);"', $modal);
        $this->assertStringContainsString('tediModal({ open: true', $modal);
        $this->assertStringNotContainsString('x-effect', $modal);

        // The heading names the dialog, server-side.
        preg_match('/<h2 id="([^"]+)">Time<\/h2>/', $html, $m);
        $this->assertNotEmpty($m);
        $this->assertStringContainsString('aria-labelledby="'.$m[1].'"', $this->element('/<div\s+class="tedi-modal__dialog"[^>]*>/s', $html));

        $this->assertHasClass('tedi-time-picker-modal__content', $html, on: 'tedi-time-picker-modal__content');
        $this->assertMatchesRegularExpression('/>\s*Cancel\s*</', $html);
        $this->assertMatchesRegularExpression('/>\s*Confirm\s*</', $html);
        $this->assertStringContainsString('$dispatch(`tedi-time-field-confirm`); close()', $html);
        $this->assertStringContainsString("requestClose('programmatic')", $html);
    }

    /** The modal's picker shows `draft`, falling back to `value`. */
    public function test_time_field_modal_picker_shows_the_draft(): void
    {
        $selected = function (string $html): array {
            preg_match_all('/aria-selected="true"[^>]*>\s*(\d\d)\s*</', $html, $m);

            return $m[1];
        };

        $this->assertSame(['09', '30'], $selected(Blade::render('<tedi:time-field :open="true" :modal="true" value="09:30" />')));
        $this->assertSame(['14', '45'], $selected(Blade::render('<tedi:time-field :open="true" :modal="true" value="09:30" draft="14:45" />')));
    }

    /** A breakpoint name (default `md`) renders both branches, resolved by tediTimeField. */
    public function test_time_field_modal_breakpoint_renders_both_branches(): void
    {
        foreach (['sm', 'md', 'lg', 'xl'] as $bp) {
            $html = Blade::render('<tedi:time-field :open="true" modal="'.$bp.'" />');

            $this->assertStringContainsString('x-data="tediTimeField({ modal: \''.$bp.'\' })"', $html);
            $panel = $this->element('/<div\s+id="tedi-time-field-popover-[0-9a-f]{8}"[^>]*>/s', $html);
            $this->assertStringContainsString('x-show="! modalActive &amp;&amp; ! fieldOverlayHidden"', $panel);

            $modal = $this->element('/<tedi-modal\b[^>]*>/s', $html);
            $this->assertStringContainsString('x-effect="modalActive ? show() : close()"', $modal);
            $this->assertStringContainsString('tediModal({ open: false', $modal);
            $this->assertMissingClass('tedi-modal--open', $html, on: 'tedi-time-picker-modal');
        }

        // The icon's popup ARIA follows the branch.
        $icon = $this->element('/<button[^>]*tedi-time-field__icon[^>]*>/s', Blade::render('<tedi:time-field :open="true" />'));
        $this->assertStringContainsString('aria-haspopup="dialog"', $icon);
        $this->assertStringContainsString('x-bind:aria-haspopup="modalActive ? null : &#039;dialog&#039;"', $icon);
        $this->assertStringContainsString('x-bind:aria-expanded="modalActive ? null : &#039;true&#039;"', $icon);
    }

    public function test_time_field_modal_needs_open_a_picker_and_an_enabled_field(): void
    {
        $this->assertStringNotContainsString('tedi-time-picker-modal', Blade::render('<tedi:time-field :modal="true" />'));
        $this->assertStringNotContainsString('tedi-time-picker-modal', Blade::render('<tedi:time-field :open="true" :modal="false" />'));
        $this->assertStringNotContainsString('tedi-time-picker-modal', Blade::render('<tedi:time-field :open="true" :modal="true" :disabled="true" />'));
        $this->assertStringNotContainsString('tedi-time-picker-modal', Blade::render('<tedi:time-field :open="true" :modal="true" picker-variant="none" />'));

        // No picker, no breakpoint scope either.
        $this->assertStringNotContainsString('tediTimeField', Blade::render('<tedi:time-field picker-variant="none" />'));
    }

    /** `modal`, `fullscreen` and `draft` are props, never leaked onto the input. */
    public function test_time_field_modal_props_do_not_leak(): void
    {
        $input = $this->element('/<input[^>]*>/s', Blade::render('<tedi:time-field modal="sm" fullscreen="md" draft="10:00" />'));

        foreach (['modal=', 'fullscreen', 'draft='] as $leak) {
            $this->assertStringNotContainsString($leak, $input);
        }
    }
}
