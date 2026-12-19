{{-- Upstream's `tableStyles` (and `statesStyles`), story-only. --}}
<style>
    .story-top-nav-bar { display: inline-flex; }
    .story-top-nav-items { display: flex; gap: var(--layout-grid-gutters-16); align-items: flex-start; }
    .story-top-nav-table {
        display: grid;
        grid-template-columns: minmax(8rem, 200px) minmax(max-content, 1fr);
        overflow-x: auto;
        background: var(--general-surface-primary);
        border: var(--tedi-borders-01) solid var(--general-border-primary);
        border-radius: var(--card-radius-rounded);
    }
    .story-top-nav-table__head,
    .story-top-nav-table__cell {
        display: flex;
        align-items: center;
        padding: var(--layout-grid-gutters-08) var(--layout-grid-gutters-16);
        border-bottom: var(--tedi-borders-01) solid var(--general-border-primary);
    }
    .story-top-nav-table__head {
        font-size: var(--body-regular-size);
        color: var(--general-text-secondary);
        border-bottom-width: var(--tedi-borders-02);
    }
    .story-top-nav-table__cell { padding-block: var(--layout-grid-gutters-16); }
    .story-top-nav-table__cell:nth-last-child(-n + 2) { border-bottom: 0; }
    .story-top-nav-table--fill { grid-template-columns: minmax(8rem, 200px) minmax(0, 1fr); }
    .story-top-nav-table--fill .story-top-nav-table__cell { align-items: flex-start; }
    .story-top-nav-fill { flex: 1; min-width: 0; }
    .story-top-nav-fill:has(.tedi-top-nav__submenu--inline:not([style*="display: none"])) { min-height: 15rem; }
    .story-top-nav-panel .tedi-top-nav__bar { display: none; }
    .story-top-nav-panel .tedi-top-nav__submenu { overflow: hidden; border-radius: var(--card-radius-rounded); }
    .story-top-nav-panel .tedi-top-nav__submenu-inner { padding: var(--layout-grid-gutters-16); }
    .story-top-nav-title { margin-bottom: var(--layout-grid-gutters-08); }
    .story-top-nav-table + .story-top-nav-title { margin-top: var(--layout-grid-gutters-24); }
    .story-top-nav-table--sizes { grid-template-columns: minmax(8rem, 200px) repeat(2, minmax(max-content, 1fr)); }
    .story-top-nav-table--sizes .story-top-nav-table__cell:nth-last-child(-n + 3) { border-bottom: 0; }
    .story-top-nav-desktop-note { display: none; }
    @media (width < 48rem) {
        .story-top-nav-desktop-note { display: block; }
        .story-top-nav-desktop-only { display: none; }
    }
    @media (width < 576px) {
        .story-top-nav-table,
        .story-top-nav-table--fill { grid-template-columns: minmax(0, 1fr); }
        .story-top-nav-table__head { display: none; }
        .story-top-nav-table__cell:nth-child(odd) { padding-bottom: 0; border-bottom: 0; }
        .story-top-nav-table__cell { padding-inline: var(--layout-grid-gutters-08); }
        .story-top-nav-table__cell:nth-child(even) { overflow-x: auto; }
        .story-top-nav-panel .tedi-top-nav__submenu-inner { padding: var(--layout-grid-gutters-08); }
        .story-top-nav-items { flex-wrap: wrap; }
        .story-top-nav-table--sizes { grid-template-columns: repeat(3, max-content); }
        .story-top-nav-table--sizes .story-top-nav-table__head { display: flex; }
    }
</style>
