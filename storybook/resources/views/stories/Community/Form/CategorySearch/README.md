> **In this port** the React API maps to Blade as follows. `categories` is a `:categories` array of the definitions' plain fields (`id`, `label`, `mode`, `placeholder`, `showSearchButton`, `minQueryLength`, `initialQuery`, `searchOnOpen`); each category's markup is a `tedi:category-search-category` with its `category` id. `renderFilters` / `validationMessage` / `renderResults` are its `filters` / `validation` / `results` slots (the results scope exposes `result`, `query` / `filters`, `validation` and `selectResult(text)`); `onSearch` and `validateFilters` are its bubbling `tedi:search` and `tedi:validate-filters` DOM events, whose `detail.respond(result, getResultCount?)` takes a value or a promise. `categoryId` / `open` become the root's `data-category-id` / `data-open` (set by the `category-id` / `open` props or an Alpine `x-bind`), `onCategoryChange` / `onOpenChange` the `tedi:category-change` / `tedi:open-change` events, `minimizeCounter` `data-minimize-counter`, `panelBoundary` a CSS selector, `labels.resultCount` a string with `:count`, `className` `class`, and the forwarded ref the root element. Switches inside upstream's examples that change props of a mounted component (size buttons, Show search button, Full-width, Hide search bar, Show messages after filters) are story controls here.

A search bar with live text search and category-specific filter forms. Desktop panels keep the page
interactive; mobile uses a full-screen TEDI Modal.

### Category definitions and callbacks

Provide at least one category with a stable, unique ID. Use `defineCategorySearchCategory` to keep
each category's filters and results typed, even when different types share one array.

| Mode | Application provides |
| --- | --- |
| `search` | `onSearch(query, context)`, `renderResults({ query, result, selectResult })`, and optional `initialQuery`, `placeholder`, `showSearchButton` and `minQueryLength`. |
| `category` | `initialFilters()`, `renderFilters({ values, onChange, disabled, size })`, `onSearch(filters, context)`, `renderResults({ filters, result })`, and optional `validateFilters` and `searchOnOpen`. |

Return fields only from `renderFilters`: CategorySearch supplies the form and action buttons.
Apply its `size` and `disabled` values to your TEDI fields. Call `onChange` with a fresh object,
including fresh nested objects when editing them; do not mutate the supplied values.

`onSearch` may return a result or a promise. A result returned synchronously, such as data the application
already holds, is shown at once without the spinner. Its second argument contains an `AbortSignal` for fetch.
A newer search, selecting a text result, Clear, deleting all text, validation or unmounting cancels that
category's pending request; outdated responses are ignored. Closing and minimizing leave requests running
without reopening the panel.

Arrays are counted automatically. Use `getResultCount(result)` for other result shapes.
Pending searches show TEDI Spinner; `labels.loading` supplies its screen-reader label.
A successful search with zero results shows TEDI EmptyState with `labels.noResults\
