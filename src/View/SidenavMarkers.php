<?php

namespace Tedi\Livewire\View;

use Illuminate\Support\HtmlString;

/**
 * How the sidenav's parts tell the part around them what Angular reads with
 * `contentChild()` and the `SideNavService` item registry.
 *
 * Blade renders a component's slots before the component's own template, so
 * a parent can read what its children rendered, but a child cannot ask its
 * parent anything it has not been told through `@aware`. Angular's sidenav
 * leans on the first direction a lot (`dropdown.showTitle()`,
 * `dropdownItems().some(selected)`, the item registry for
 * `isMobileItemOpen()` and `openItemText()`). This class carries those facts
 * up as markers in the rendered slot, which the parent reads and strips,
 * the same technique as the table of contents' numbering markers
 * (Tedi::tocMarker()):
 *
 *   - report(): an HTML comment holding a JSON payload, e.g. the dropdown's
 *     resolved `open` / `showTitle` for its item. take() reads the FIRST
 *     marker of a kind and removes it. Markers of nested parts have already
 *     been taken by their own parent by then (a dropdown list's by its
 *     dropdown item), so the first one is the direct child's.
 *   - placeholder(): a bare token, replaced by the parent with
 *     fill() once it knows the value (the item's text in the collapsed
 *     dropdown's parent link; `tedi-sidenav-item--hidden` on items rendered
 *     before the open one).
 *
 * The random part keeps consumer text from ever matching a marker.
 */
final class SidenavMarkers
{
    private static ?string $token = null;

    private static function token(): string
    {
        return self::$token ??= bin2hex(random_bytes(6));
    }

    /** An HTML comment carrying `$data` for the enclosing part. */
    public static function report(string $kind, array $data): HtmlString
    {
        $json = base64_encode(json_encode($data, JSON_THROW_ON_ERROR));

        return new HtmlString('<!--tedi-sidenav-'.$kind.':'.self::token().':'.$json.'-->');
    }

    /**
     * Reads and removes the first `$kind` report in `$html`.
     *
     * @return array<string, mixed>|null
     */
    public static function take(string $kind, string &$html): ?array
    {
        $pattern = '/<!--tedi-sidenav-'.preg_quote($kind, '/').':'.self::token().':([A-Za-z0-9+\/=]*)-->/';

        if (! preg_match($pattern, $html, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $html = substr_replace($html, '', $match[0][1], strlen($match[0][0]));

        return json_decode(base64_decode($match[1][0]), true) ?: [];
    }

    /** A token the enclosing part replaces with fill(). */
    public static function placeholder(string $kind): string
    {
        return '__TEDI_SIDENAV_'.strtoupper($kind).'_'.self::token().'__';
    }

    /** Replaces every `$kind` placeholder in `$html` with `$value` (already escaped). */
    public static function fill(string $kind, string $html, string $value): string
    {
        $placeholder = self::placeholder($kind);

        if ($value === '') {
            // A class-list placeholder: drop it with the space before it.
            $html = str_replace(' '.$placeholder, '', $html);
        }

        return str_replace($placeholder, $value, $html);
    }

    /** Whether some element in `$html` carries the class token `$class`. */
    public static function hasClass(string $html, string $class): bool
    {
        $class = preg_quote($class, '/');

        return (bool) preg_match('/\sclass="(?:[^"]*\s)?'.$class.'(?:\s[^"]*)?"/', $html);
    }
}
