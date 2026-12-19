{{--
    Angular's story-only `story-property-table` (.storybook/story-property-table.ts,
    Angular 11.0.0): the variants of one property as a two-column table. Use it
    with @component and pass `property`; the slot is the cells, a value cell
    (`story-property-table__value`) then the component, per row.
--}}
<style>
    .story-property-table { display: block; container-type: inline-size; }
    .story-property-table__grid {
        display: grid;
        grid-template-columns: minmax(6rem, 12.5rem) 1fr;
        overflow: hidden;
        background: var(--general-surface-primary);
        border: var(--tedi-borders-01) solid var(--general-border-primary);
        border-bottom: 0;
        border-radius: var(--card-radius-rounded);
    }
    .story-property-table__grid > * {
        min-width: 0;
        padding: var(--layout-grid-gutters-12) var(--layout-grid-gutters-16);
        border-bottom: var(--tedi-borders-01) solid var(--general-border-primary);
    }
    .story-property-table__head {
        font-size: var(--body-regular-size);
        color: var(--general-text-secondary);
        border-bottom-width: var(--tedi-borders-02);
    }
    .story-property-table__value { display: flex; align-items: center; }
    @container (max-width: 36rem) {
        .story-property-table__grid { grid-template-columns: 1fr; }
        .story-property-table__head--component { display: none; }
        .story-property-table__value { padding-bottom: 0; border-bottom: 0; }
        .story-property-table__value + * { padding-top: var(--layout-grid-gutters-16); }
    }
    .story-property-table__phone { width: 360px; max-width: 100%; }
    .story-property-table__field { width: 400px; max-width: 100%; }
    .story-property-table__desktop-note { display: none; }
    @media (max-width: 767.98px) {
        .story-property-table__desktop-only { display: none; }
        .story-property-table__desktop-note { display: block; }
    }
</style>
<div class="story-property-table">
    <div class="story-property-table__grid">
        <div class="story-property-table__head">{{ $property }}</div>
        <div class="story-property-table__head story-property-table__head--component">Component</div>
        {{ $slot }}
    </div>
</div>
