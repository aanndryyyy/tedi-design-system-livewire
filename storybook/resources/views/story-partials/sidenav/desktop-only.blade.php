{{-- sidenav.stories.ts `desktopOnly`'s note; follow it with a div.tedi-sidenav-desktop-only. --}}
@include('story-partials.sidenav.desktop-only-styles')
<tedi:text as="p" color="secondary" :class="'tedi-sidenav-desktop-only__note'.(($padded ?? false) ? ' tedi-sidenav-desktop-only__note--padded' : '')">{{ $note ?? 'This story shows the desktop side navigation. Open it on a screen at least 62rem wide (992px at a 16px base font size).' }}</tedi:text>
