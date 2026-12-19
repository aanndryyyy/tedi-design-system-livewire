{{--
    sidenav.stories.ts `storyLayout`'s page styles. The toggle and the overlay
    are written by each story, as they take that story's `mobile` arg.
--}}
<style>
    .tedi-sidenav-demo { {{ ($fullHeight ?? true) ? 'display: flex; min-height: 100dvh;' : '' }} }
    .tedi-sidenav-demo:has(.tedi-sidenav--mobile) { display: block; min-height: auto; }
</style>
