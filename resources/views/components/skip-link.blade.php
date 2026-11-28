{{--
    TEDI Skip Link — one link inside `tedi:skip-links`.
    Port of angular/src/tedi/components/layout/skip-links/skip-link.directive.ts.

    Upstream's `*tediSkipLink` is a structural directive on the consumer's own
    `<a tedi-link>`; the parent renders it inside an `<li>`. Blade has no
    template outlet to hand the parent, so this component renders the `<li>`
    and the `tedi:link` together. Every attribute goes to the link, so `href`,
    `target` and `tedi:link`'s own props work as on a plain link.

    `href` should be `#` plus the `id` of an element on the page; it defaults
    to the `#main-content` the parent's own default link points at.
--}}
@props([
    /** `#` plus the id of the element to move focus to. */
    'href' => '#main-content',
])

<li>
    <tedi:link :href="$href" {{ $attributes }}>{{ $slot }}</tedi:link>
</li>
