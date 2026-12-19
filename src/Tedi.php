<?php

namespace Tedi\Livewire;

use Illuminate\Support\HtmlString;

class Tedi
{
    /**
     * URL of a published dist/ file, under `config('tedi.asset_path')`.
     */
    public static function asset(string $file): string
    {
        return asset(config('tedi.asset_path', 'vendor/tedi').'/'.$file);
    }

    /**
     * Emit the stylesheet link tag for the compiled TEDI stylesheet.
     */
    public static function styles(): HtmlString
    {
        $href = self::asset('tedi.css');

        return new HtmlString('<link rel="stylesheet" href="'.e($href).'">');
    }

    /**
     * Emit the Alpine behaviours bundle for interactive components.
     */
    public static function scripts(): HtmlString
    {
        // Most components inline their Alpine behaviour, so the bundle is
        // optional. Emit nothing rather than a 404-ing <script> when it hasn't
        // been published.
        if (! file_exists(public_path(config('tedi.asset_path', 'vendor/tedi').'/tedi.js'))) {
            return new HtmlString('');
        }

        $src = self::asset('tedi.js');

        return new HtmlString('<script src="'.e($src).'" defer></script>');
    }

    /**
     * Formats a byte count the way the language writes it — `"0,9 MB"` in
     * Estonian, `"0,9 МБ"` in Russian, `"0.9 MB"` in English. Port of
     * angular/src/tedi/utils/file.util.ts `formatFileSize()` (Angular 11.0.0).
     *
     * Upstream calls `Intl.NumberFormat(lang, { style: 'unit', … })`. That is
     * restated here for the three languages TEDI ships, so the package does not
     * need ext-intl: the same unit labels, decimal separator, digit grouping
     * (Estonian groups from five digits) and at most one fraction digit, units
     * up to TB, with bytes in the narrow form. Angular 11 puts a no-break space
     * before every unit, so English bytes read `512 B` rather than Intl's
     * `512B`. Magnitudes stay binary, so a kilobyte is 1024 bytes while the
     * unit reads `kB`.
     *
     * `$locale` defaults to the app locale; anything other than en / et / ru
     * falls back to Estonian, as the translation service does upstream.
     */
    public static function formatFileSize(mixed $bytes, ?string $locale = null): string
    {
        if (! is_numeric($bytes) || ! is_finite((float) $bytes) || $bytes < 0) {
            return '';
        }

        $lang = strtolower(substr((string) ($locale ?? app()->getLocale()), 0, 2));
        $lang = in_array($lang, ['en', 'et', 'ru'], true) ? $lang : 'et';

        $bytes = (float) $bytes;
        [$value, $unit] = match (true) {
            $bytes < 1024 => [$bytes, 0],
            $bytes < 1024 ** 2 => [$bytes / 1024, 1],
            $bytes < 1024 ** 3 => [$bytes / 1024 ** 2, 2],
            $bytes < 1024 ** 4 => [$bytes / 1024 ** 3, 3],
            default => [$bytes / 1024 ** 4, 4],
        };

        $units = [
            'en' => ['B', 'kB', 'MB', 'GB', 'TB'],
            'et' => ['B', 'kB', 'MB', 'GB', 'TB'],
            'ru' => ['Б', 'кБ', 'МБ', 'ГБ', 'ТБ'],
        ][$lang];
        [$decimal, $group, $minGrouping] = [
            'en' => ['.', ',', 4],
            'et' => [',', "\u{00A0}", 5],
            'ru' => [',', "\u{00A0}", 4],
        ][$lang];

        $rounded = round($value, 1);
        $whole = (int) floor($rounded);
        $fraction = (int) round(($rounded - $whole) * 10);
        $integer = strlen((string) $whole) >= $minGrouping ? number_format($whole, 0, '', $group) : (string) $whole;
        $number = $integer.($fraction ? $decimal.$fraction : '');

        // Intl's space everywhere, except narrow English bytes, which Intl
        // writes without one and upstream joins with a no-break space.
        $separator = $unit === 0 && $lang === 'en' ? "\u{00A0}" : ' ';

        return $number.$separator.$units[$unit];
    }

