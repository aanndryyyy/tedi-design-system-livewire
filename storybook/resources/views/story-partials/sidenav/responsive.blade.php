{{-- Both navs of a Responsive story: the desktop one from `lg`, the mobile one below it. --}}
@include('story-partials.sidenav.layout')
<tedi:show-at breakpoint="lg">
    @include('story-partials.sidenav.responsive-nav', ['mobile' => false])
</tedi:show-at>
<tedi:hide-at breakpoint="lg">
    @include('story-partials.sidenav.responsive-nav', ['mobile' => true])
</tedi:hide-at>
