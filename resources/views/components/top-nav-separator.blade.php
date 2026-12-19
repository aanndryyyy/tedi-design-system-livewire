{{--
    TEDI Top Nav Separator.
    Port of angular/src/tedi/components/layout/top-nav/top-nav-separator/top-nav-separator.component.ts
    and its row in top-nav.component.html (Angular 11.0.0).

    A vertical rule between items of the bar: an `<li>` hidden from screen
    readers, whose span draws the line. (Until Angular 11 the port followed
    React 20's `role="separator"` on the span; both upstreams now hide it.)
--}}
<li {{ $attributes->class(['tedi-top-nav__separator'])->merge(['aria-hidden' => 'true']) }}><span class="tedi-top-nav__separator-line"></span></li>
