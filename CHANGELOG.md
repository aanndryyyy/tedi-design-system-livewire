# Changelog

## Unreleased

### Dependency updates, 02.01.2027

Angular, React and core have not moved on `rc` since the last sync, so the
"Upstream baseline" in the README is unchanged, and so are the shipped `dist/`
files. No breaking changes.

- Storybook app: `livewire/livewire` 4.4.13 → 4.4.14, which fixes a critical
  remote code execution through paginated components (GHSA-cj62-77f8-5j8p).
  The package does not require Livewire itself, so **apps on 4.3.2–4.4.13
  should update their own copy**.
- Storybook app: `egulias/email-validator` 4.0.5 → 4.0.7, `league/commonmark`
  2.11.5 → 2.13.3, `nesbot/carbon` 3.16.1 → 3.17.0 and `nette/utils` 4.1.6 →
  4.1.7 (all transitive) fix their open advisories. `phpunit/phpunit` 13.5.6 →
  13.5.7, and transitive Guzzle, Symfony and other patch releases.
- Build: the npm override under `replace-in-file` moves `glob` 14.0.9 → 15.0.21,
  which fixes GHSA-ph72-6qx5-m2gq and GHSA-w4g8-mp59-hhc3.
- Still held back: Laravel 12 in the storybook app (Blast 1.11), and root
  `phpunit/phpunit` on 13.4 (`orchestra/testbench-core` 11.8.1 conflicts with
  13.5). `npm audit` still lists Quill 2.0.3, which has no patched release; the
  text editor escapes the affected values itself.

### Dependency updates, 26.12.2026

Angular, React and core have not moved on `rc` since the last sync, so the
"Upstream baseline" in the README is unchanged. The updates leave the shipped
`dist/` files as they were; only the fixes below change them.

- Storybook app: `league/commonmark` 2.10.15 → 2.11.5 (fixes
  GHSA-3jp3-hwvj-8g9p, a memory-exhaustion advisory), `laravel/framework`
  12.77.0 → 12.78.0, `phpunit/phpunit` 13.5.4 → 13.5.6, and transitive patch
  and minor releases. Laravel 12.78 escapes the values of `@class` and
  `@style`; every story that renders gives the same markup as on 12.77.
- Build: `sass` 1.109 → 2.3. The division that held it back left the vendored
  spinner SCSS with the Angular 11 sync, and the compiled CSS is identical.
- Root lock file: `lru-cache` 11.6.3 → 11.6.8 (transitive, build only), and an npm
  override moves `glob` to 14.0.9 and `minimatch` to 11.0.28 under
  `replace-in-file`, which fixes their advisories.
- Still held back: Laravel 12 in the storybook app (Blast 1.11), and root
  `phpunit/phpunit` on 13.4 (`orchestra/testbench-core` 11.8.1 conflicts with
  13.5).

Fixes

- `tedi:text-editor`: formula and video values and a code block's language are
  escaped in the exported HTML. Quill 2.0.3 writes them raw
  (GHSA-v3m3-f69x-jf25) and has no patched release, so `npm audit` still lists
  it. Keep sanitising the HTML on the server before rendering it.
- `tedi:base-map-selection`: starting it no longer throws
  `this.$effect is not a function`, so the transparency controls follow
  `wire:model` / `x-model` again.
- Storybook: the MapButton stories Disabled, Hide Label and With Dropdown no
  longer answer 500, and FileUpload and FileDropzone treat an unset `clearable`
  / `multiple` as unset. A test now renders every story with its default args.

### Angular 11.0.0 / React 22.0.0 sync

Syncs Angular 10.1.0-rc.4 → 11.0.0 and React 22.0.0-rc.1 → 22.0.0; core
stays on 6.14.0 (its two upstream commits are dev-dependency bumps). Angular
11 is a major release and **this sync has breaking changes**: the sidenav
API is restructured, the footer, top nav, date-time field, pagination
pickers and collapsible table of contents get new markup, and the number
field, spinner, tooltip and file upload change behaviour. README →
"Upgrading" → "Breaking changes in the Angular 11.0.0 / React 22.0.0 sync"
has the full list. `lang/*/tedi.php`'s Angular block is regenerated from
Angular 11's `translations.ts`.

Dependencies

- Storybook app: `livewire/livewire` 4.4.12 → 4.4.13 (security fixes),
  `phpunit/phpunit` 11.5.58 → 13.5.4 (no removed APIs in use; the lock
  already needed PHP 8.4), and transitive patch releases (Guzzle, PSR-7,
  CommonMark, Monolog, Carbon, Symfony). Laravel stays on 12.77: Blast 1.11
  caps it.
- Root lock file: transitive npm patch releases only.
- Held back: `sass` stays on 1.109 in this sync (upgraded in the 26.12.2026
  update above). Root `phpunit/phpunit` stays on 13.4: `orchestra/testbench-core`
  11.7.1 still conflicts with 13.5.

