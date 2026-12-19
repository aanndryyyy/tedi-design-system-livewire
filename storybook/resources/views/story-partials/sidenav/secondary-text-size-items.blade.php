{{-- sidenav.stories.ts `secondaryTextSizeItems($textSize)`. --}}
@include('story-partials.sidenav.leading-items')
@include('story-partials.sidenav.health-history', ['groups' => true, 'textSize' => $textSize])
@include('story-partials.sidenav.trailing-items')
