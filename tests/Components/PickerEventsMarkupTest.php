<?php

namespace Tedi\Livewire\Tests\Components;

use Illuminate\Support\Facades\Blade;
use Tedi\Livewire\Tests\TestCase;

/**
 * The markup resources/js/src/picker-events.js reads at click time to turn a
 * calendar, date-field, time-picker or time-field click into upstream's next
 * state (`tedi-calendar-select`, `-prev`, `-next`, `-view-change`,
 * `tedi-date-field-*`, `tedi-time-picker-select`, `tedi-time-field-*`). The
 * script has no state of its own, so these hooks are its whole contract.
 */
class PickerEventsMarkupTest extends TestCase
{
    private const MONTH = '2030-05-01';

    private function element(string $pattern, string $html): string
    {
        $this->assertMatchesRegularExpression($pattern, $html);
        preg_match($pattern, $html, $matches);

        return $matches[0];
    }

    private function calendarState(string $html): array
    {
        $root = $this->element('/<div[^>]*data-calendar="[^"]*"[^>]*>/s', $html);
        $this->assertHasClass('tedi-calendar', $root);
        preg_match('/data-calendar="([^"]*)"/', $root, $m);

        return json_decode(html_entity_decode($m[1], ENT_QUOTES), true);
    }

    public function test_calendar_root_carries_its_state(): void
    {
        $state = $this->calendarState(Blade::render('<tedi:calendar current-month="2030-05-14" value="2030-05-20" />'));

        $this->assertSame([
            'mode' => 'single',
            'value' => '2030-05-20',
            'required' => false,
            'selectionLevel' => 'days',
            'view' => 'days',
            'currentMonth' => '2030-05-01',
            'yearPageStart' => 2025,
            'disabled' => false,
        ], $state);
    }

    public function test_calendar_state_normalises_the_value_per_mode(): void
    {
        $multiple = $this->calendarState(Blade::render(
            '<tedi:calendar mode="multiple" :current-month="$m" :value="[\'2030-05-03\', \'2030-05-09\']" :required="true" />',
            ['m' => self::MONTH],
        ));
        $this->assertSame(['2030-05-03', '2030-05-09'], $multiple['value']);
        $this->assertTrue($multiple['required']);

        $range = $this->calendarState(Blade::render(
            '<tedi:calendar mode="range" :current-month="$m" :value="[\'from\' => \'2030-05-03\', \'to\' => null]" />',
            ['m' => self::MONTH],
        ));
        $this->assertSame(['from' => '2030-05-03', 'to' => null], $range['value']);

        $empty = $this->calendarState(Blade::render('<tedi:calendar mode="multiple" :current-month="$m" />', ['m' => self::MONTH]));
        $this->assertSame([], $empty['value']);

        $state = $this->calendarState(Blade::render(
            '<tedi:calendar view="years" selection-level="months" :year-page-start="2040" :current-month="$m" :input-disabled="true" />',
            ['m' => self::MONTH],
        ));
        $this->assertSame('years', $state['view']);
        $this->assertSame('months', $state['selectionLevel']);
        $this->assertSame(2040, $state['yearPageStart']);
        $this->assertTrue($state['disabled']);
    }

    public function test_every_selectable_cell_carries_its_date(): void
    {
        $days = Blade::render('<tedi:calendar :current-month="$m" />', ['m' => self::MONTH]);
        $this->assertSame(42, preg_match_all('/<button[^>]*class="tedi-calendar-day-grid__day[^>]*data-date="\d{4}-\d{2}-\d{2}"/s', $days));
        $this->assertMatchesRegularExpression('/data-date-key="\d+"\s+data-date="2030-05-14"/', $days);

        $months = Blade::render('<tedi:calendar view="months" :current-month="$m" />', ['m' => self::MONTH]);
        $this->assertSame(12, substr_count($months, 'data-date="2030-'));
        $this->assertStringContainsString('data-date="2030-01-01"', $months);
        $this->assertStringContainsString('data-date="2030-12-01"', $months);

        $years = Blade::render('<tedi:calendar view="years" :year-page-start="2024" :current-month="$m" />', ['m' => self::MONTH]);
        $this->assertStringContainsString('data-date="2024-01-01"', $years);
        $this->assertStringContainsString('data-date="2035-01-01"', $years);
        $this->assertSame(12, preg_match_all('/data-date="\d{4}-01-01"/', $years));
    }

