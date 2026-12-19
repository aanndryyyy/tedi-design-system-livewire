{{-- sidenav.stories.ts States story styles, verbatim except: `::ng-deep` dropped and `:host-context(.tedi-theme--dark)` written as `.tedi-theme--dark` (no view encapsulation here). --}}
<style>
          .tedi-sidenav-states {
            display: grid;
            grid-template-columns: minmax(6rem, 12.5rem) 1fr;
            margin-bottom: var(--layout-grid-gutters-24);
            overflow: hidden;
            background: var(--general-surface-primary);
            border: var(--tedi-borders-01) solid var(--general-border-primary);
            border-bottom: 0;
            border-radius: var(--card-radius-rounded);
          }

          .tedi-sidenav-states--density {
            grid-template-columns: minmax(6rem, 9.5rem) repeat(3, minmax(max-content, 1fr));
            overflow-x: auto;
          }

          .tedi-sidenav-states--density .tedi-sidenav-states__examples {
            justify-content: center;
            gap: var(--layout-grid-gutters-08);
          }

          .tedi-sidenav-states--sizes,
          .tedi-sidenav-states--collapsed {
            grid-template-columns: minmax(6rem, 9.5rem) repeat(2, minmax(max-content, 1fr));
            overflow-x: auto;
          }

          /* A secondary item is as wide as an item of the nav. */
          .tedi-sidenav-states--sizes
            .tedi-sidenav.tedi-sidenav--collapsed.tedi-sidenav-states__secondary:not(.tedi-sidenav-states__arrow) {
            width: 15rem;
          }

          /* The arrow button alone, in a piece of the nav or of the secondary sidenav. */
          .tedi-sidenav.tedi-sidenav-states__arrow,
          .tedi-sidenav.tedi-sidenav--collapsed.tedi-sidenav-states__secondary.tedi-sidenav-states__arrow {
            width: fit-content;
            min-height: auto;
          }

          .tedi-sidenav-states__arrow .tedi-sidenav-item__trigger,
          .tedi-sidenav-states__arrow .tedi-sidenav-dropdown-wrapper--secondary {
            padding: var(--layout-grid-gutters-16);
          }

          .tedi-sidenav-states__arrow .tedi-sidenav-item__caret-button {
            width: 1.5rem;
            height: 1.5rem;
          }

          /* In a nav item the icon sits at the end of its row; here it is centred in the button. */
          .tedi-sidenav-states__arrow .tedi-sidenav-item__caret {
            margin-left: 0;
          }

          .tedi-sidenav-states__arrow .tedi-sidenav-dropdown-parent__toggle {
            width: 1.5rem;
            height: 1.5rem;
            margin: 0;
          }

          /* The button alone has no selected item around it, so it takes that item's colours here. */
          .tedi-sidenav-states__arrow [data-arrow-selected] > .tedi-sidenav-dropdown-parent__toggle {
            color: var(--dropdown-item-active-text);
            background: var(--_sidenav-secondary-background-selected-hover);
          }

          .tedi-sidenav-states > * {
            padding: var(--layout-grid-gutters-12) var(--layout-grid-gutters-16);
            border-bottom: var(--tedi-borders-01) solid var(--general-border-primary);
          }

          .tedi-sidenav-states > .tedi-sidenav-states__head {
            font-size: var(--body-regular-size);
            color: var(--general-text-secondary);
            border-bottom-width: var(--tedi-borders-02);
          }

          .tedi-sidenav-states__state {
            display: flex;
            align-items: center;
          }

          /* A combined state shows as one tag per part. */
          .tedi-sidenav-states__tags {
            display: flex;
            flex-direction: column;
            gap: var(--layout-grid-gutters-04);
            align-items: flex-start;
          }

          .tedi-sidenav-states__examples {
            display: flex;
            flex-direction: column;
            gap: var(--layout-grid-gutters-16);
          }

          /* The dark theme's nav has the page's own tones, so an outline keeps every state apart from it. */
          .tedi-theme--dark .tedi-sidenav-states__examples .tedi-sidenav {
            outline: var(--tedi-borders-01) solid var(--general-border-primary);
          }

          .tedi-sidenav-states__title {
            margin-bottom: var(--layout-grid-gutters-08);
          }

          .tedi-sidenav-states__nav {
            min-height: auto;
          }

          .tedi-sidenav-states__nav--expanded {
            width: 240px;
          }

          /* The rail's states only: its collapse button is not part of the table. */
          .tedi-sidenav-states__nav .tedi-sidenav__collapse {
            display: none;
          }

          /* The secondary sidenav's panel, laid out in place for its item's states. */
          .tedi-sidenav.tedi-sidenav--collapsed.tedi-sidenav-states__secondary {
            width: 240px;
            min-height: auto;
            background: transparent;
          }

          .tedi-sidenav-states__secondary .tedi-sidenav-dropdown-wrapper--secondary.tedi-sidenav-dropdown-wrapper--open {
            position: static;
            width: 100%;
            border-top: 0;
            box-shadow: none;
          }

          /* Narrow screens: the state above its examples. */
          @media (width < 576px) {
            .tedi-sidenav-states {
              grid-template-columns: minmax(0, 1fr);
            }

            .tedi-sidenav-states__head {
              display: none;
            }

            .tedi-sidenav-states > .tedi-sidenav-states__state {
              padding-bottom: 0;
              border-bottom: 0;
            }

            .tedi-sidenav-states__nav,
            .tedi-sidenav.tedi-sidenav--collapsed.tedi-sidenav-states__secondary {
              max-width: 100%;
            }
          }
</style>
