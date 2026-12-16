<?php

namespace App\Support;

/**
 * What upstream's date field derives from its `Date` values, for the stories'
 * Livewire owners (resources/views/livewire/*-state.blade.php): the default
 * `formatDate` (`formatLocaleDate()` under the `et` locale, `dd.mm.yyyy`, a
 * range joined with " – "), the default single-date parse, and the matcher
 * check that rejects a typed disabled day. Values are 'Y-m-d' strings, the
 * shape `tedi:calendar` takes.
 */
final class StoryDates
{
    /** `$pattern` stands in for a story's custom `formatDate` (the Year Grid story's 'Y'). */
    public static function format(?string $date, string $pattern = 'd.m.Y'): string
    {
        $ts = $date ? strtotime($date) : false;

        return $ts === false ? '' : date($pattern, $ts);
    }

    /** date-field.component.ts defaultFormat(); multiple mode shows tags instead. */
    public static function display(mixed $value, string $mode, string $pattern = 'd.m.Y'): string
    {
        if ($mode === 'multiple' || $value === null || $value === '' || $value === []) {
            return '';
        }

        if ($mode === 'range' && is_array($value)) {
            $from = self::format($value['from'] ?? null, $pattern);
            $to = self::format($value['to'] ?? null, $pattern);

            return $to === '' ? $from : $from.' – '.$to;
        }

        return is_string($value) ? self::format($value, $pattern) : '';
    }

    /** tagsForMultipleMode(): the tag id is the day, so a tag close removes it. */
    public static function tags(mixed $value, string $mode, string $pattern = 'd.m.Y'): array
    {
        if ($mode !== 'multiple' || ! is_array($value)) {
            return [];
        }

        return array_map(fn ($day) => ['id' => $day, 'label' => self::format($day, $pattern)], array_values($value));
    }

    /** parseLocaleDate(…, 'et'): `d.m.yyyy`, else null. */
    public static function parse(string $text): ?string
    {
        if (! preg_match('/^\s*(\d{1,2})\.(\d{1,2})\.(\d{4})\s*$/', $text, $m)) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[1], (int) $m[3])
            ? sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1])
            : null;
    }

    /** parsedValueIsDisabled(): the field's disabled days and min / max. */
    public static function isDisabled(string $day, array $field): bool
    {
        if (in_array($day, $field['disabledDays'] ?? [], true)) {
            return true;
        }

        if (! empty($field['minDate']) && $day < $field['minDate']) {
            return true;
        }

        return ! empty($field['maxDate']) && $day > $field['maxDate'];
    }

    /** The month a value opens the calendar on (deriveAnchor()). */
    public static function anchor(mixed $value): ?string
    {
        $day = is_array($value) ? ($value['from'] ?? ($value[0] ?? null)) : $value;

        return is_string($day) && $day !== '' ? substr($day, 0, 7).'-01' : null;
    }
}
