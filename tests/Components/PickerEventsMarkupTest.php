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

    /** The events are installed by the bundle itself, once, with no Alpine scope. */
    public function test_the_bundle_installs_the_picker_events_once(): void
    {
        $js = file_get_contents(__DIR__.'/../../dist/tedi.js');

        foreach ([
            'tedi-calendar-select', 'tedi-calendar-prev', 'tedi-calendar-next', 'tedi-calendar-view-change',
            'tedi-date-field-open', 'tedi-date-field-close', 'tedi-date-field-clear', 'tedi-date-field-tag-remove', 'tedi-date-field-input',
            'tedi-time-picker-select', 'tedi-time-field-open', 'tedi-time-field-close', 'tedi-time-field-clear',
        ] as $event) {
            $this->assertStringContainsString($event, $js, $event);
        }

        $this->assertStringContainsString('__tediPickerEvents', $js);
    }
}
