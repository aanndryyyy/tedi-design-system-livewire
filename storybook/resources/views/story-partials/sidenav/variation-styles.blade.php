{{-- sidenav.stories.ts `variationStyles`, verbatim. --}}
  <style>
    .tedi-sidenav-variations {
      --tedi-sidenav-variation-min: calc(var(--navigation-vertical-item-width-default) + 2 * var(--layout-grid-gutters-16));

      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(var(--tedi-sidenav-variation-min), 1fr));
      overflow: hidden;
      isolation: isolate;
      background: var(--general-surface-primary);
      border: var(--tedi-borders-01) solid var(--general-border-primary);
      border-bottom: 0;
      border-radius: var(--card-radius-rounded);
    }

    .tedi-sidenav-variations--next {
      margin-top: var(--layout-grid-gutters-16);
    }

    .tedi-sidenav-variations__cell {
      display: flex;
      flex-direction: column;
    }

    .tedi-sidenav-variations__label,
    .tedi-sidenav-variations__body {
      position: relative;
      padding: var(--layout-grid-gutters-08) var(--layout-grid-gutters-16);
    }

    .tedi-sidenav-variations__label {
      font-size: var(--body-regular-size);
      color: var(--general-text-secondary);
      white-space: nowrap;
    }

    .tedi-sidenav-variations__body {
      flex: 1;
      padding-bottom: var(--layout-grid-gutters-16);
    }

    .tedi-sidenav-variations__body > .tedi-sidenav {
      min-height: 100%;
    }

    .tedi-sidenav-variations__body > .tedi-sidenav-variation-nav--tall {
      height: 640px;
    }

    /* Row lines run the full width of the table, past the last example of a row. */
    .tedi-sidenav-variations__label::before,
    .tedi-sidenav-variations__body::before {
      position: absolute;
      inset: 0 -100vw;
      z-index: -1;
      content: "";
      border-bottom: var(--tedi-borders-01) solid var(--general-border-primary);
    }

    .tedi-sidenav-variations__label::before {
      border-bottom-width: var(--tedi-borders-02);
    }

    .tedi-sidenav-table {
      display: grid;
      grid-template-columns: minmax(8rem, 200px) repeat(2, minmax(max-content, 1fr));
      overflow-x: auto;
      background: var(--general-surface-primary);
      border: var(--tedi-borders-01) solid var(--general-border-primary);
      border-radius: var(--card-radius-rounded);
    }

    .tedi-sidenav-table__head,
    .tedi-sidenav-table__cell {
      display: flex;
      align-items: center;
      padding: var(--layout-grid-gutters-08) var(--layout-grid-gutters-16);
      border-bottom: var(--tedi-borders-01) solid var(--general-border-primary);
    }

    .tedi-sidenav-table__head {
      font-size: var(--body-regular-size);
      color: var(--general-text-secondary);
      border-bottom-width: var(--tedi-borders-02);
    }

    .tedi-sidenav-table__cell {
      align-items: flex-start;
      padding-block: var(--layout-grid-gutters-16);
    }

    .tedi-sidenav-table__cell--center {
      align-items: center;
    }

    .tedi-sidenav-table__cell:nth-last-child(-n + 3) {
      border-bottom: 0;
    }

    .tedi-sidenav-table .tedi-sidenav {
      min-height: 640px;
    }

    /* One column of examples: each row shows its navs side by side at their own height. */
    .tedi-sidenav-table--group-title {
      grid-template-columns: minmax(8rem, 200px) minmax(max-content, 1fr);
    }

    .tedi-sidenav-table--group-title .tedi-sidenav-table__cell {
      gap: var(--layout-grid-gutters-32);
    }

    .tedi-sidenav-table--group-title .tedi-sidenav-table__cell:nth-last-child(3) {
      border-bottom: var(--tedi-borders-01) solid var(--general-border-primary);
    }

    .tedi-sidenav-table--group-title .tedi-sidenav {
      min-height: auto;
    }

    .tedi-sidenav-table .tedi-sidenav.tedi-sidenav--mobile {
      position: static;
      display: flex;
      width: 320px;
      max-width: 100%;
      min-height: auto;
    }

    /* The example names are longer than the density ones. */
    .tedi-sidenav-table--footer {
      grid-template-columns: minmax(8rem, 280px) repeat(2, minmax(max-content, 1fr));
    }

    /* The desktop and the mobile nav of a row share its height. */
    .tedi-sidenav-table--footer .tedi-sidenav-table__cell:not(.tedi-sidenav-table__cell--center) {
      align-items: stretch;
    }

    .tedi-sidenav-table--footer .tedi-sidenav.tedi-sidenav--mobile {
      min-height: 640px;
    }

    .tedi-sidenav-variation-list {
      flex: 1;
      min-height: 0;
      overflow-y: auto;
      scrollbar-width: thin;
      scrollbar-color: transparent transparent;
    }

    .tedi-sidenav-variation-list:hover {
      scrollbar-color: var(--navigation-vertical-tree-brand-default) transparent;
    }
  </style>
