{{--
    TEDI Skip Links.
    Port of angular/src/tedi/components/layout/skip-links/skip-links.component.{ts,html}
    (Angular 10.0.0-rc.32, #806).

    Links that let keyboard users bypass repeated content such as the header
    and navigation (WCAG 2.4.1). The strip is hidden until a link inside it
    takes focus. Render it as the first element on the page, before the header,
    and point every `href` at an element `id` on the page.

    Angular's selector is the element `tedi-skip-links`, with the
    `tedi-skip-links` host class, so the root is that literal element carrying
    the class (CONVENTIONS.md §4).

    Upstream's `*tediSkipLink` directive marks a projected `<a tedi-link>`,
    which the component wraps in an `<li>`. Here that is the child component
    `tedi:skip-link`, which renders the `<li>` and the `tedi:link` itself.
    Without any children, the single default link to `#main-content` renders,
    labelled `skip-links.main-content`, as upstream's `@empty` branch does.

    The click handler (focus the target by id instead of following the
    fragment, close an open mobile sidenav) is `tediSkipLinks` in the bundle,
    so it needs `@tediScripts`. Without the bundle the links still work as
    plain fragment links.
--}}
<tedi-skip-links
    {{ $attributes->class(['tedi-skip-links']) }}
    x-data="tediSkipLinks"
    x-on:click="handleClick($event)"
>
    <ul class="tedi-skip-links__list">
        @if (trim((string) $slot) !== '')
            {{ $slot }}
        @else
            <li>
                <tedi:link href="#main-content">{{ __('tedi::tedi.skip-links.main-content') }}</tedi:link>
            </li>
        @endif
    </ul>
</tedi-skip-links>