    /**
     * Build a deterministic-ish unique DOM id, mirroring Angular's _IdGenerator.
     */
    public static function id(string $prefix = 'tedi'): string
    {
        return $prefix.'-'.substr(md5(uniqid('', true)), 0, 8);
    }

    /**
     * The field context a form control sits in — the Blade stand-in for
     * Angular's `inject(TEDI_FIELD_CONTEXT, { optional: true })`
     * (angular/src/tedi/components/form/form-field/field-context.token.ts).
     *
     * The context is a View\FieldContext. The nearest one is found with
     * `$env->getConsumableComponentData('fieldContext')`, the public lookup
     * `@aware` makes: the calling control's own `fieldContext` prop first,
     * then the component frames on the stack, nearest first. The key is
     * unique to the providers, so the nearest hit is the nearest provider:
     *
     *   - `tedi:form-field` (View\Components\FormField) builds its context in
     *     its constructor, before its slot renders, from what the consumer
     *     wrote on it plus its defaults (`size` 'default', `clearable` true;
     *     `disabled` / `invalid` with `@aware` semantics), and carries it in
     *     its data frame. A control in its SLOT finds it there. Unlike
     *     `@aware`, the size comes from the nearest form-field only, never
     *     from an unrelated ancestor (a modal, a button group).
     *   - `tedi:date-field` / `tedi:date-time-field` build Angular's
     *     `childContext` (FieldContext::child(), `ownsSurface` always true) and
     *     pass it EXPLICITLY, as the `field-context` prop, through
     *     `tedi:date-input` to its text field: a control in a component's own
     *     template cannot find that component on the stack. A standalone
     *     date input passes on whatever context it sits in itself.
     *   - `tedi:inline-edit` (View\Components\InlineEdit) builds Angular's
     *     inline-edit `childContext` (FieldContext::inlineEdit(): small, the
     *     control paints its own surface, no clear button) in its constructor,
     *     as the form field does; a control in its `control` slot finds it.
     *
     * `$control` describes the calling control, for the half of the contract
     * Angular runs the other way (`contentChild(TEDI_FORM_FIELD_CONTROL)`):
     * whether it can be reset (`reset`, which is what earns it the field's
     * clear button), its `value`, `disabled`, `readOnly`, `invalid` and,
     * optionally, the `characterCount` the counter shows instead of the
     * value's length. The
     * first control to call registers itself on the context
     * (FieldContext::register()); the form-field's view renders after its
     * slot and reads it back. An empty `$control` registers nothing.
     *
     * Returns null outside any provider, otherwise FieldContext::toArray():
     * provider, size, ownsSurface, invalid, valid, disabled, clearable,
     * describedBy (the character counter's id, for aria-describedby).
     *
     * @param  array{reset?: bool, value?: mixed, disabled?: bool, readOnly?: bool, invalid?: bool, characterCount?: int}  $control
     * @return array<string, mixed>|null
     */
    public static function fieldContext(\Illuminate\View\Factory $env, array $control = []): ?array
    {
        $context = $env->getConsumableComponentData('fieldContext');

        if (! $context instanceof View\FieldContext) {
            return null;
        }

        $context->register($control);

        return $context->toArray();
    }

    /** Per-process random part of the table-of-contents numbering markers. */
    private static ?string $tocToken = null;

    /**
     * A placeholder table-of-contents items emit for their number, rewritten
     * by the enclosing item or root once the order is known. The random part
     * keeps consumer text that happens to contain the marker's fixed prefix
     * from being rewritten.
     */
    public static function tocMarker(string $kind): string
    {
        self::$tocToken ??= bin2hex(random_bytes(6));

        return '__TEDI_TOC_'.$kind.'_'.self::$tocToken.'__';
    }

    /** Matches both markers; group 1 is NUMBER or PREFIX. */
    public static function tocMarkerPattern(): string
    {
        self::$tocToken ??= bin2hex(random_bytes(6));

        return '/__TEDI_TOC_(NUMBER|PREFIX)_'.self::$tocToken.'__/';
    }

