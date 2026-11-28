<?php

namespace Tedi\Livewire\View;

/**
 * The row layout `tedi:table-card`, `tedi:table-card-group` and
 * `tedi:table-card-summary` share. A port of
 * angular/src/tedi/components/content/table-card/table-card.utils.ts:
 * `getTableCardRowsClasses()`, `getTableCardRowsStyles()` and
 * `getTableCardPaddingSides()`, with the same LAYOUT_DEFAULTS.
 *
 * DROPPED CLASS (CONVENTIONS.md §4): `tedi-table-card-rows--vertical`, which
 * upstream emits and its SCSS never styles.
 *
 * `$inputs` takes the TableCardRowsLayoutInputs keys (`layout`, `columns`,
 * `labelWidth`, `labelAlign`, `valueAlign`, `rowAlign`, `rowGap`). A missing or
 * null key means "not set", as `undefined` does upstream.
 */
final class TableCardRows
{
    /** The table card's `@props` defaults, which a group or summary falls back to. */
    public const CARD_DEFAULTS = [
        'layout' => 'horizontal',
        'columns' => 1,
        'labelWidth' => null,
        'labelAlign' => null,
        'valueAlign' => null,
        'rowAlign' => 'start',
        'labelSize' => 'default',
        'padding' => 1,
        'rowGap' => null,
    ];

    private const LAYOUT_DEFAULTS = [
        'horizontal' => [
            'labelAlign' => 'right',
            'valueAlign' => 'right',
            'labelWidth' => 'var(--text-group-label-width-sm)',
            'rowGap' => '0',
        ],
        'vertical' => [
            'labelAlign' => 'left',
            'valueAlign' => 'left',
            'labelWidth' => 'auto',
            'rowGap' => 'var(--layout-grid-gutters-16)',
        ],
    ];

    /** getTableCardRowsClasses() */
    public static function classes(array $inputs): string
    {
        $layout = self::layout($inputs);
        $defaults = self::LAYOUT_DEFAULTS[$layout];
        $columns = (int) ($inputs['columns'] ?? 1);
        $labelAlign = $inputs['labelAlign'] ?? $defaults['labelAlign'];
        $valueAlign = $inputs['valueAlign'] ?? $defaults['valueAlign'];

        // Upstream emits `tedi-table-card-rows--{layout}` for both layouts. The
        // SCSS styles only `--horizontal`, so `--vertical` is dropped
        // (CONVENTIONS.md §4); restore it if TEDI writes a rule for it.
        $classes = ['tedi-table-card-rows'];

        if ($layout === 'horizontal') {
            $classes[] = 'tedi-table-card-rows--horizontal';
        }

        if ($columns > 1) {
            $classes[] = 'tedi-table-card-rows--columns';
        }

        if ($layout === 'horizontal') {
            if ($labelAlign === 'right') {
                $classes[] = 'tedi-table-card-rows--label-align-right';
            }

            if ($valueAlign === 'right') {
                $classes[] = 'tedi-table-card-rows--value-align-right';
            }

            if (($inputs['rowAlign'] ?? 'start') === 'center') {
                $classes[] = 'tedi-table-card-rows--row-align-center';
            }
        }

        return implode(' ', $classes);
    }

    /** getTableCardRowsStyles(), as a `style` attribute value. */
    public static function styles(array $inputs): string
    {
        $defaults = self::LAYOUT_DEFAULTS[self::layout($inputs)];
        $columns = (int) ($inputs['columns'] ?? 1);

        // A number is pixels (resolveLabelWidth); a string passes through.
        $labelWidth = $inputs['labelWidth'] ?? $defaults['labelWidth'];
        $labelWidth = is_int($labelWidth) || is_float($labelWidth) ? $labelWidth.'px' : (string) $labelWidth;

        // A number is rems (resolveRowGap); a string passes through.
        $rowGap = $inputs['rowGap'] ?? $defaults['rowGap'];
        $rowGap = is_int($rowGap) || is_float($rowGap) ? $rowGap.'rem' : (string) $rowGap;

        $styles = [
            '--_tedi-table-card-columns' => (string) $columns,
            '--_tedi-table-card-column-gap' => $columns >= 3 ? 'var(--layout-grid-gutters-08)' : 'var(--layout-grid-gutters-16)',
            '--_tedi-table-card-label-width' => $labelWidth,
            '--_tedi-table-card-label-gap' => $labelWidth === 'auto' ? 'var(--layout-grid-gutters-08)' : 'var(--layout-grid-gutters-16)',
            '--_tedi-table-card-row-gap' => $rowGap,
        ];

        return implode('; ', array_map(fn ($key, $value) => $key.': '.$value, array_keys($styles), $styles));
    }

    /**
     * A card-content padding, or the card's default when the value is not one.
     * A group or summary looks its padding up like `@aware`, so it can find an
     * unrelated outer component's `padding` (`tedi:sheet-body padding="none"`),
     * which card-content cannot take.
     */
    public static function padding(mixed $padding): int|float|string|array
    {
        return is_numeric($padding) || is_array($padding) ? $padding : self::CARD_DEFAULTS['padding'];
    }

    /**
     * getTableCardPaddingSides(): card-content padding as four sides, omitted
     * sides zero.
     *
     * @return array{top: int|float, right: int|float, bottom: int|float, left: int|float}
     */
    public static function paddingSides(mixed $padding): array
    {
        if (is_numeric($padding)) {
            $padding = $padding + 0;

            return ['top' => $padding, 'right' => $padding, 'bottom' => $padding, 'left' => $padding];
        }

        $padding = (array) $padding;

        if (array_key_exists('vertical', $padding) && array_key_exists('horizontal', $padding)) {
            return [
                'top' => $padding['vertical'],
                'right' => $padding['horizontal'],
                'bottom' => $padding['vertical'],
                'left' => $padding['horizontal'],
            ];
        }

        return [
            'top' => $padding['top'] ?? 0,
            'right' => $padding['right'] ?? 0,
            'bottom' => $padding['bottom'] ?? 0,
            'left' => $padding['left'] ?? 0,
        ];
    }

    private static function layout(array $inputs): string
    {
        return ($inputs['layout'] ?? 'horizontal') === 'vertical' ? 'vertical' : 'horizontal';
    }
}