    public function test_header_controls_name_what_they_do(): void
    {
        $html = Blade::render('<tedi:calendar month-year-select-type="grid" :current-month="$m" />', ['m' => self::MONTH]);

        $this->assertMatchesRegularExpression('/<button[^>]*tedi-calendar-header__nav-button[^>]*data-calendar-nav="prev"/s', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*tedi-calendar-header__nav-button[^>]*data-calendar-nav="next"/s', $html);
        $this->assertMatchesRegularExpression('/tedi-calendar-header__label-button"[^>]*data-calendar-view="months"/s', $html);
        $this->assertMatchesRegularExpression('/tedi-calendar-header__label-button"[^>]*data-calendar-view="years"/s', $html);

        $html = Blade::render('<tedi:calendar :show-navigation="false" :current-month="$m" />', ['m' => self::MONTH]);
        $this->assertStringNotContainsString('data-calendar-nav', $html);
    }

    public function test_date_input_tags_carry_their_id(): void
    {
        $html = Blade::render(
            '<tedi:date-input mode="multiple" :tags="[[\'id\' => \'2030-05-03\', \'label\' => \'03.05.2030\'], [\'label\' => \'no id\']]" />'
        );

        $this->assertSame(1, substr_count($html, 'data-tag-id='));
        $this->assertMatchesRegularExpression('/<button[^>]*data-tag-id="2030-05-03"/s', $html);
    }

    public function test_date_field_marks_an_input_trigger(): void
    {
        $root = fn (string $html) => $this->element('/<div[^>]*>/', $html);

        $this->assertStringContainsString('data-calendar-trigger="input"', $root(Blade::render('<tedi:date-field calendar-trigger="input" />')));
        $this->assertStringNotContainsString('data-calendar-trigger', $root(Blade::render('<tedi:date-field />')));
        // No calendar, nothing to open from the input.
        $this->assertStringNotContainsString('data-calendar-trigger', $root(Blade::render('<tedi:date-field calendar-trigger="input" :enable-calendar="false" />')));
    }

    public function test_time_picker_carries_its_value_and_column_units(): void
    {
        $html = Blade::render('<tedi:time-picker value="09:30" />');

        $this->assertStringContainsString('data-value="09:30"', $this->element('/<div[^>]*>/', $html));
        $this->assertMatchesRegularExpression('/role="listbox"[^>]*data-unit="hour"/s', $html);
        $this->assertMatchesRegularExpression('/role="listbox"[^>]*data-unit="minute"/s', $html);

        $this->assertStringContainsString('data-value=""', $this->element('/<div[^>]*>/', Blade::render('<tedi:time-picker />')));
        $this->assertStringContainsString('data-value=""', $this->element('/<div[^>]*>/', Blade::render('<tedi:time-picker value="9:5" />')));
    }

    public function test_time_field_marks_an_input_trigger(): void
    {
        $root = fn (string $html) => $this->element('/<div[^>]*>/', $html);

        $this->assertStringContainsString('data-picker-trigger="input"', $root(Blade::render('<tedi:time-field picker-trigger="input" />')));
        $this->assertStringNotContainsString('data-picker-trigger', $root(Blade::render('<tedi:time-field />')));
        $this->assertStringNotContainsString('data-picker-trigger', $root(Blade::render('<tedi:time-field picker-trigger="input" picker-variant="none" />')));
    }

    // -- date-picker (deprecated upstream) -------------------------------------

    private function navigateOf(string $element): array
    {
        preg_match('/data-navigate="([^"]*)"/', $element, $m);

        return json_decode(html_entity_decode($m[1] ?? 'null', ENT_QUOTES), true) ?? [];
    }

    public function test_date_picker_controls_carry_the_state_they_lead_to(): void
    {
        $html = Blade::render('<tedi:date-picker input-id="dp" :open="true" month="2030-05-10" month-mode="grid" year-mode="grid" :start-year="2020" :end-year="2040" />');

        $prev = $this->element('/<button[^>]*aria-label="Previous month"[^>]*>/s', $html);
        $this->assertSame(['month' => '2030-04-01', 'view' => 'calendar-grid', 'yearPageIndex' => 0], $this->navigateOf($prev));
        $next = $this->element('/<button[^>]*aria-label="Next month"[^>]*>/s', $html);
        $this->assertSame('2030-06-01', $this->navigateOf($next)['month']);
        $month = $this->element('/<button[^>]*aria-label="Select month"[^>]*>/s', $html);
        $this->assertSame('month-grid', $this->navigateOf($month)['view']);
        // onYearClick(): the page holding the shown year (2030 is the 11th of 2020…).
        $year = $this->element('/<button[^>]*aria-label="Select year"[^>]*>/s', $html);
        $this->assertSame(['month' => '2030-05-01', 'view' => 'year-grid', 'yearPageIndex' => 0], $this->navigateOf($year));
        // Every day carries its date.
        $this->assertMatchesRegularExpression('/class="tedi-date-picker__day[^"]*"[^>]*data-date="2030-05-14"/s', $html);

        $months = Blade::render('<tedi:date-picker input-id="dp" :open="true" month="2030-05-10" current-view="month-grid" :disabled-days="$days" />', [
            'days' => array_map(fn ($d) => sprintf('2030-02-%02d', $d), range(1, 28)),
        ]);
        // February has no enabled day: upstream ignores the click, so it stays inert.
        $this->assertSame(11, substr_count($months, 'data-navigate="'));
        $this->assertStringNotContainsString('2030-02-01', $months);

        $years = Blade::render('<tedi:date-picker input-id="dp" :open="true" month="2030-05-10" current-view="year-grid" :start-year="2020" :end-year="2040" :year-page-index="1" />');
        $this->assertStringContainsString('&quot;month&quot;:&quot;2033-05-01&quot;', $years);
        $prevPage = $this->element('/<button[^>]*aria-label="Previous years"[^>]*>/s', $years);
        $this->assertSame(0, $this->navigateOf($prevPage)['yearPageIndex']);
    }

    public function test_date_picker_dropdown_picks_carry_the_navigation(): void
    {
        $html = Blade::render('<tedi:date-picker input-id="dp" :open="true" month="2030-05-10" :start-year="2029" :end-year="2031" />');

        $detail = fn (string $json) => "JSON.parse('".str_replace('"', '\\u0022', $json)."')";
        $this->assertStringContainsString("tedi-date-picker-month-select`, { value: '2', navigate: ".$detail('{"month":"2030-03-01","view":"calendar-grid","yearPageIndex":0}'), $html);
        $this->assertStringContainsString("tedi-date-picker-year-select`, { value: '2031', navigate: ".$detail('{"month":"2031-05-01","view":"calendar-grid","yearPageIndex":0}'), $html);
    }

    public function test_date_picker_panel_is_a_field_overlay(): void
    {
        $html = Blade::render('<tedi:date-picker input-id="dp" :open="true" current-view="month-grid" month="2030-05-10" />');
        $panel = $this->element('/<div class="tedi-date-picker__calendar"[^>]*>/s', $html);

        $this->assertStringContainsString('data-view="month-grid"', $panel);
        $this->assertStringContainsString('data-back="{&quot;month&quot;:&quot;2030-05-01&quot;,&quot;view&quot;:&quot;calendar-grid&quot;', $panel);
        $this->assertStringContainsString('x-show="! fieldOverlayHidden"', $panel);
        $this->assertStringContainsString('tediFieldOverlay(', $panel);
        $this->assertStringContainsString('tedi-date-picker-close', html_entity_decode($panel));

        // The ids follow the input id, so a morph keeps the grid.
        $again = Blade::render('<tedi:date-picker input-id="dp" :open="true" />');
        preg_match('/aria-controls="([^"]+)"/', $html, $a);
        preg_match('/aria-controls="([^"]+)"/', $again, $b);
        $this->assertSame($a[1], $b[1]);

        $this->assertStringContainsString('<tedi-date-picker data-input-trigger>', Blade::render('<tedi:date-picker :allow-manual-input="false" />'));
        $this->assertStringContainsString('<tedi-date-picker>', Blade::render('<tedi:date-picker />'));
    }

    // -- date-time-field ---------------------------------------------------------

    public function test_date_time_field_time_pickers_show_the_drafts_time(): void
    {
        $single = Blade::render('<tedi:date-time-field :open="true" value="2026-01-01 10:45" />');
        $this->assertStringContainsString('data-value="10:45"', $single);

        // timeOf(): no date, or a date still waiting for its time, is no time (Angular 11).
        $none = Blade::render('<tedi:date-time-field :open="true" />');
        $this->assertStringContainsString('data-value=""', $none);
        $this->assertStringContainsString('data-value=""', Blade::render('<tedi:date-time-field :open="true" value="2026-01-01 10:45" draft="2026-01-03" />'));

        $range = Blade::render('<tedi:date-time-field :open="true" mode="range" :value="[\'from\' => \'2026-01-01 09:15\', \'to\' => \'2026-01-05 18:30\']" />');
        $this->assertMatchesRegularExpression('/<div[^>]*data-value="09:15"[^>]*data-time-kind="from"/s', $range);
        $this->assertMatchesRegularExpression('/<div[^>]*data-value="18:30"[^>]*data-time-kind="to"/s', $range);
    }

    public function test_date_time_field_available_times_render_the_slot_grid(): void
    {
        $html = Blade::render('<tedi:date-time-field :open="true" :available-times="[\'09:00\', \'09:30\']" />');
        $this->assertSame(2, substr_count($html, 'type="radio"'));
        $this->assertStringContainsString('tedi-radio-card--hide-indicator', $html);

        // Multi-step: radio cards with their dot, upstream's `radio` grid variant.
        $multi = Blade::render('<tedi:date-time-field :open="true" layout="multi-step" step="time" :available-times="[\'09:00\']" />');
        $this->assertStringNotContainsString('tedi-radio-card--hide-indicator', $multi);

        // `[]` offers no times (Angular): the slot grid's empty message, not the wheel.
        $empty = Blade::render('<tedi:date-time-field :open="true" :available-times="[]" />');
        $this->assertStringNotContainsString('data-unit="hour"', $empty);
        $this->assertStringContainsString('tedi-time-picker__empty', $empty);
    }

    public function test_date_time_field_step_buttons_and_overlay(): void
    {
        $date = Blade::render('<tedi:date-time-field :open="true" layout="multi-step" value="2026-01-01 10:00" />');
        $this->assertMatchesRegularExpression('/<button[^>]*data-date-time-field-step="time"/s', $date);
        $time = Blade::render('<tedi:date-time-field :open="true" layout="multi-step" step="time" value="2026-01-01 10:00" />');
        $this->assertMatchesRegularExpression('/<button[^>]*data-date-time-field-step="date"/s', $time);

        $overlay = $this->element('/<div class="tedi-date-time-field__overlay"[^>]*>/s', $date);
        $this->assertStringContainsString('x-show="! fieldOverlayHidden"', $overlay);
        $this->assertStringContainsString('tedi-date-time-field-close', html_entity_decode($overlay));
        $this->assertStringContainsString('"maxHeight":true', html_entity_decode(str_replace('\\u0022', '"', $overlay)));

        $grid = Blade::render('<tedi:date-time-field :open="true" view="months" current-month="2030-05-01" />');
        $this->assertStringContainsString('tedi-calendar-month-grid', $grid);

        $switch = Blade::render('<tedi:date-time-field :open="true" mode="range" range-time-layout="button-group" :available-times="[\'09:00\']" />');
        $this->assertMatchesRegularExpression('/<button[^>]*data-date-time-field-range-end="from"/s', $switch);
        $this->assertMatchesRegularExpression('/<button[^>]*data-date-time-field-range-end="to"/s', $switch);
    }

    /** The events are installed by the bundle itself, once, with no Alpine scope. */
    public function test_the_bundle_installs_the_picker_events_once(): void
    {
        $js = file_get_contents(__DIR__.'/../../dist/tedi.js');

        foreach ([
            'tedi-calendar-select', 'tedi-calendar-prev', 'tedi-calendar-next', 'tedi-calendar-view-change',
            'tedi-date-field-open', 'tedi-date-field-close', 'tedi-date-field-clear', 'tedi-date-field-tag-remove', 'tedi-date-field-input',
            'tedi-time-picker-select', 'tedi-time-field-open', 'tedi-time-field-close', 'tedi-time-field-clear',
            'tedi-date-time-field-open', 'tedi-date-time-field-close', 'tedi-date-time-field-clear', 'tedi-date-time-field-step', 'tedi-date-time-field-range-end', 'tedi-date-time-field-input',
            'tedi-date-picker-open', 'tedi-date-picker-close', 'tedi-date-picker-select', 'tedi-date-picker-clear', 'tedi-date-picker-navigate', 'tedi-date-picker-input',
        ] as $event) {
            $this->assertStringContainsString($event, $js, $event);
        }

        $this->assertStringContainsString('__tediPickerEvents', $js);
    }
}