    /** A context size: anything but small/large (null included) is 'default'. */
    public static function fieldSize(mixed $size): string
    {
        return in_array($size, ['small', 'large'], true) ? $size : 'default';
    }

    /**
     * Resolve a TEDI max-width value to a CSS length.
     *
     * Port of `resolvedMaxWidth()` in
     * angular/src/tedi/components/layout/top-nav/top-nav.component.ts, against
     * BREAKPOINTS (Angular 11.0.0). A breakpoint name becomes that breakpoint's
     * min-width, a bare number becomes px, anything else passes through, and
     * 'none' / 0 / 'xs' / null mean "no constraint" and return null.
     *
     * It lives here rather than in a template because <tedi:top-nav> and
     * <tedi:top-nav-submenu> both need the same answer for the same input.
     */
    public static function maxWidth(mixed $value): ?string
    {
        // BREAKPOINTS, angular/src/tedi/services/breakpoint/breakpoint.service.ts.
        $breakpoints = [
            'sm' => '36rem',
            'md' => '48rem',
            'lg' => '62rem',
            'xl' => '75rem',
            'xxl' => '87.5rem',
        ];

        if ($value === null || $value === 'none' || $value === 'xs' || (is_numeric($value) && (float) $value === 0.0)) {
            return null;
        }

        if (is_string($value) && isset($breakpoints[$value])) {
            return $breakpoints[$value];
        }

        if (is_numeric($value)) {
            return $value.'px';
        }

        return (string) $value;
    }

    /**
     * Resolve tedi:footer's `maxWidth` to a CSS length.
     *
     * Port of `maxWidthValue` in angular/src/tedi/components/layout/footer/footer.component.ts:
     * null and '' mean no cap, numbers and number-only strings are pixels, any
     * other string is used as a CSS length. Unlike maxWidth() above there are
     * no breakpoint names. It lives here because tedi:footer and
     * tedi:footer.bottom both need the same answer for the same input.
     */
    public static function footerMaxWidth(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value) || preg_match('/^\d+(\.\d+)?$/', (string) $value)) {
            return $value.'px';
        }

        return (string) $value;
    }

    /**
     * tedi:category-search's labels: upstream's English defaults
     * (category-search.tsx `defaultLabels`) with the consumer's overrides.
     *
     * Upstream hardcodes these rather than reading its label map, so there is
     * no translation to port (CONVENTIONS.md §13.6); localise through the
     * `labels` prop. `resultCount` is a function upstream and a string with a
     * `:count` placeholder here. It lives here because the root and every
     * `tedi:category-search-category` need the same answer.
     *
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    public static function categorySearchLabels(array $overrides = []): array
    {
        return array_merge([
            'category' => 'Search category',
            'searchInput' => 'Search',
            'search' => 'Search',
            'clear' => 'Clear',
            'close' => 'Close',
            'filter' => 'Filter',
            'cancelFilter' => 'Clear filter',
            'showFilters' => 'Show filters',
            'showResults' => 'Show results',
            'results' => 'Results',
            'loading' => 'Searching…',
            'noResults' => 'No results found.',
            'searchError' => 'The search failed. Please try again.',
            'filtersChanged' => 'Filters edited since searching.',
            'resultCount' => ':count results',
        ], array_filter($overrides, fn ($value) => is_string($value)));
    }

    /**
     * tedi:category-search's `maxPanelHeight` / width props as CSS: a number
     * is px. React 22 (#1237) narrowed `maxPanelHeight` to lengths,
     * percentages and math functions, because the value is combined with
     * `min()` / `max()` in the stylesheet and a keyword such as `none` there
     * invalidates the whole declaration. `$lengthOnly` enforces that.
     */
    public static function categorySearchLength(mixed $value, bool $lengthOnly = false): string
    {
        if (is_int($value) || is_float($value)) {
            return $value.'px';
        }

        $value = trim((string) $value);

        if ($lengthOnly && ! preg_match('/^(-?(\d|\.\d)|(calc|min|max|clamp|var)\()/i', $value)) {
            throw new \InvalidArgumentException(
                'tedi:category-search max-panel-height takes a length, a percentage or a math function, not "'.$value.'".'
            );
        }

        return $value;
    }
}
