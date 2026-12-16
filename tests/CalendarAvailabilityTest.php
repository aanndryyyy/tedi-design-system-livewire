<?php

namespace Tedi\Livewire\Tests;

use Tedi\Livewire\View\CalendarAvailability;

class CalendarAvailabilityTest extends TestCase
{
    public function test_nothing_is_disabled_without_rules(): void
    {
        $a = new CalendarAvailability;

        $this->assertFalse($a->isMonthDisabled(2030, 5));
        $this->assertSame([], $a->disabledMonthIndexes(2030));
        $this->assertSame([], $a->disabledYears(range(2000, 2040)));
    }

    public function test_a_month_is_disabled_only_when_every_day_is(): void
    {
        $february = array_map(fn ($d) => sprintf('2030-02-%02d', $d), range(1, 28));
        $a = new CalendarAvailability(disabledDays: array_slice($february, 1), unavailableDays: [$february[0]]);

        $this->assertTrue($a->isMonthDisabled(2030, 2));
        $this->assertSame([1], $a->disabledMonthIndexes(2030));
        $this->assertFalse((new CalendarAvailability(array_slice($february, 1)))->isMonthDisabled(2030, 2));
    }

    public function test_min_and_max_date_are_strict(): void
    {
        $a = new CalendarAvailability(minDate: '2030-03-31', maxDate: '2030-10-01');

        $this->assertSame([0, 1, 10, 11], $a->disabledMonthIndexes(2030));
        $this->assertTrue($a->isDayDisabled('2030-03-30'));
        $this->assertFalse($a->isDayDisabled('2030-03-31'));
        $this->assertFalse($a->isDayDisabled('2030-10-01'));
        $this->assertSame([2029, 2031], $a->disabledYears([2029, 2030, 2031]));
        $this->assertSame(['2030-03-29', '2030-03-30'], $a->boundDisabledDays('2030-03-29', '2030-04-01'));
    }

    public function test_a_whitelist_disables_every_month_it_does_not_reach(): void
    {
        $a = new CalendarAvailability(availableDays: ['2030-05-10', '2030-06-01'], disabledDays: ['2030-06-01']);

        $this->assertSame([0, 1, 2, 3, 5, 6, 7, 8, 9, 10, 11], $a->disabledMonthIndexes(2030));
        $this->assertTrue($a->isYearDisabled(2031));
    }

    public function test_a_dst_switch_inside_the_span_does_not_shorten_it(): void
    {
        // Europe/Tallinn moves to summer time on the last Sunday of March.
        $tz = date_default_timezone_get();
        date_default_timezone_set('Europe/Tallinn');

        try {
            $march = array_map(fn ($d) => sprintf('2030-03-%02d', $d), range(1, 30));
            $this->assertFalse((new CalendarAvailability($march))->isMonthDisabled(2030, 3));
            $this->assertTrue((new CalendarAvailability([...$march, '2030-03-31']))->isMonthDisabled(2030, 3));
        } finally {
            date_default_timezone_set($tz);
        }
    }

    public function test_out_of_range_months_normalise(): void
    {
        $a = new CalendarAvailability(maxDate: '2030-12-31');

        $this->assertTrue($a->isMonthDisabled(2030, 13));
        $this->assertFalse($a->isMonthDisabled(2031, 0));
    }
}
