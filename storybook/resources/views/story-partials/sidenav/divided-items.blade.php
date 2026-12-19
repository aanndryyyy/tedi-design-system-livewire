{{-- sidenav.stories.ts `leadingItems + healthHistory` (default-open) `+ trailingItems`, for the Divided story. --}}
@include('story-partials.sidenav.leading-items')
@include('story-partials.sidenav.health-history', ['defaultOpen' => true])
@include('story-partials.sidenav.trailing-items')
