{{-- sidenav.stories.ts `desktopOnly`'s styles, verbatim. Wrap the content in .tedi-sidenav-desktop-only after a note paragraph. --}}
  <style>
    .tedi-sidenav-desktop-only__note {
      display: none;
      margin-bottom: var(--layout-grid-gutters-16);
    }

    .tedi-sidenav-desktop-only__note--padded {
      padding: var(--layout-grid-gutters-16);
    }

    @media (width < 62rem) {
      .tedi-sidenav-desktop-only__note {
        display: block;
      }

      .tedi-sidenav-desktop-only {
        display: none;
      }
    }
  </style>