SideNav, restructured as Angular 11 (Angular #564, #1022) — **breaking**

- Items go in a new `tedi:sidenav.list`; items, dropdowns, dropdown items and
  group titles render Angular's `<li>` / `<ul>` attribute forms.
  `tedi:sidenav.dropdown-group` is removed: nest a `tedi:sidenav.dropdown-list`
  in a dropdown item's `children` slot. The 3rd level opens as a secondary
  sidenav.
- `size` → `density` (`large` → `default`, `small` → `compact`), `dividers` →
  `divided`, `collapsed` → `default-collapsed`; new `text-size`,
  `collapsed-icons-only`, `tooltip-delay`, `show-secondary-overlay` and more.
- New parts: `tedi:sidenav.header` (+ logo), `tedi:sidenav.footer`,
  `tedi:sidenav.footer-collapsed`, `tedi:sidenav.dropdown-list`.
- Behaviour moved into `tediSidenav`, `tediSidenavItem` and
  `tediSidenavDropdownItem`: collapse with focus handling, the collapsed rail
  with tooltips, the secondary sidenav, and the mobile drawer's two-level
  drill-down with back buttons, focus trap and inert page.
- The toggle is labelled "Menu" (`sidenav.toggle`); the collapse button uses
  `sidenav.collapse`.
- All 23 Angular 11 SideNav stories are ported.

Footer and Collapse (Angular #841, #959, #961)

- Responsive footer: `mobile-breakpoint`, `max-width`, body `columns`, bottom
  `separator`, collapsible sections (`collapsible`, `default-open`,
  `heading-level`, `icon-breakpoint`) that turn into accordions on mobile via
  the new `tediFooter` behaviour. New `tedi:footer.list` and
  `tedi:footer.list-item`.
- `tedi:collapse` gains `heading-level` and `underline`; the collapse-button
  icon is 18px.

Sheet and the mobile overlays (Angular #974, #977, #979; React #1057, #1233)

- New `tedi:sheet-group` for multi-sheet navigation (previous / next arrows,
  position indicator, docked layouts); `tedi:sheet-trigger` gains `toggle`;
  sheet headers gain `docked-close-button`.
- Fix: a sheet reopened by its external button while closing slides back
  instead of restarting.
- Pagination's mobile option pickers and the collapsible table of contents
  open in a `tedi:sheet`; the TOC bar has swipe-up-to-open.

Date-time field and table card (Angular #522, #980; React #1239)

- `tedi:date-time-field` is re-ported from Angular 11's new TEDI-Ready
  component (it was React's): every layout, the range switch
  (`tedi:date-time-field-range-switch`), multi-step and the modal. The
  Storybook state owner follows Angular's draft / pending handling.
- `tedi:time-picker` gains `min-time` / `max-time` and the empty state;
  `tedi:button-group` gains `behavior="tabs"` with per-item `controls`; the
  date-field panel's height is capped by the room around the field.
- New `tedi:table-card-stack` joins table cards into one block.

Top nav, file upload and community (Angular #970, #1022, #1033; React #1225, #1266, #1274, #1275)

- `tedi:top-nav` is now ported from Angular 11's TEDI-Ready top nav (it was
  React's), with `icon-left` / `icon-right`, 16px text by default and
  `text-size` / `submenu-text-size`. New `tediTopNav` behaviour. The mobile
  menu is not ported (see below).
- File upload and dropzone close Angular 11's parity gaps: upload results
  announced ("uploaded" / "failed"), polite announcements, sizes up to TB,
  retrying the same file, "Remove all files", dropzone `zone-class`.
- The `Community/Card` story is removed with React's December community
  stories. Angular's community Tag / StatusBadge / Accordion and React's
  community Dropdown removals do not apply: this package never shipped them.

Smaller changes

- `spinner`: all Figma sizes (8, 10, 12, 16, 18, 24, 36, 48; Angular #989);
  the tag's loading spinner is size 12.
- `accordion-item-header` / `-content`: `background-color` (Angular #952).
- `filter`: `max-height` (Angular #982).
- `number-field`: step buttons stay focusable (`aria-disabled`) at a bound,
  are described by the label, and announce through the field's own live
  region (Angular #1015).
- `number-field`, `slider`, `search`: a consumer `aria-describedby` is merged
  with the component's feedback id (Angular #984).
- `tooltip`: the trigger is described by the tooltip only while it is open.
- `feedback-text`: grayscale in print (Angular #983). `scroll-fade`: 1px
  edge tolerance (Angular #978).
- Overlays: a Safari tap that focuses an ancestor no longer closes the panel.
- `map-button`, `category-search`: loading buttons keep a stable name and
  drop `aria-busy` (React #1110).

Not ported

- The top nav's mobile menu (Angular builds it from the restructured
  sidenav): pair `tedi:top-nav` with a `tedi:sidenav` behind
  `tedi:hide-at` / `tedi:show-at`. The TopNav Responsiveness stories are
  skipped.
- Viewport-driven switching: the sidenav's `desktop-breakpoint`, the footer
  `xs`…`xxl` inputs and the date-time field's breakpoint `layout` /
  `numberOfMonths` and native pickers (CONVENTIONS §7).
- `scroll-fade`'s edge-only `scrolledToTop` / `scrolledToBottom` outputs
  (outputs are not re-emitted, CONVENTIONS §7).
- Tooltip #1008 (router links in the trigger): consumers write `role`
  themselves here, nothing is synthesized.
- React-only button / overlay / ellipsis / label changes (#1213, #1235,
  #1236, #1241): no ported component uses those React parts.

### Storybook: CategorySearch with live Estonian register data

- New story `Community/Form/CategorySearch` · Live Data (Estonian registers)
  (`community-form-categorysearch--live-data-estonian-registers`). It is a
  package-specific example, not a port: upstream has no such story. Its Address
  category searches Maa- ja Ruumiamet's In-ADS gazetteer and its Company
  category Äriregister's autocomplete. Both are public, need no key and are
  called live, including from the deployed Storybook.
- The searches run server-side in a Livewire component
  (`storybook/resources/views/livewire/category-search-live-data.blade.php`
  with `App\LiveData\RegisterSearch`), answered through the unchanged
  `tedi:search` / `respond()` contract with `$wire.search(...)`. Laravel's HTTP
  client uses a 3-second timeout and sends a generic demo User-Agent and nothing
  else from the visitor. Queries must be 3 to 100 characters. Identical queries
  are cached for 5 minutes, and searches are rate-limited per session, per IP
  and app-wide so the deployment is not an open proxy. If a register fails or
  times out, or a limit is reached, the panel says so and shows committed
  sample results marked Sample, so the story works without network access.
  `config/live-data.php` holds the URLs, timeouts and limits, each overridable
  from the environment.
- The Storybook app now has its own PHPUnit suite (`cd storybook && composer
  test`; `phpunit/phpunit` is a dev dependency there). It covers the result
  mapping, caching, rate limits and fallback with `Http::fake()` and blocks
  stray requests.
- Blast gains an `example` status for stories that do not come from upstream.

### Date and time pickers: working Storybook stories and DOM events

- Fix: in Storybook, the DateField, TimeField, TimePicker and Calendar
  stories were static. These components are controlled (the server renders
  `open`, the value and the month), and a story had no owner to change them,
  so the calendar icon, the days, the chevrons and the time picker did
  nothing. Each story now mounts a small Livewire owner
  (`storybook/resources/views/livewire/{date-field,time-field,time-picker,calendar}-state.blade.php`)
  that holds that state, and the pickers open, pick, navigate and close as
  upstream's do.
- New: every picker control reports what upstream would do as a bubbling DOM
  event, so a Livewire or Alpine owner only stores it (bundled in
  `dist/tedi.js`, `resources/js/src/picker-events.js`; no Alpine scope
  needed):
  - `tedi:calendar`: `tedi-calendar-select` (`detail.date`: the next value for
    `mode` — upstream's `applyModeSelection()`; `detail.day`: the day picked),
    `tedi-calendar-prev` / `-next` and `tedi-calendar-view-change` (`detail`
    `currentMonth`, `view`, `yearPageStart`: the chevrons, the `grid` labels,
    and the month / year cells below `selection-level`).
  - `tedi:date-field`: `tedi-date-field-open` / `-close` (the icon, or the
    input with `calendar-trigger="input"`), `-clear`, `-tag-remove`
    (`detail.id`) and `-input` (`detail.value`, the typed text on `change`).
  - `tedi:time-picker`: `tedi-time-picker-select` (`detail.value`,
    `detail.committed`). `tedi:time-field`: `tedi-time-field-open` /
    `-close` / `-clear`.
- New: `tedi:date-field` takes `view` and `year-page-start` and forwards them
  to its calendar, so an owner can follow the calendar's grid and year page.
- New: Escape and an outside press close the date-field and time-field
  popover, as upstream: the panel hides at once and dispatches
  `tedi-date-field-close` / `tedi-time-field-close` with `detail.reason`
  `escape` / `outside` (as `hideOnScroll` already did with `scroll`). Escape
  returns focus to the calendar icon (date) or the input (time); opening
  moves focus to the calendar's active day or the time picker; a pick that
  closes the panel returns focus to the icon; a header month / year pick
  returns it to its trigger after the re-render.
- Fix: a date or time field's input follows its `value` attribute after a
  re-render even once the user has typed into it (inputs bound with
  `wire:model` are left to Livewire).
- Fix: `tedi:time-field`'s popover id is derived from the input id instead of
  being random per render, so with an `input-id` a Livewire round trip no
  longer replaces the field (and drops the focus on its icon). Without one
  the input id itself is still generated per render.
- Markup: the calendar root carries `data-calendar` (its state as JSON), each
  day / month / year cell `data-date`, the chevrons `data-calendar-nav` and
  the grid labels `data-calendar-view`; date-input tag close buttons
  `data-tag-id`; the time picker `data-value` and its columns `data-unit`;
  `tedi:date-field` / `tedi:time-field` with an input trigger
  `data-calendar-trigger` / `data-picker-trigger="input"`. The popover panels
  always carry `x-show="! fieldOverlayHidden"`.
- Storybook: the DateField Default and TimeField Default stories' `clearable`
  control no longer forces the clear button off when left empty (Laravel turns
  the empty arg into `null`, which the stories cast to `false`). The Mobile
  Modal stories lose their `centeredOpen` / `fullscreenOpen` controls: the
  icon opens the modal now. The disabled-day lists of DateField Disabled
  Weekends / Available Days and Calendar Disabled Matchers cover a year
  either side of today, so the months the chevrons reach are disabled too.
- New: `tedi:date-time-field` and the deprecated `tedi:date-picker` work the
  same way, and their Storybook stories are backed by Livewire owners
  (`date-time-field-state`, `date-picker-state`):
  - `tedi:date-time-field`: `tedi-date-time-field-open` / `-close` (the
    calendar icon; Escape and an outside press through `tediFieldOverlay`,
    which now places the popup), `-clear`, `-step` (`detail.step`, the
    multi-step Select time / Back links) and `-input`. Its time pickers show
    the value's time (`00:00` without one; range pickers carry
    `data-time-kind="from|to"`), `available-times` renders the slot grid
    (radio cards in the multi-step layout) and an empty list the wheel, as
    upstream — before, `time-variant="grid"` rendered an empty picker. It
    takes `view` and `year-page-start` for its calendar.
  - `tedi:date-picker`: `tedi-date-picker-open` / `-close` (the toggle, and
    the input when typing is off), `-select` (`detail.date`), `-clear`,
    `-input` and `-navigate` (`detail` `month`, `view`, `yearPageIndex`)
    from the chevrons, grid labels, year pages and month / year cells, each
    carrying the server-computed state as `data-navigate`; the header
    dropdowns' events gain `detail.navigate`. Its calendar is placed by
    `tediFieldOverlay` against the toggle and closes on Escape or an outside
    press; Escape in the month / year grid goes back to the day grid. Its
    grid id follows the input id.
- Fix: a click on `tedi:date-time-field`'s icon or clear button no longer
  also dispatches `tedi-date-field-*` events.
- Storybook: the DateTimeField stories get the input ids upstream's have, and
  Multi Steps upstream's available times; the controls that only stood in
  for runtime state (Range and Multi Steps `display`) are gone.

### Community CardNotification

- New: `tedi:community-card-notification`, ported from React's `community/`
  CardNotification on request (deprecated upstream). An alert spanning the card
  edge to edge: the block has no padding, and the alert takes the card's
  padding (`padding`, falling back to the card's through `@aware`, then 1) and
  drops its side borders and radius. Every `tedi:alert` prop and the `action`
  slot pass through. The `community-` prefix keeps `card-notification` free
  for React's TEDI-Ready `Card.Notification`.
- Its stylesheet's `--card-content-padding-*` properties are not core tokens;
  the component writes them inline, as React's CardContent does.
- Storybook: `Community/Card` · With Notification. The other 15 Community/Card
  stories belong to the community card itself, which `tedi:card` (from
  Angular) covers.

### Community VerticalProgress

- New: `tedi:vertical-progress` and `tedi:vertical-progress-item`, ported from
  React's `community/` VerticalProgress on request. The steps of a multi-step
  form as stacked cards: a status circle per `state` (active, completed,
  error, disabled or none), the title as a string or slot, content in any
  state, and an edit button for a step that can be reopened (`isToggable`,
  never for an active or disabled step). No TEDI-Ready component shares the
  name, so it takes the plain tag.
- Upstream's `onItemOpen(index)` is a bubbling `tedi:item-open` DOM event
  with `{ index }` from the edit button; `edit-attributes` binds the button
  directly (`wire:click`). Which step is open stays application state.
- The status circle is React's community Tag. Its stylesheet is vendored
  verbatim and loaded only under the item's `data-tedi-vertical-progress-item`
  attribute (its `.tag*` class names are unprefixed). All its tokens are in
  core 6.14.
- Divergence: upstream's larger padding from the lg breakpoint is a
  breakpoint prop, so the base padding applies at every width.
- Storybook: `Community/VerticalProgress` (Default, First Completed Not
  Toggleable, backed by a Livewire component for the open and completed
  steps) and `Community/VerticalProgress/VerticalProgressItem` (all six).

### New: `<tedi:category-search>` (React community `form/category-search`)

- `<tedi:category-search>` and `<tedi:category-search-category>` port React
  22.0.0-rc.1's community CategorySearch: live text search and per-category
  filter forms in a non-modal desktop panel or a full-screen mobile modal,
  with saved drafts and results, `validateFilters`, `searchOnOpen`, controlled
  category / visibility and `minimizeCounter`. Behaviour is the new
  `tediCategorySearch` Alpine data. React's callbacks become slots and DOM
  events (`tedi:search`, `tedi:validate-filters`, `tedi:category-change`,
  `tedi:open-change`); see the README table for the subset.
- `max-panel-height` takes a length, percentage or math function and throws on
  a CSS keyword such as `none`, as React 22 (#1237) narrowed `maxPanelHeight`.
- Its stylesheet is vendored verbatim; its three `--category-search-*`
  properties are component-local, so no token is added.
- `<tedi:search>`'s `button` array takes an `iconSize` key (React's
  `button.icon.size`).
- `tediDropdown` opens on a `menuitemradio`'s `aria-checked="true"` item as it
  does on a listbox's `aria-selected` one.
- Storybook: `Community/Form/CategorySearch`, all nine React stories.

### Community text editor

- New `<tedi:text-editor>`, ported from Angular's community `text-editor`
  (`angular/src/community/text-editor`): a rich text editor on Quill 2, with
  upstream's default toolbar, translated toolbar labels, the Tab key left to
  the browser, `min-rows`, `placeholder`, `invalid` / `required` / `disabled`,
  `aria-labelledby` / `aria-label`, and a custom `modules` configuration. The
  value is Quill HTML; `wire:model` / `x-model` go on the component
  (`x-modelable`), and `name` adds a hidden input for plain form posts.
- Quill is **not** in `dist/tedi.js`. It ships as two new files,
  `dist/tedi-text-editor.js` (an ES module: Quill plus the editor) and
  `dist/tedi-text-editor.css` (Quill's Snow theme), which `tedi.js` loads the
  first time an editor initialises. Pages without an editor never request
  them. Both are published with the other assets by
  `php artisan vendor:publish --tag=tedi-assets` (re-publish to get them), and
  the editor needs `@tediScripts`.
- `quill` ^2.0.3 is a new build dependency (`package.json`), matching
  Angular's peer range.
- Inside `tedi:form-field` the editor reports its visible text length to the
  character counter and keeps the counter current as the user types. A
  control can now register a `characterCount` with the field context
  (Angular's `FormFieldControl.characterCount`); the form field and
  `FieldContext::characterLimitExceeded()` prefer it to the value's length.
- New `Tedi::asset($file)`: the URL of a published `dist/` file under
  `config('tedi.asset_path')`.
- Stories: `Community/Form/TextEditor` (all seven upstream stories).

### Calendar month/year pickers

`calendar-header`, `date-picker-header`

- The `dropdown` month and year pickers are now real `<tedi:dropdown>`
  listboxes, as upstream's are (README "Not ported" no longer lists them): the
  shown month/year is `aria-selected`, fully disabled ones are
  `aria-disabled`, and opening, Arrow/Home/End, Enter/Space, Escape, Tab and
  focus return are `tediDropdown`'s. Picking an option dispatches a bubbling
  `tedi-calendar-month-change` / `tedi-calendar-year-change` (detail `date`,
  `currentMonth`, `month` / `year`) or `tedi-date-picker-month-select` /
  `tedi-date-picker-year-select` (detail `value`); bind it with
  `wire:tedi-calendar-month-change` and re-render with the new month.
- New props: `calendar-header` `min-year`, `max-year`, `disabled-months`,
  `disabled-years`, `month-offset`; `date-picker-header` `years`,
  `disabled-months`, `disabled-years`.

`calendar`, `date-picker`, `date-field`, `date-time-field`

- `calendar` takes `min-year` / `max-year` (upstream's) and port-only
  `min-date` / `max-date` (upstream's `{ before }` / `{ after }` matchers),
  and works out which months and years have no selectable day left
  (`Tedi\Livewire\View\CalendarAvailability`, a port of
  `effectiveIsMonthDisabled()` / `effectiveIsYearDisabled()`). That drives the
  header options, the month/year grids and the prev/next chevrons.
- `date-field` gains `min-date`, `max-date`, `min-year`, `max-year`;
  `date-time-field` gains `min-year`, `max-year`.
- `date-picker` feeds its header the year range, the disabled months/years
  and `canGoPrev` / `canGoNext` from `disabled-days`.
- Stories: Calendar Disabled Matchers uses `min-date` for its `{ before }`
  matcher; DateField Range gains the "min/max limits" field and uses
  `min-date` for "past dates disabled"; DateField Default gains `minYear` /
  `maxYear` controls.

`modal`, overlay engine

- `tedi:modal` ignores an Escape an overlay inside it already handled, so
  Escape in a date-field modal's month dropdown closes only the dropdown, as
  CDK does.
- `tediOverlay` compensates for a `transform`ed ancestor, so a dropdown inside
  the centred modal opens under its trigger.

See README "Breaking changes in the calendar month/year pickers".

### Tabs: the overflow "More" dropdown

- `tabs.list` now collapses overflowing tabs into upstream's "More" dropdown
  (`overflow-mode="dropdown"`, the default): while the triggers do not fit,
  only the selected tab stays in the row and a `<tedi:dropdown>` menu lists
  the others, disabled ones included. `dropdown-label` labels its trigger
  (default: the `more` translation); it was inert before. Measurement, the
  menu and selection are the new bundled `tediTabsList` behaviour.
- `overflow-mode="scroll"` gains its `--fade-start` / `--fade-end` indicators
  and scrolls the active tab into view.
- New stories: Tabs › Overflow Behavior and With Sub Tabs.

### Slider thumb tooltip and tooltip `trackPosition`

`tooltip`

- New `track-position` prop (upstream `trackPosition`): while open, the
  tooltip re-measures every animation frame and follows a trigger that moves
  without a scroll or resize event. It is also a reactive property of the
  Alpine scope, so it can be switched while open (`x-effect`). The rAF loop is
  part of the shared `tediOverlay` engine (`trackPosition` config key).
- `open-with="none"` now behaves as upstream's controlled mode: a press
  outside or focus moving elsewhere no longer closes the tooltip. Escape still
  does, as upstream's CDK overlay does.

`slider`

- The thumb tooltip is ported: the formatted value above the thumb while the
  slider is hovered, focused or dragged, following the thumb with
  `trackPosition`. New `tooltip` prop (default `true`, as upstream); no
  tooltip while disabled.
- New `tediSlider` behaviour: the progress fill, the `show-current-value`
  label and the tooltip now follow dragging and the keyboard in the browser
  (they were static before), and `tedi-slider--dragging` is bound while a drag
  is in progress. A value written by `x-model` / `wire:model` is followed too.
- `value-formatter` (a PHP callable) is applied in the browser through a list
  the server formats, one entry per step, for ranges of up to 1001 steps.
- New story: Without Tooltip. With Input Group and Custom Value link the
  slider and its field with `x-model`, as upstream's two-way binding does.

### Field overlays and option-picker modals

`date-field`, `time-field`

- The open panel is placed by the new `tediFieldOverlay` with upstream's CDK
  position lists: `date-field` tries the opener's alignment below the date
  input, above it, then the other alignment below and above (4px);
  `time-field` the `<tedi-popover>` list (`bottom-end`/`-start`, then above,
  8px) plus its horizontal push. The first position that fits the viewport
  wins, else the one showing the most; it is re-chosen on scroll and resize,
  and re-applied after a Livewire morph. Without JS the panel keeps the
  `absolute` first-position fallback.
- `date-field` gains `hide-on-scroll`: a scroll outside the panel hides it and
  dispatches `tedi-date-field-close` (`detail.reason: 'scroll'`).
- `time-field` gains the modal branch (`time-picker-modal`): `modal`
  (`true`/`false`/`sm`–`xl`, default `md`, resolved by the new
  `tediTimeField`), `fullscreen` (declared, inert — upstream still styles it
  only on the `ModalService` pane), `draft`. Confirm dispatches
  `tedi-time-field-confirm` and focuses the input; Enter outside the picker
  confirms; other closes dispatch `tedi-modal-close`.
- The `time-field` popover panel now renders upstream's
  `.tedi-popover__container` (`role="dialog"`, labelled by the field,
  `data-placement`) around `<tedi:popover-content max-width="none">`, so it
  has the popover border, radius and shadow.

`pagination`

- Below `md` the compact `current / total` trigger and the page-size trigger
  replace the page list and `<select>` (`tediPagination`), each opening
  `pagination-option-picker-modal`: page rows are `<a href>`s from `page-url`,
  windowed like CDK virtual scroll (the 5000-page story renders ~30 rows),
  scrolled to the selected row; page-size rows write the page-size `<select>`
  and fire `input` / `change`. `show-modal-title` and the `pageTitle` /
  `pageSizeTitle` labels now take effect.
- Stories: Pagination Show All ported; Custom Labels sets `pageTitle` /
  `pageSizeTitle`. TimeField Mobile Modal ported; TimeField Default gains
  `modal` / `fullscreen`, DateField Default `hideOnScroll`.

`modal`

- `position="bottom"` places the dialog bottom-centre, `var(--modal-top-margin)`
  above the viewport edge, as `ModalService`'s position strategy does, and
  emits `tedi-modal--center` for the max-height.
- `tedi.css`: the time-picker and pagination option-picker modal styles load
  after the modal's, so their body-padding and content-overflow overrides win
  on the standalone host (as `date-field-modal`'s already did).

### React map components: the basic controls

Ports six of React's community map components (22.0.0-rc.1) and lays the
groundwork for the remaining fourteen. No breaking changes.

- New: `tedi:map-button` — both sizes, icon, `hide-label` with a right-hand
  tooltip, selected / active / hovered / underline / loading / disabled, the
  dropdown indicator, and `dropdown-items` (a map dropdown, selected while
  open).
- New: `tedi:map-button-group` (React's map `ButtonGroup`; `tedi:button-group`
  is the TEDI-Ready one) — horizontal / vertical, stretch, prefix / suffix,
  `aria-label`; `onSelectionChange` is the `tedi:selection-change` event. A
  class component, so the map buttons in its slot render as group items. React's
  button-group module loads scoped under `data-tedi-map-button-group`, so it
  never reaches the Angular button group.
- New: `tedi:map-dropdown` — a trigger and a floating `role="listbox"` of
  option buttons with floating-ui's list navigation (`tediMapDropdown`);
  `tedi:item-click` and `tedi:open-change` events. The panel is teleported to
  `<body>`, as upstream's portal.
- New: `tedi:map-select` (`tedi:select` with React's control override),
  `tedi:map-edit-actions` (React's `EditingActions`) and `tedi:map-info` (the
  map info box, optionally a popover toggle).
- `resources/scss/_map-component-tokens.scss` now defines every token any of
  React's twenty-two map components reads that core 6.14 lacks (React's values,
  light and dark, plus the two width media queries where a value changes), not
  only the resizer's three. None is a core token; a test guards that.
- The resizer and split-pane SCSS moved from `components/layout/` to
  `components/map-components/` with the rest of the family. The compiled CSS
  is unchanged apart from rule order.
- CONVENTIONS.md §13.8: the naming scheme for the map family (`map-` + the React
  directory name unless it contains `map`; scoped loading where classes
  collide).
- Storybook: `Community/Map components/MapButton` (13 stories, the button group
  ones included) and `…/MapInfo` (3). React ships no stories for the map
  dropdown, select and edit actions.

### React map components: panels, accordion, sheet, legend and layers

Ports six more of React's community map components (22.0.0-rc.1). No breaking
changes; no new tokens (`_map-component-tokens.scss` already covers them).

- New: `tedi:map-accordion` with `tedi:map-accordion-item`,
  `tedi:map-accordion-item-header` and `tedi:map-accordion-item-content` —
  primary / secondary headers, disabled items, the animated content, the
  "Show more" map dropdown, `actions` / `close` slots, expander mode, hash
  matching; `tedi:toggle-item` events; `x-model` binds the open list
  (`tediMapAccordion`, `tediMapAccordionContent`).
- New: `tedi:map-left-panel` — the full-height side panel with `icon`,
  `header`, default and `footer` slots, drag-resizable (`tedi:resizer`) or
  fixed width, and a reopen tab; `tedi:open-change`; `x-model` binds `open`.
  React's white `ClosingButton` rule is restated for it.
- New: `tedi:map-right-panel` — the closable, collapsible stack of tool
  windows built on the map accordion; `tedi:close-item`.
- New: `tedi:map-sheet` (deprecated upstream; use `tedi:sheet`) — the mobile
  bottom / top sheet with peek mode and drag-to-open (`tediMapSheet`). React's
  module loads scoped under `data-tedi-map-sheet`, so it never reaches the
  Angular sheet.
- New: `tedi:map-legend` and `tedi:map-layer` (the layer tree with "select all";
  `tedi:layers-change`, `tediMapLayer`).
- Labels: React's `leftPanel`, `leftPanelOpen` and `leftPanelClose` keys in all
  three languages.
- Storybook: `Community/Map components/MapAccordion` (3), `LeftPanel` (6),
  `RightPanel` (2), `Sheet` (4), `Legend` (3) and `MapLayer` (1) — every React
  story.

### React map components: base maps, previews, comparison, scale bar and timeline

Ports six more of React's community map components (22.0.0-rc.1). No breaking
changes; no new tokens (`_map-component-tokens.scss` already covers them).

- New: `tedi:base-map-selection` with `tedi:base-map-selection-option` — the
  base map picker: the thumbnail trigger (a map button below `md`), a
  `top-start` popover of options in the `selection`, `button` and
  `historical` looks with the info / error tooltip, and the transparency
  slider and number field; `tedi:transparency-change`, `x-model` binds the
  transparency (`tediBaseMapSelection`).
- New: `tedi:map-preview` — the collapsible mini-map card; `tedi:toggle`,
  `x-model` binds the open state; `closed` / `controls` slots for upstream's
  render props.
- New: `tedi:map-carousel` with `tedi:map-carousel-item` (deprecated
  upstream; use `tedi:carousel`) — the bounded arrow-scrolled row.
- New: `tedi:map-comparison` — two layers split by a draggable divider
  (horizontal below `md`); `closable` + `tedi:close` (`tediMapComparison`).
- New: `tedi:map-scale-bar` — the zoom-level scale line, computed server-side.
- New: `tedi:map-timeline` — the clock popover, weekly / daily / yearly ticks,
  horizontal or vertical, and the needle with click and drag
  (`tediMapTimeline`). React's module loads scoped under
  `data-tedi-map-timeline`, so it never reaches the Angular timeline.
- Fix: an overlay trigger that holds several buttons hands focus back to the
  one that is shown (`tediOverlay`), not the first in the markup.
- Labels: React's `baseMapSelection.transparency` in all three languages.
- Storybook: `Community/Map components/BaseMapSelection` (11), `Carousel` (1),
  `Comparison` (5), `MapPreview` (2), `ScaleBar` (1) and `Timeline` (2) —
  every React story.

### React map components: color and icon picker, directions

Ports the last two of React's community map components (22.0.0-rc.1): every
React community map component is now ported. No breaking changes; no new
tokens (`_map-component-tokens.scss` already covers them).

- New: `tedi:map-color-and-icon-picker` — colour swatches or icons in a
  `tedi:map-dropdown` (or inline), with labelled rows, the `none` swatch and a
  hidden input; `tedi:select`, `x-model` / `wire:model` bind the value. The
  trigger takes an `id` so the label names it, and `aria-expanded`,
  `aria-selected` and the swatches' names are set (upstream leaves them out
  or wrong).
- New: `tedi:map-directions` with `tedi:map-directions-item` — the route's
  stops with drag handles, remove buttons and the two-stop swap button;
  reordered by pointer drag and from the keyboard (Space, arrows, Space,
  Escape) without @dnd-kit, with dnd-kit's instructions and live-region
  announcements; `tedi:change` (`detail.ids`) after every reorder, removal
  and swap (`tediMapDirections`). Upstream's keyboard keys are described but
  do nothing; here they work. React's module loads scoped under
  `data-tedi-map-directions`, so its `:root` block never overrides core's
  `--stepper-*` tokens.
- Storybook: `Community/Map components/ColorAndIconPicker` (3) and
  `Directions` (3) — every React story. The Directions stories keep their
  stops in a Livewire component.

### Angular 10.1.0-rc.4 / React 22.0.0-rc.1 sync

Syncs Angular 10.1.0-rc.1 → 10.1.0-rc.4 and React 21.0.1-rc.1 → 22.0.0-rc.1;
core stays on 6.14.0. No breaking changes in the port. React 22's one breaking
change (`category-search`'s `maxPanelHeight`) is in a component this package
did not port at the time; it is ported below, with that change.

Dependencies

- `sass` 1.108.2 → 1.109.0 (new deprecations for `color.opacity()` /
  `color.alpha()` and non-identifier `sass:meta` strings; neither is used, and
  the compiled `dist/tedi.css` was byte-identical).
- Storybook app: `livewire/livewire` 4.4.11 → 4.4.12 (security fixes),
  `laravel/framework` 12.75.0 → 12.77.0 and transitive Symfony patch releases.
  Laravel stays on 12: Blast caps it.
- `phpunit/phpunit` stays on 13.4.x: `orchestra/testbench-core` 11.7.0 still
  conflicts with 13.5.0 and later.

`background` → `background-color` (Angular #950, React #1178)

- `card`, `card-content`, `card-header`, `card-icon`, `icon`, `pagination`,
  `horizontal-stepper` and `table-card-group` take a new `background-color`
  prop. `background` keeps working as a **deprecated** alias; when both are
  set, `background-color` wins. Defaults are unchanged.
- `card-content` resolves as Angular does: its own `background-color`, its own
  `background`, the card's `background-color`, the card's `background`, then
  `primary`.
- The internal `background` prop of `table-card-actions` (set by the group, not
  written by consumers) is renamed `background-color`.

`checkbox`

- The tick and dash are drawn with CSS masks instead of the Material Symbols
  font (Angular #992), so they show before the icon font loads and follow
  forced-colors mode. No markup change.

`table-of-contents`

- New `tediScrollSpy` Alpine behaviour (Angular #963, React #1220): an opt-in
  scope around a table of contents that tracks which section is being read
  and drives the TOC's `activeId`, with `scrollToSection(id)` for clicks. See
  `resources/js/src/scroll-spy.js` and the Sticky In Layout story, which now
  uses it in place of its hand-rolled spy.

Not ported

- Angular's radio-group fix (#985, a `[(value)]` binding of `null` enters
  managed mode): here `managed` is an explicit prop and `value` never switches
  it on, so there is nothing to change.
- React's `tag` fix (#1117, the spinner replaces the close button while
  loading): `tedi:tag` already does this (Angular's template).
- React's table-of-contents fix (#993, scroll to the top when the first item
  becomes active): `scroll-active-into-view` already does this (Angular
  10.0.0-rc.29).
- React's `category-search` filter validation and search-on-open (#1237): the
  component is React-only and not ported.

### Angular 10.1.0-rc.1 / React 21.0.1-rc.1 sync

Syncs Angular 10.0.0 → 10.1.0-rc.1 and React 21.0.0 → 21.0.1-rc.1; core stays
on 6.14.0. No breaking changes.

Dependencies

- Storybook app: `livewire/livewire` 4.4.10 → 4.4.11 (security fixes, Alpine
  3.17.6), `laravel/framework` 12.74.0 → 12.75.0 and transitive updates (Symfony
  8.1 → 8.2 components among them).
  Laravel stays on 12: Blast caps it.
- `phpunit/phpunit` stays on 13.4.x: `orchestra/testbench-core` conflicts with
  13.5.0 and later.

`collapse-button`

- New `expand-direction` prop (`down` | `up`, default `down`; Angular #932): the
  chevron points up when collapsed and flips when expanded, for content that
  opens upwards such as a bottom-aligned `tedi:sheet`. New story: Expand Up.

Not ported

- React's `ellipsis` fix (#1185, popover → dark tooltip): the Blade
  `tedi:ellipsis` renders static CSS clamping without a reveal overlay, so
  there is nothing to switch.

### Angular 10.0.0 / React 21.0.0 sync

Syncs Angular 10.0.0-rc.27 → 10.0.0, React 21.0.0-rc.24 → 21.0.0 and core
6.13.0 → 6.14.0. **Breaking:** `sheet-header`'s defaults, `file-upload`'s size
format, the community dropzone's label key, `<tedi:file-dropzone>` now
being the TEDI-Ready dropzone, and `sheet` / `table-card` now following
Angular's own components (class names, slots, behaviour); the README's
"Upgrading" section covers them all. New: `skip-links` and `inline-edit`.

Dependencies

- `@tedi-design-system/core` 6.13.0 → 6.14.0 (Figma variable refresh:
  `--layout-footer-bottom-padding-x` and `--table-striped` change value; no
  token is removed).
- Storybook app: `laravel/framework` 12.73.0 → 12.74.0, `livewire/livewire`
  4.4.9 → 4.4.10 and transitive patches. Laravel stays on 12: Blast caps it.

`inline-edit` (new)

- `tedi:inline-edit` (Angular 10.0.0, with React 21.0.0's draft revert): a
  value shown as text with an edit icon that opens its `control` slot in
  place. Enter or focus leaving commits, Escape cancels and restores the
  editor's values on entry (`revert-on-cancel`). With `wire:model.live.blur` on the
  control, commit syncs the value. `tedi-inline-edit:edit-start` /
  `:edit-commit` / `:edit-cancel` events, a `value` slot for a custom read
  view, `read-only`, `disabled`, `invalid`, `size`, `edit-icon-position`,
  `fit-content`, `sync-display`. The editor gets Angular's field context
  (small, own surface, no clear button), so `tedi:inline-edit` is the second
  class component. Bundled behaviour: `tediInlineEdit`. Stories: all 13
  upstream exports.

`skip-links` (new)

- `tedi:skip-links` and `tedi:skip-link` (Angular #806): a strip of links
  hidden until focused, or one default link to `#main-content`. The bundled
  `tediSkipLinks` handler focuses the target by id instead of following the
  fragment, and closes an open mobile sidenav. Stories: Default, Multiple
  Links, Usage Example.

`file-dropzone` (TEDI-Ready, new)

- **BREAKING** `tedi:file-dropzone` is now Angular 10's TEDI-Ready
  dropzone. The community dropzone, deprecated upstream, keeps its markup
  and props as `tedi:community-file-dropzone`: rename the tag to keep it. Its two stylesheets now load scoped under the new
  `data-tedi-community-file-dropzone` root attribute, because both dropzones
  style `.tedi-file-dropzone`.
- The new dropzone: a `role="button"` zone named by its label, instructions
  and `required` note; drag and drop; the client selection pipeline in the
  new bundled `tediFileDropzone` (`duplicates` skip / rename / replace,
  `accept` / `max-size` / `validator`, the single-file trim,
  `keep-rejected-files` rows or the rejection summary, announcements, focus
  after a removal); the server-rendered list from `:files` with rejected
  entries first, `show-file-size` and `file-template` rows. Sizes use
  `Tedi::formatFileSize()`; the pure selection helpers moved from
  `file-upload.js` into the shared `file-selection.js`.
- Stories: `TEDI-Ready/Components/Form/FileDropzone`, 11 (With Reactive Forms
  is a Livewire round trip, as FileUpload's).

`sheet`

- **BREAKING** The sheet is now a port of Angular 10.0.0's own
  `overlay/sheet` instead of React's (CONVENTIONS.md §13), with Angular's
  vendored `sheet.component.scss` in place of `sheet.module.scss`. The parts
  emit Angular's classes: `tedi-sheet-header*`, `tedi-sheet-body*` and
  `tedi-sheet-footer*` replace `tedi-sheet__header*`, `tedi-sheet__title`,
  `tedi-sheet__collapse-toggle`, `tedi-sheet__body*` and
  `tedi-sheet__footer*`; the radius is a `tedi-sheet__panel--radius-*`
  class, not an inline `--tedi-sheet-radius`; the closed overlay is `hidden`
  instead of `tedi-sheet__overlay--hidden`; the root carries `tedi-sheet`
  (`display: contents`). `data-status` reads `closed`, not `unmounted`.
- **BREAKING** Behaviour follows Angular: `collapsed` is kept across closing
  and reopening; a sheet open on page load does not take focus; on open
  `cdkFocusInitial` is honoured; on close focus returns only while it is
  still in the sheet (falling back to the trigger); outside dismissal runs
  on `click` rather than `pointerdown` and ignores clicks in a modal or
  another sheet; Escape with a modifier key no longer closes. The visually
  hidden dismiss buttons sit inside the panel (`tedi-sheet__dismiss`,
  labelled with `tedi.close`).
- **BREAKING** `tedi:sheet-header`'s brand close button is the
  `tedi:closing-button`, recoloured by the stylesheet, instead of a
  `neutral-inverted` `tedi:button`. It defaults to `variant="default"`
  without a close button (Angular, and React #1188).
- New: `tedi:sheet-close` (Angular's `tediSheetClose`), which marks its
  child instead of wrapping it, so the footer's direct-child rules reach it;
  the footer's `tedi-sheet-footer-end` attribute; the header's `content`
  slot; `panel-class` and `keep-mounted` (accepted; the content is always
  mounted) on `tedi:sheet-content`; a `tedi-sheet:snap-point-change` event
  (Angular's `snapPointChange`); `close()` in the Alpine scope.
- Deprecated: `tedi:sheet-closer` (now an alias of `tedi:sheet-close`), the
  footer's `end` slot (use `tedi-sheet-footer-end`) and the header's default
  slot as custom content (use the `content` slot).
- The backdrop is hidden while the sheet is collapsed; the docked stories drop
  `:show-overlay="false"`.
- `card-stepper` and `dock-panel` render the Angular sheet parts.
- Stories follow Angular's: the Default story's controls, Header type's new
  Custom header example, Content navigation's live selection count,
  `checkbox-group` lists, and footers with `tedi-sheet-footer-end`.

`file-upload`

- **BREAKING** sizes follow the app locale through the new
  `Tedi::formatFileSize()` (`1,5 MB`, `1,5 МБ`, `1.5 MB`; `kB`), and a
  `max-size` of 0 is a limit.
- An `accept` extension matches as a suffix (`.tar.gz`); the success text hides
  whenever the field is invalid.

`header`, `sidenav.toggle`, `header.toggle`

- Re-vendored header SCSS: the header stacks above the content after it and
  drops its shadow while the mobile menu is open. Both toggles now set
  `aria-expanded`.

`table-of-contents`

- Re-vendored SCSS (#758): the whole sticky card scrolls, heading included;
  row padding subtracts the active bar. `scroll-active-into-view` scrolls back
  to the top for the first item.

`table-card`

- **BREAKING** Ported from Angular's new `content/table-card` instead of
  React's (CONVENTIONS.md §13), with the parts `tedi:table-card-row`,
  `tedi:table-card-group`, `tedi:table-card-summary` and
  `tedi:table-card-actions`. The default slot now holds the rows; groups,
  the summary, the footer and the end slot are the `groups`, `summary`,
  `actions` and `end-slot` slots. The host is `<tedi-table-card>` around the
  card, the class names are Angular's (`tedi-table-card-rows`,
  `tedi-table-card-row`, `tedi-table-card-actions`, …), a numeric
  `label-width` is pixels, and the title labels the checkbox even with a
  subtitle. README → "Upgrading" lists every change.
- **BREAKING** `tedi:text-group-list` is removed, with React's
  `text-group.module.scss`, the scoped glue file and the restated card
  separator rule. Re-vendored Angular's table-card, -group, -summary and
  -actions SCSS.
- `rows`, an array `summary`, `default-open` and `default-selected` are kept
  as deprecated aliases. New: `label-for` / `label-id` on rows, groups with
  their own layout and actions, `padding` and `row-gap` on groups.
- A click on a `[role=button|combobox|link]` in the collapsible header no
  longer toggles it; the collapse arrow is small unless `arrow-type="secondary"`
  (React #1197; Angular has the same guard and sizes).
- Stories follow Angular's: Default, Simple Card, With Actions, Is Accordion,
  Has Children Rows. With Responsive Layout is skipped (breakpoint props).

`attachment`

- The error icon is named `file-attachment.invalid` only when there is no error
  text.

Translations

- The Angular block is regenerated: new keys for skip-links, file-dropzone,
  attachment, sheet, table-card and inline-edit. `file-dropzone.label` is
  renamed to `file-dropzone.instructions` (**BREAKING** for overrides).
  `sheet.collapse`, `sheet.expand` and `table-card.select-row` move out of
  the React block.

### Angular 10.0.0-rc.27 / React 21.0.0-rc.24 sync

Syncs Angular 10.0.0-rc.21 → 10.0.0-rc.27 and React 21.0.0-rc.17 →
21.0.0-rc.24; core stays at 6.13.0. **Breaking:** `sidenav` now needs the
bundle, and `feedback-text`'s live region changes. The README's "Upgrading"
section covers both.

`sidenav`

- **BREAKING** the state moves from inline Alpine into the bundled
  `tediSidenav` behaviour (same property names), so `@tediScripts` is required.
- The open mobile drawer traps focus (#916): focus moves in and Tab wraps
  inside it, the page behind it is `inert` except the toggle, the overlay, the
  toast container and the announcer regions, Escape closes it, and closing it
  by any path returns focus to the toggle.

`feedback-text`

- **BREAKING** `valid` / `error` are a polite live region without
  `role="alert"`; a hint is not a live region (#901).
- `attachment`'s error text now renders `tedi:feedback-text`, as upstream
  does, so it follows the same live region.

`popover`, `tooltip`

- New `delay` (0 | 100 | 200 | 300 ms) before a pointer hover opens them; focus
  and click open at once, and leaving cancels a pending open (#879).
- `popover`: new `open-with` (`click` | `hover`). In hover mode the trigger
  opens on hover and focus, a click no longer toggles it, the content keeps it
  open while hovered or focused, Escape closes it, and `timeout-delay` applies.
- `tediOverlay`: `showDelay` config, `focusOpen()`, `scheduleHide()`,
  `hoverFocusOut()`, `cancelHide()`; `hide(true)` no longer lets the
  trigger's focus reopen a hover popover.
- Storybook: the `delay` / `openWith` controls on both Default stories.

`button`

- New `size="extra-small"` for icon-only buttons (#785), with the vendored
  SCSS and the Extra Small Icon Only story.

`select`

- A consumer's `aria-describedby` is kept and the feedback id is appended,
  de-duplicated (#885).

`scroll-fade`

- The slot sits in a content wrapper that the ResizeObserver also watches, so
  content added or removed inside a `max-height` cap recomputes the fade
  (#924). Upstream's unstyled `tedi-scroll-fade__content` class is dropped.
  Storybook: Dynamic Content.

`status-badge`, `select`

- Re-vendored SCSS (`vertical-align: top` on the badge, #875; the option-group
  rules of Angular's combobox, which the native select does not use).

Not ported

- `select` option groups as `role="group"` (#854): `groupBy` is not part of the
  native-select subset.
- React-only: `meta.sortable` and the TanStack filter popover on the table, the
  file-dropzone state colours, removing the large button size, and the search
  and category-search button sizing. Angular is the source for all of these
  components (CONVENTIONS.md §13).

Dependencies

- Storybook app: `livewire/livewire` 4.4.8 → 4.4.9 (security fixes),
  `laravel/framework` 12.70.2 → 12.73.0 (Blast 1.11 caps it at Laravel 12).
  Root Composer and npm dependencies were already current.

### Previously unported upstream features

Ports what the Angular 10 sync below left out, plus React's community
dock panel, resizer and split pane. **Breaking:** `number-field`. `file-upload`'s selection behaviour
also changes; the README's "Upgrading" section covers both.

`number-field`

- **BREAKING** the step buttons work (`tediNumberField`): ±step, clamped to
  min/max, `input` + `change` fired so `wire:model` follows, live disabled /
  invalid state, the `numberField.quantityUpdated` announcement and wrapper
  click-to-focus. A `wire:click` that stepped the value through
  `increment-attributes` / `decrement-attributes` now double-steps: remove it.

`file-upload`

- The client-side selection pipeline: `accept` / `max-size` / `validator`
  checks, duplicate skipping, appending for `multiple`, `keep-rejected-files`
  and the rejection summary run in `tediFileUpload` before `wire:model`
  uploads. New `validator` (a JavaScript expression) and `keep-rejected-files`
  props.
- Storybook: the five previously skipped stories (Validation: Discarding /
  Keeping Rejected Files, With Validator, Controlled Clearing, With Reactive
  Forms). The last two mount Livewire components.

`toast`, `toast-container`

- New: `tedi:toast-container`, upstream's `tedi-toast-container` plus
  `ToastService`. Place it once in the layout, then show toasts with
  `TediToast.info|success|warning|danger(title, content, options)` /
  `TediToast.show(config)` / `TediToast.close(id)`, or from Livewire with
  `$this->dispatch('tedi-toast', title: …, type: …)`. It provides the four
  positions, the `duration` auto-close with progress bar, pause on hover and
  focus (`pauseOnHover`), the slide-in/out animations, the close button, and
  screen-reader announcements through the shared announcer regions
  (`role` status → polite, alert → assertive, none → silent). Server-rendered
  `tedi:toast`s in its slot are adopted on load. Runs in the new
  `tediToastContainer` behaviour.
- `tedi:toast`: `role`, `duration` and `pauseOnHover` are live inside a
  container. New `position` prop (Blade extension). The toast now emits
  `data-duration`, `data-role`, `data-pause-on-hover` and, when set,
  `data-position`.
- Storybook: Positions, HoverBehavior, CustomTimerForAutoclose,
  PersistentToast and WCAGCompliance are ported, and the Docs page's Usage
  section is restored. Default and WithIcon are upstream's button demos again.

`table`

- The column filter popover (Angular 10 `filterable` + `filterTemplate`). A
  column with `filterable` (`true`, or `['popoverWidth' => …, 'actions' => […]]`)
  and an Htmlable `filterTemplate` gets the `filter_alt` header button in a
  `tedi:popover` (`.tedi-table__filter-popover`). `filterActive` selects and
  fills the button. New table props `filter-popover-width` (default `small`)
  and `filter-actions` (default `['clear', 'apply']`, plus `cancel`). Each
  footer button runs the column's `filterActionAttributes[action]` (e.g.
  `wire:click`), dispatches a bubbling `tedi-table:filter-action` event with
  detail `{column, action}`, and closes the popover. `filterTriggerAttributes`
  reaches the trigger. A column with only `filterable` renders as before. The
  small-viewport filter modal is not ported.
- Storybook: Filters and FilterActions are ported, and SortableCustomHeader
  gains its upstream filter popover.

`date-field`

- The modal branch (Angular `date-field-modal`). New props: `modal`
  (`true` | `false` | `sm`/`md`/`lg`/`xl`, a breakpoint resolved client-side by
  the new `tediDateField` behaviour), `calendar-full-width`, `draft`, and an
  inert `fullscreen` (upstream styles it only on the service-mode modal
  dialog, which is not ported). Confirm dispatches `tedi-date-field-confirm`;
  Cancel, Escape, the backdrop and the close button dispatch
  `tedi-modal-close`. `modal` defaults to `false`, whose output is unchanged;
  `modal`, `fullscreen`, `draft` and `calendar-full-width` no longer leak onto
  the root as stray attributes.
- Storybook: new DateField · Mobile Modal; Default gains the `modal`,
  `fullscreen` and `calendarFullWidth` controls.

`dock-panel`

- New: `tedi:dock-panel` and `tedi:dock-panel-layout`, ported from React's
  `community/` DockPanel on request: docked panel,
  collapse/restore, close, short title, dimensions, `minimize-counter` and the
  mobile Sheet presentation; the callbacks are the DOM events
  `tedi:collapsed-change`, `tedi:close` and `tedi:presentation-change`. Runs in
  `tediDockPanel` / `tediDockPanelSheet`. `resizable`, `min-width` and
  `min-height`: drag the workspace-facing edge, 8–92% default limits, clamped
  on workspace resize.
- Storybook: `Community/Layout/DockPanel`, 15 stories.

`resizer`, `split-pane`

- New: `tedi:resizer` and `tedi:split-pane`, ported from React's community
  map components. Resizer: mouse-drag width/height between limits (`tediResizer`).
  SplitPane: draggable, touch and keyboard divider, with `tedi:ratio-change`
  and `tedi:close` events (`tediSplitPane`). New lang key `splitPaneResize`.
- `resources/scss/_map-component-tokens.scss`: a temporary definition of
  `--drag-indicator-accent`, `--drag-indicator-button-background` and
  `--drag-indicator-vertical-width` until core ships them.
- Storybook: `Community/Map components/Resizer` and `…/SplitPane`, five
  stories each.

Fixes

- Alpine behaviours declare their private fields. An undeclared property
  written from a method lands on whichever enclosing `x-data` already has that
  key: `tediFormField`'s `_root` overwrote the dock panel's root element.
  Fixed in `form-field`, `dropdown`, `overlay`, `process-timeline` and
  `sheet`.
- Storybook: the app adds the `web` middleware to Blast's
  `/storybook_preview` routes (`storybook/bootstrap/app.php`), so stories that
  mount Livewire components no longer answer 419 when the preview is served
  by the app itself (the deployed build). Under the local `:6006` dev server
  the Livewire request is cross-origin and still carries no session.

### Upstream sync (Angular 10.0.0-rc.21, React 21.0.0-rc.17, core 6.13.0)

Re-synced against Angular 10.0.0-rc.21 (`6ecb1ee5`), React 21.0.0-rc.17
(`917b2ce8`) and core 6.13.0 (`face373b`), recorded in the README baseline.
**Breaking changes**; the README's "Upgrading" section lists them per component.

- **BREAKING** `table-of-contents` / `-collapsible`: `bordered` → `divided`
  (class `tedi-table-of-contents--divided`), as upstream, with no alias.
- **BREAKING** the accessible-name series (upstream #888–#900): closing-button
  renders its label once; alert's live region moves to `__body` and the close
  button is described by the title; label drops the ", Required field" text;
  search's landmark is unnamed by default and gains `hide-label`; carousel,
  pagination, number-field, table, calendar day grid, progress-bar and sidenav
  shorten or stabilise their labels. Several translation keys are removed or
  reworded.
- **BREAKING** `file-upload` is re-ported from Angular 10's new TEDI-Ready
  file-upload (CONVENTIONS.md §13: Angular is the source wherever it has the
  component). New markup and props; `label`, `helper`, `has-clear-button`,
  `announcement` and `required` are gone. The add button, label naming and
  screen-reader announcements run in the new `tediFileUpload` behaviour. The
  client-side selection pipeline is listed under "Previously unported upstream
  features" above.
- New: `tedi:rating` (Angular TEDI-Ready Rating; native radios, so
  `wire:model` binds it, with the hover preview in `tediRating`) and the
  community `tedi:process-timeline` (`-item`, `-title`, `-description`; a
  horizontal timeline that overflows turns vertical in `tediProcessTimeline`).
- `table`: `rowHeader` columns (`<th scope="row">`), a column `label`, an
  icon-only sort button after a custom header, per-row `selectionLabel`, and
  the scoped stylesheet that keeps a nested table's look its own. New stories
  Sortable Custom Header and Nested Table.
- `calendar`: `full-width` and the Full Width Sizes story.
- `popover-content`: `padding` on the card scale.
- `time-field`: the input merges the form field's `aria-describedby` ids.
- `sheet`: grabbing cursor from the press, pointer capture on press, native
  drag blocked during a sheet drag, overlay inert while closing.
- Re-vendored stylesheets: closing-button, accordion, collapse, calendar,
  table, field-surface mixins, feedback-text, radio-card, timeline,
  horizontal-stepper, alert, dropdown-content, tag, and React's sheet.
- `scripts/generate-lang.cjs` handles optional interpolated parameters,
  Russian one/few/many plurals and counts compared as strings (which had
  lost their singular); `tests/LangTest.php` guards the lang files.

Not ported: React's mobile-nav changes (component not ported). Left out of this sync at first and since ported under "Previously
unported upstream features" above: the file upload's client-side selection
pipeline and its five skipped stories, the table's filter popover and its
footer (`filterActions`, `cancel`), the date field's `calendarFullWidth`
(modal branch), the `numberField.quantityUpdated` announcement, the toast
container, and React's dock-panel and split-pane.

Dependencies: `@tedi-design-system/core` 6.12.0 → 6.13.0 (additive tokens),
`sass` 1.107.1 → 1.108.2. Composer packages were current; the storybook app
stays on Laravel 12 (area17/blast 1.11 caps it).

### Upstream sync (Angular 9.0.1-rc.1, React 20.1.0-rc.1, core 6.12.0)

Supersedes the Angular 8 sync below. Every component is re-synced against
Angular 9.0.1-rc.1 (`d86bf8c7`), React 20.1.0-rc.1 (`e2c22c3c`) and core
6.12.0 (`452b66a9`), the baseline recorded in the README. This release has
**breaking changes**; the README's "Upgrading" section lists them per component.
**Upgrade note:** run `php artisan view:clear` after upgrading, and re-publish
any overridden form-field, text-field or date-* views (`$__tediFieldControl` and
`$__tediFieldId` are gone).

The most visible:

- `form-field` / `select` / `textarea` are `clearable` by default (Angular 9).
  The clear button is live through the bundled `tediFormField` behaviour.
- `dropdown-item-value{,-label,-meta}` is renamed `option-content{,-label,-meta}`
  (classes too), with no alias.
- floating-button, table-of-contents, skeleton, heading-with-icon, truncate
  and print now port from Angular `tedi/`. table-of-contents has a new
  controlled API, and truncate (`content` → `text`) and heading-with-icon
  (`name` → `icon`) rename props.
- New: search autocomplete; React `sheet`, `card-stepper` and `table-card`
  (with `text-group-list`, React's stylesheet loaded scoped under
  `.tedi-table-card` so it cannot restyle the Angular text-group).
- `resources/scss/_core-compat.scss` is removed. Core 6.12 defines
  `--layout-header-height` itself (responsive), and the Angular 9 stylesheets
  no longer use the other aliased names.
- `tedi:form-field` is a class component (`Tedi\Livewire\View\Components\FormField`;
  `<tedi:form-field>` and `<x-tedi::form-field>` are unchanged). The field
  context is a `Tedi\Livewire\View\FieldContext`, found through Blade's
  public `getConsumableComponentData()`. Nothing reads the view factory's
  protected state any more, and the app-wide `View::composer('*')` is gone.
  Removed: `Tedi::trackRender()`, `Tedi::dateInputContext()` and
  `Tedi::FIELD_DEFAULTS`; `Tedi::fieldContext()` replaces
  `Tedi::fieldOwnsSurface()`. date-field and date-time-field pass their child
  context down through a new `field-context` prop.
- `select`: the native `<select>` carries `tedi-select__trigger`, so it is a
  full-width field below its label, as upstream. `pagination`: the page-size
  `<select>` is dressed as upstream's small `tedi-select`.
- `number-field` renders one `<tedi-number-field>` root around label, field
  and feedback (Angular's host), so a grid parent lays it out as one item.
- `date-field` / `time-field`: an open panel is anchored below the field,
  start- or end-aligned by trigger as upstream, instead of sitting beside the
  input in the surface's flex row.
- Fixes found by a browser sweep of every story: button-group slot buttons
  rendered unselected despite `:selected`; file-dropzone's label threw an
  Alpine syntax error; the time-picker wheel now opens on the selected time;
  sheet focus returns after an outside press, and a fast handle drag is no
  longer lost.
- The Angular translation keys with arguments now take Laravel placeholders,
  generated by `scripts/generate-lang.cjs`.

Dependencies: the package now requires `laravel/framework` (`^11|^12|^13`)
instead of `illuminate/support` + `illuminate/view`. It calls Foundation helpers
(`config()`, `asset()`, `public_path()`, `resource_path()`), which ship only in
the framework (`illuminate/foundation` is abandoned). Every consumer is a
Laravel app that already has it. Tested on Laravel 13 with PHPUnit 13,
Testbench 11 and Livewire 4.4.

### Upstream sync (Angular 8.0.1-rc.7, React 19.0.0, core 6.9.0)

Re-vendored component SCSS from `@tedi-design-system/angular@8.0.1-rc.7` (latest
published tag, includes the 8.0.0 stable release plus token/card/sidenav
fixes) and `@tedi-design-system/react@19.0.0`. Bumped `@tedi-design-system/core`
from 6.5.0 to 6.9.0.

Token names that core renamed while Angular community/header sheets still use
the old identifiers are aliased in `resources/scss/_core-compat.scss`.

### Angular 8 form-field surface

The form-field wrapper is optional. A bordered `tedi-form-field__box` (and
`tedi-field-surface`) is rendered only when `icon` or `clearable` is set;
otherwise `text-field`, `textarea`, `date-field` and `time-field` paint
`tedi-field-surface` themselves. Nested controls detect that box from the
wrapper's `icon` / `clearable` attributes (`Tedi::fieldOwnsSurface`).

Host modifiers `tedi-form-field--valid` / `--invalid` / `--disabled` are gone
(Angular 8); those states live on `tedi-field-surface`. Slider `hideLabel="keep-space"`
now uses `tedi-label--reserve-space`.

### Other API ports

- Pagination `align` (`left` / `right`; `between` is the unclassed default)
- Table `stickyLastColumn` and `controlColumnOrder` `"content"` sentinel
- Label `visuallyHidden="reserve-space"`
- Search host class `tedi-search--has-button` (replaces `__input--has-button`)
- File-upload `showRestrictions` / `maxSize` hint, plus `__container--{size}`
- Date-field / time-field size modifiers now emit classes (field-surface)

React 19.1.0-rc (TEDI-Ready vertical stepper, card-stepper, Sheet) is **not**
ported yet — those are new components, not deltas on existing Blade tags.
