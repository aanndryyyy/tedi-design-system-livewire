<?php

namespace Tedi\Livewire\View;

/**
 * Which months and years of a calendar have no selectable day left — the
 * server-side counterpart of the matcher walk upstream does for the header's
 * month/year dropdowns, the month/year grids and the prev/next buttons:
 *
 * - calendar.component.ts `effectiveIsMonthDisabled()` /
 *   `effectiveIsYearDisabled()` and calendar-header.component.ts
 *   `isMonthFullyDisabled()` / `isYearFullyDisabled()`: a month is disabled
 *   when every one of its days matches a disabled matcher, a year when all
 *   twelve months are.
 * - date-picker.component.ts `disabledMonths()` / `disabledYears()` /
 *   `getFirstEnabledDayOfMonth()`: the same rule over the picker's matchers.
 *
 * Upstream's matchers are objects and callables; the Blade components take
 * flat 'Y-m-d' lists instead (CONVENTIONS.md §5), plus `minDate` / `maxDate`
 * for the `{ before }` / `{ after }` matchers a list cannot express — every
 * past date, say. The rules a day is disabled by:
 *
 * - it is in `disabledDays` or `unavailableDays`;
 * - `availableDays` is non-empty and does not list it (an empty whitelist
 *   means "no whitelist", as everywhere else in this family);
 * - it is before `minDate` or after `maxDate` (the boundary days stay
 *   enabled, as `{ before }` / `{ after }` are strict).
 *
 * Every walk is over the listed days, never over the calendar, so a year list
 * of 120 entries costs a handful of array lookups per month.
 */
final class CalendarAvailability
{
    /** @var array<string, list<string>> 'Y-m' => blocked 'Y-m-d' days, distinct */
    private array $blocked = [];

    /** @var array<string, list<string>> 'Y-m' => whitelisted 'Y-m-d' days, distinct */
    private array $available = [];

    private bool $hasWhitelist;

    private ?string $minDate;

    private ?string $maxDate;

    /** @var array<string, bool> memo of isMonthDisabled(), keyed 'Y-m' */
    private array $memo = [];

    public function __construct(
        iterable $disabledDays = [],
        iterable $availableDays = [],
        iterable $unavailableDays = [],
        mixed $minDate = null,
        mixed $maxDate = null,
    ) {
        foreach ([$disabledDays, $unavailableDays] as $list) {
            foreach ($list as $day) {
                if (($ymd = self::normalize($day)) !== null) {
                    $this->blocked[substr($ymd, 0, 7)][$ymd] = $ymd;
                }
            }
        }

        foreach ($availableDays as $day) {
            if (($ymd = self::normalize($day)) !== null) {
                $this->available[substr($ymd, 0, 7)][$ymd] = $ymd;
            }
        }

        $this->blocked = array_map('array_values', $this->blocked);
        $this->available = array_map('array_values', $this->available);
        $this->hasWhitelist = $this->available !== [];
        $this->minDate = self::normalize($minDate);
        $this->maxDate = self::normalize($maxDate);
    }

    /** Any strtotime()-able value, timestamp or DateTimeInterface → 'Y-m-d', or null. */
    public static function normalize(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_int($value)) {
            return date('Y-m-d', $value);
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        $ts = strtotime($value);

        return $ts === false ? null : date('Y-m-d', $ts);
    }

    /** Is this one day disabled? */
    public function isDayDisabled(string $ymd): bool
    {
        if ($this->minDate !== null && $ymd < $this->minDate) {
            return true;
        }

        if ($this->maxDate !== null && $ymd > $this->maxDate) {
            return true;
        }

        $key = substr($ymd, 0, 7);

        if (in_array($ymd, $this->blocked[$key] ?? [], true)) {
            return true;
        }

        return $this->hasWhitelist && ! in_array($ymd, $this->available[$key] ?? [], true);
    }

    /** Is every day of month `$month` (1–12) of `$year` disabled? Out-of-range months normalise. */
    public function isMonthDisabled(int $year, int $month): bool
    {
        $ts = mktime(0, 0, 0, $month, 1, $year);
        $key = date('Y-m', $ts);

        return $this->memo[$key] ??= $this->computeMonthDisabled($key, $ts);
    }

    /** Is every month of `$year` disabled? */
    public function isYearDisabled(int $year): bool
    {
        for ($month = 1; $month <= 12; $month++) {
            if (! $this->isMonthDisabled($year, $month)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The disabled months of `$year` as 0-based indices (0 = January) — the
     * shape upstream's `disabledMonths: Set<number>` and this package's month
     * grids take.
     *
     * @return list<int>
     */
    public function disabledMonthIndexes(int $year): array
    {
        $indexes = [];

        for ($month = 1; $month <= 12; $month++) {
            if ($this->isMonthDisabled($year, $month)) {
                $indexes[] = $month - 1;
            }
        }

        return $indexes;
    }

    /**
     * The disabled years of `$years`.
     *
     * @param  iterable<int>  $years
     * @return list<int>
     */
    public function disabledYears(iterable $years): array
    {
        $disabled = [];

        foreach ($years as $year) {
            if ($this->isYearDisabled((int) $year)) {
                $disabled[] = (int) $year;
            }
        }

        return $disabled;
    }

    /**
     * The days from `$from` to `$to` (inclusive, 'Y-m-d') that only `minDate` /
     * `maxDate` disable — what a day grid, which takes a flat list, needs on
     * top of `disabledDays` to show the bounds.
     *
     * @return list<string>
     */
    public function boundDisabledDays(string $from, string $to): array
    {
        if ($this->minDate === null && $this->maxDate === null) {
            return [];
        }

        $days = [];
        $ts = strtotime($from);
        $end = strtotime($to);

        while ($ts !== false && $ts <= $end) {
            $ymd = date('Y-m-d', $ts);

            if (($this->minDate !== null && $ymd < $this->minDate) || ($this->maxDate !== null && $ymd > $this->maxDate)) {
                $days[] = $ymd;
            }

            $ts = strtotime('+1 day', $ts);
        }

        return $days;
    }

    private function computeMonthDisabled(string $key, int $firstTs): bool
    {
        $first = date('Y-m-d', $firstTs);
        $last = date('Y-m-t', $firstTs);

        // The part of the month inside [minDate, maxDate].
        $start = $this->minDate !== null && $this->minDate > $first ? $this->minDate : $first;
        $end = $this->maxDate !== null && $this->maxDate < $last ? $this->maxDate : $last;

        if ($start > $end) {
            return true;
        }

        $inSpan = fn (string $ymd): bool => $ymd >= $start && $ymd <= $end;
        $blocked = array_filter($this->blocked[$key] ?? [], $inSpan);

        if ($this->hasWhitelist) {
            return array_diff(array_filter($this->available[$key] ?? [], $inSpan), $blocked) === [];
        }

        // round(): a DST switch inside the span makes it an hour short or long.
        $spanDays = (int) round((strtotime($end) - strtotime($start)) / 86400) + 1;

        return count($blocked) >= $spanDays;
    }
}
