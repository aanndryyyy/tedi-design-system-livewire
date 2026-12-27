# TEDI Design System — Laravel Blade & Livewire

Blade components for the [TEDI Design System](https://github.com/TEDI-Design-System),
in the spirit of [Flux](https://github.com/livewire/flux).

```blade
<tedi:button variant="primary" icon-start="add">Lisa</tedi:button>
<tedi:tag type="danger" closable>Vigane</tedi:tag>
<tedi:alert type="warning">Tähelepanu</tedi:alert>
```

## What this is

TEDI publishes a React package and an Angular package. This one gives Laravel
the same components as **anonymous Blade components**, so they work in plain
Blade and in Livewire without a JS framework. Three exceptions are class
components (`Tedi\Livewire\View\Components\*`): `tedi:form-field` and
`tedi:inline-edit`, which must build a field context before their slot renders,
and `tedi:map-button-group`, which must tell the map buttons in its slot that
they are group items.

Styling is TEDI's own CSS — **not** a Tailwind reimplementation. You can use
Tailwind on top if you want; nothing here depends on it.

### Where the pieces come from

| Layer | Source | Why |
|---|---|---|
| Tokens, base, typography, fonts, icons, utilities | `@tedi-design-system/core` | The canonical style foundation |
| Per-component CSS | `@tedi-design-system/angular` | All its components use `ViewEncapsulation.None`, so the CSS is already global and BEM-classed |
| Markup & prop APIs | `@tedi-design-system/angular` | Templates + `classes()` map cleanly onto Blade |
| Both, for the components that exist only there | `@tedi-design-system/react` | Its CSS Modules hash class names in *React's* build, not in the source — the SCSS is plain BEM and vendors like Angular's |

> Angular remains the port source wherever a component exists in both, because
> that is what the rest of the library was ported from and re-syncing against
> two upstreams is how a port drifts. React is used **additively**, for
> components Angular does not have — see
> [From the React package](#from-the-react-package) below and CONVENTIONS.md §13.
> Note that `core` alone is not sufficient as a source — it contains no component
> styles, only the token/base layer.

## Installation

```bash
composer require aanndryyyy/tedi-design-system-livewire
php artisan vendor:publish --tag=tedi-assets
```

Then in your layout:

```blade
<!DOCTYPE html>
<html class="tedi-theme--default">
<head>
    @tediStyles
</head>
<body>
    ...
    @tediScripts
</body>
</html>
```

`@tediStyles` emits the stylesheet; `@tediScripts` emits the optional Alpine
behaviour bundle (harmless to include — it emits nothing if not published).

### The text editor's extra assets

`<tedi:text-editor>` runs on [Quill 2](https://quilljs.com), which is **not**
part of `tedi.js`. The same `vendor:publish` puts two more files next to it:
`tedi-text-editor.js` (an ES module: Quill plus the editor) and
`tedi-text-editor.css` (Quill's Snow theme). There is nothing to add to the
layout: the first time Alpine initialises an editor, `tedi.js` imports the
module and inserts the stylesheet ahead of the page's other stylesheets, from
the URLs the component renders under `config('tedi.asset_path')`. A page without
an editor never downloads either. The editor needs `@tediScripts`, and a
browser with ES module `import()` (every evergreen browser). If you load the
two files yourself (a bundler, a CDN), keep the stylesheet before `tedi.css`:
some TEDI rules win over Snow's only by coming later. The module is loaded with
`import()`, so when `ASSET_URL` points at another origin that origin must send
CORS headers.

### Themes

Set `tedi-theme--default` (light) or `tedi-theme--dark` on `<html>`.

## Syntax

Both forms work and are equivalent:

```blade
<tedi:button variant="primary">Salvesta</tedi:button>     {{-- short, Flux-style --}}
<x-tedi::button variant="primary">Salvesta</x-tedi::button> {{-- standard namespace --}}
```

The short form is enabled by a Blade string-preparation callback that rewrites
`<tedi:…>` to `<x-tedi::…>` before component tags are compiled. (It has to run
at that stage — a normal `Blade::precompiler()` runs *after* component
compilation and would be too late.)

## Livewire

Form components put `{{ $attributes }}` on the native control, so `wire:model`
binds directly:

```blade
<tedi:checkbox wire:model.live="accepted" name="accepted" label="Nõustun" />
<tedi:select wire:model="county" :options="$counties" placeholder="Vali maakond" />
<tedi:text-field wire:model="name" :value="$name" />
<tedi:textarea wire:model="bio" :value="$bio" />
<tedi:number-field wire:model="quantity" :value="$quantity" :min="0" />
<tedi:toggle wire:model.live="enabled" :checked="$enabled" />
<tedi:slider wire:model="volume" :value="$volume" :min="0" :max="100" />
<tedi:text-editor wire:model="body" :value="$body" input-id="body" aria-label="Sisu" />
```

`tedi:text-editor` has no native control: `wire:model` / `x-model` land on its
root, which hands the value (Quill HTML) to the editor through `x-modelable`.
Use plain `wire:model` or `wire:model.live.debounce.500ms`: the root fires no
`change` or `blur`, so `.blur` / `.change` never commit early.
The value comes from the browser, so sanitise it on the server before rendering
it unescaped (`{!! !!}`).

Pass `:value` alongside `wire:model` on the text-like controls. Blade renders
once on the server, so the control's initial paint comes from the `value` you
give it — Livewire takes over only from the first client update. For the same
reason the `value` attribute is omitted entirely when empty, rather than
rendered as `value=""`, which would blank a bound field on first paint.

`<tedi:inline-edit>` holds its editor in the `control` slot. Bind the control
with `wire:model.live.blur` and give `display-value` the same property: committing
(Enter, or focus leaving) blurs the control, which sends the changed value, and
the next render shows it. Escape restores the value the control had on entry
before that blur, so a cancelled edit sends nothing. (A bare `wire:model.blur`
only updates the client on Livewire 4.)

```blade
<tedi:inline-edit label="Nimi" :display-value="$name" placeholder="Sisesta nimi" :invalid="$errors->has('name')">
    <x-slot:control>
        <tedi:text-field wire:model.live.blur="name" :value="$name" aria-label="Nimi" />
    </x-slot:control>
    @error('name') <tedi:feedback-text :text="$message" type="error" /> @enderror
</tedi:inline-edit>
```

Livewire is **not** a required dependency — the package works in plain Blade.

## Known divergences from the Angular package

These are deliberate and documented in [CONVENTIONS.md](CONVENTIONS.md) §7:

1. **Breakpoint props are not ported.** Angular's `xs`/`sm`/`md`/`lg`/`xl`/`xxl`
   inputs are resolved at runtime in JS by `BreakpointService`, picking the value
   for the currently-matched breakpoint. Server-rendered Blade has no viewport,
   and TEDI ships no breakpoint-variant CSS classes to emit instead. Components
   accept the base props only.
2. **`output()` events are not re-emitted.** Bind `wire:click` / `x-on:click`
   directly to the rendered element instead.
3. **Overlay positioning is this package's own engine, not CDK Overlay.**
   `Alpine.data('tediOverlay')` in `resources/js/src/overlay.js` ports upstream's
   `overlay-position.util.ts`, so tooltip, popover and dropdown anchor the same
   way. The one structural divergence: CDK re-parents its pane into a
   `.cdk-overlay-container` on `<body>`, and Blade renders once on the server,
   so panels stay where they are written. Inside a `transform`ed ancestor
   (a centred modal, say) the engine subtracts that ancestor's origin, so the
   panel still lands on its trigger; it does not escape the ancestor's
   `overflow` clipping or stacking context, which CDK's container does
   (CONVENTIONS.md §11). `<tedi:search>` positions its own panel and still
   lands relative to such an ancestor. Toasts are placed by `<tedi:toast-container>` (see
   its row below).
   The dropdown takes `tediDropdown` instead — `tediOverlay` plus upstream's
   keyboard layer: a roving `tabindex` over the items, Arrow/Home/End, Enter and
   Space activation, ArrowDown/ArrowUp to open, and `tabOutOfDropdown`. Like
   upstream, it has no focus trap; Tab leaves the panel by design.
4. **Runtime DOM introspection becomes explicit props.** Angular's button
   inspects its projected children to decide `--icon-only` / padding modifiers;
   Blade uses `icon-start`, `icon-end` and `icon-only` instead.

### Where each divergence actually bites

Every affected component carries a header comment explaining its own case. The
summary:

| Component | Divergence |
|---|---|
| `card`, `accordion`, `row`/`col`, `link`, `progress-bar`, `text-group`, `header.*`, `footer.*` | Breakpoint props accepted in Angular are absent; base props only |
| `footer`, `footer.*` | The mobile layout below `mobile-breakpoint` (the `--mobile` classes, collapsible sections as accordions, `--compact`, the grid off) and a section's `icon-breakpoint` are resolved in the browser by `tediFooter`; without JS, and for parts outside a `tedi:footer`, the desktop layout renders. A collapsible section renders its slot once, inside wrappers that take the accordion's classes only on mobile. The `separator` dots of `footer.bottom` and `footer.list` need JS (`tediFooterBottom`, `tediFooterList`). The `xs`…`xxl` inputs of `footer.body` and `footer.side` are not ported |
| `header.profile` | Wired to `<tedi:popover>`, but the branch is chosen by `size` server-side, not by the viewport: `size="small"` renders the mobile button + modal, anything else the popover. `showPopover` stays inert |
| `header.role` | Wired to `<tedi:popover>`; the mobile (`*hideAt('lg')`) accordion branch is not ported, so the desktop branch renders at every width. Search filters client-side with `x-show`, so hidden entries keep their DOM position and the item separators follow the written order |
| `header.search` | Angular's breakpoint-driven mobile state becomes the explicit `mobile` prop |
| `pagination` | Below `md` the compact `current / total` pager and page-size trigger replace the list and `<select>` (a `matchMedia` query in `tediPagination`, both branches rendered; without JS the desktop branch shows). Each trigger opens a `<tedi:sheet>` holding `pagination-option-picker` (Angular 11); its page rows are `<a href>`s from `page-url`, windowed in Alpine instead of CDK virtual scroll, and its page-size rows write the page-size `<select>` and fire `input` / `change`. The sheet stays where it is written instead of CDK's overlay container. The `xs`–`xxl` layout overrides (`PaginationBreakpointInputs`) are not ported; `align="between"` emits no `--align-between` (unstyled) |
| `tabs.list` | The overflow "More" dropdown and the scroll fades are the bundled `tediTabsList` behaviour. The "More" container is always rendered and `x-show`n rather than created on overflow, and the dropdown is closed when the tabs fit again (upstream destroys it). A tab picked from the menu is activated by clicking its trigger, for buttons too (upstream selects a button tab directly), so a `wire:click` on `<tedi:tabs.trigger>` runs for it as well. Overflow is re-measured when the triggers change (a `MutationObserver`, which also sees Livewire morphs) and once the page's fonts have loaded (not upstream) |
| `alert` | `closeDelay` accepted for API parity but inert |
| `toast`, `toast-container` | `ToastService` is `window.TediToast` plus the `tedi-toast` window event (`$this->dispatch('tedi-toast', …)`), and the container is placed once in the layout instead of being created on demand in a CDK overlay. Toasts in the container's slot render in the bottom-right group and are moved to their `position` (a Blade extension on `<tedi:toast>`), timed and announced when the bundled `tediToastContainer` boots. The container is `wire:ignore`d, so its slot is read on the first render only. Only `TediToast.danger()` defaults `role` to `alert`, as upstream; the event calls `show()`, so pass `role: 'alert'` yourself. Every container on a page shares one service, and toasts go to the most recently initialised one. The vendored stylesheet's `--z-index-toast` is not defined by core 6.14, so the container's `z-index` is `auto` (upstream gets its stacking from CDK's overlay container); define the token to raise it. A `<tedi:toast>` outside a container is static markup |
| `progress-bar` | `announce` updates need the bundled `tediProgressBar` behaviour; without it the live region stays empty |
| `checkbox`, `radio`, `checkbox-group`, `radio-group` | Managed-group `ControlValueAccessor` not ported — `wire:model` on each child replaces it. The group's `managed` flag is an explicit prop (default `false`, matching Angular) gating `role` / `aria-labelledby` / `aria-label` / `aria-disabled` |
| `checkbox-group`, `radio-group` | `disabled` (and `name`, for radio) reach children via `@aware`. Angular's auto-generated group `name` cannot cross that boundary — pass `name` explicitly |
| `radio-card` | `grouped` and `bordered` inherit from `radio-card-group` via `@aware`, so the nearest explicit value wins; Angular ORs them, so an explicit `:grouped="false"` / `:bordered="false"` on a card overrides a grouped/bordered group |
| `text-field`, `textarea`, `number-field`, `search`, `date-input` | The `value` attribute is emitted only when non-empty; an unconditional `value=""` would blank a `wire:model`-bound field on the initial server render. `slider` is the deliberate exception — a `type="range"` input has no empty state |
| `number-field` | The step buttons, their live disabled / invalid state, the value announcement and wrapper click-to-focus need the bundled `tediNumberField` behaviour; without it the buttons keep their server-rendered state and do nothing. A step is clamped to `min` / `max` in the direction of travel and rounded to the step's decimals (upstream steps past a bound from an off-step value, and adds raw floats). The announcement goes through the component's own polite live region, as upstream's since Angular 11. An external `<label for>` describing the step buttons is found on the client, after every Livewire morph rather than every render. `decrement-attributes` / `increment-attributes` still merge onto the buttons; an `x-on:click` there runs after the step |
| `file-upload` | The list is server state (`:files`). The selection pipeline runs in the bundled `tediFileUpload` before Livewire sees the files: it rewrites `input.files` to the accepted files, appended for `multiple` (so Livewire re-uploads the earlier files with the new ones), and stops a selection that adds nothing. `validator` is a JavaScript expression evaluated by Alpine (not a PHP callable; not CSP-safe; never user input). `keep-rejected-files` works in multiple fields only, and kept files never reach the input; their tags follow the server's. A selection that is stopped never reaches a consumer's `x-on:change`. The client state clears when the server list goes from some files to none, not on a server reset of an already-empty list |
| `rating` | No `ControlValueAccessor`: `wire:model` / `x-model` written on the rating are copied onto every radio, and everything else lands on the `<tedi-rating>` root. Bind `:value` to the same property on every render so each server render matches. The hover preview and live re-colouring after a pick need the bundled `tediRating` behaviour. `orientation` takes `horizontal` / `vertical` only (no breakpoint object). The dev-mode warning for `type="icon"` without `icons` is not ported. The read-only summary formats numbers with intl's `NumberFormatter` for `app()->getLocale()` |
| `slider` | The live value, progress fill, `showCurrentValue` label, thumb tooltip and `tedi-slider--dragging` need the bundled `tediSlider` behaviour; without it the server render stays static. `valueFormatter` is a PHP callable, so the server formats every step (up to 1001) for the browser; a longer range shows the bare number while dragging. A value written from script (`x-model`, `wire:model`) is followed by wrapping the input's `value` setter. No `ControlValueAccessor` (`wire:model` on the input). `tedi-slider--invalid` dropped — no rule |
| `textarea` | Slot content is a Blade extension used when `value` is empty; Angular has no `ng-content` here |
| `form-field` | Both halves of Angular's DI — the field context the control injects and `contentChild(TEDI_FORM_FIELD_CONTROL)` — run through a `FieldContext` object the form-field (a class component) builds before its slot renders; controls find the nearest one through Blade's public `@aware` lookup (`Tedi::fieldContext()`). Only `tedi:text-field` / `tedi:textarea` register a control, so only they earn the clear button. Its state is server-rendered, then kept live by the bundled `tediFormField` behaviour: it follows typing, and `clear()` empties the control, fires `input` and `change` (so `wire:model` follows) and focuses it. Without the bundle the button keeps its render-time state and only `clear-attributes` (e.g. `wire:click`) act on a click; an `x-on:click` in `clear-attributes` runs after `clear()` rather than replacing it. The feedback text's id is not added to the control's `aria-describedby` (pass it yourself). `--tedi-form-field-control-scrollbar` is always `0px`. Click-to-focus on the box padding is not ported. `tedi-form-field--valid` / `--invalid` / `--disabled` dropped — no rule |
| `calendar-header`, `date-picker-header` | The `dropdown` month/year pickers are `<tedi:dropdown>` listboxes, as upstream's are, but picking an option does not move the calendar: it dispatches `tedi-calendar-month-change` / `tedi-calendar-year-change` (detail `date`, `currentMonth`, `month`/`year`) or `tedi-date-picker-month-select` / `tedi-date-picker-year-select` (detail `value`), and the owner re-renders with the new month. Focus goes back to the trigger once the owner has re-rendered. The option and chevron disabled states come from explicit props (`disabled-months`, `disabled-years`, `prev-disabled`, …) instead of matcher callables; `<tedi:calendar>` and `<tedi:date-picker>` compute them from their day lists |
| `calendar` | Controlled, like the rest of the family: the value, `current-month`, `view` and `year-page-start` are props, and a click does not change them on the client. Every control dispatches what upstream would do as a bubbling DOM event (the bundled picker events, no Alpine scope needed): `tedi-calendar-select` (`detail.date` the next value for `mode`, `detail.day` the day picked — upstream's `select`), `tedi-calendar-prev` / `-next` and `tedi-calendar-view-change` (`detail` `currentMonth`, `view`, `yearPageStart`), from the chevrons, the `grid` labels and the month / year cells below `selection-level`. The owner stores them and re-renders. Keyboard navigation inside the grids and the range hover preview (`hoveredDate` is a prop) are not ported |
| `calendar`, `date-field` | Matcher callables become flat `Y-m-d` lists plus `min-date` / `max-date` (port-only on `calendar`; `date-field`'s own inputs), which stand in for `{ before }` / `{ after }` |
| `calendar`, `date-picker`, `date-field` | Month/weekday names come from the `date-picker.*` translation keys, not `Intl` (`ext-intl` is not a declared dependency), so `localeCode` is dropped. No narrow weekday key exists, so narrow names fall back to `-short` |
| `date-field`, `time-field` | The panel renders under an explicit `open` prop. `tediFieldOverlay` places it with upstream's CDK position lists — `date-field`: the opener's alignment below the date input, above it, then the other alignment below and above, 4px; `time-field`: the `<tedi-popover>`'s `bottom-end`/`-start` list with `preventOverflow`, 8px and the horizontal push — keeping the first that fits the viewport, else the one showing the most, re-chosen on scroll and resize. The panel is `fixed` (CDK re-parents to `<body>`); without JS it falls back to `absolute` at the first position. `date-field` aligns by `calendar-trigger`, not by which control opened it. The icon (and the input, with an `input` trigger) dispatches `tedi-date-field-open` / `tedi-time-field-open` while closed and `…-close` while open; the clear button `…-clear`; `date-field`'s tags `tedi-date-field-tag-remove` and its typed text `tedi-date-field-input`; the time picker `tedi-time-picker-select`. The owner sets `open` and `value`. Escape, an outside press and `date-field`'s `hideOnScroll` hide the panel on the client and dispatch `…-close` (`detail.reason`: `escape`, `outside`, `scroll`) for the owner to close it. Focus moves into the panel on open and back to the icon (date) or the input (time) after Escape or a pick. `useNativePicker` is not ported |
| `date-field`, `time-field` | The modal branch is composed from the standalone `<tedi:modal>` (not `ModalService`), under the same `open` prop. `modal` takes `true`/`false`/`sm`/`md`/`lg`/`xl`; a breakpoint name is resolved in the browser by `tediDateField` (both branches render; without JS the popover shows). The selection is an explicit `draft` prop; Confirm dispatches `tedi-date-field-confirm`, every other close `tedi-modal-close`. `fullscreen` is declared but inert: Angular 11.0.0 still styles fullscreen only on the `ModalService` pane (`.tedi-modal-dialog--fullscreen` / `--fullscreen-<bp>`, around `cdk-dialog-container`), and the standalone `.tedi-modal` / `.tedi-modal__dialog` has no fullscreen rule. `time-field`: `modal` defaults to `md` as upstream (resolved by `tediTimeField`); Confirm dispatches `tedi-time-field-confirm` and focuses the input, Enter outside the picker confirms (upstream's `<form>` submit, not rendered because it would nest in a consumer form); the events do not pass through the `<input>` that carries `$attributes`, so listen around the field. The width cap is `tedi:modal`'s custom `width`, not a pane `maxWidth`. Single-mode "confirm on select" (`closeOnSelect`) is left to the consumer's `tedi-calendar-select` handler. The modal renders inside the field, so the surface's `:focus-within` shows while it is open; a breakpoint flip while open swaps branches instead of closing |
| `date-field` | Matcher machinery (`disabledMatchers`, `minDate`/`maxDate`, `disablePast`/`disableFuture`, …) collapses to a flat `disabledDays` array; `formatDate`/`parseDate` become the explicit `display` and `tags` props. `size`, `clearable`, `invalid`/`valid`/`disabled` fall back to the nearest `<tedi:form-field>`'s explicitly written props (`Tedi::fieldContext()`), not to Angular's injected field context. A feedback text's id is not added to `aria-describedby` automatically |
| `date-input` | Port-only `size` (the date field's resolved size, handed to the inner text-field) and `iconAttributes` (extra attributes for the calendar icon button) |
| `date-picker` | Deprecated upstream (9.0) in favour of `date-field`; still rendered. Controlled like the rest of the family: `open`, `selected`, `month`, `current-view` and `year-page-index` are props. The toggle (and the input with `allow-manual-input` off) dispatches `tedi-date-picker-open` / `-close`, a day `tedi-date-picker-select` (`detail.date`), the clear button `-clear`, the typed text `-input`, and the chevrons, grid labels, year pages and month / year cells `tedi-date-picker-navigate` with the state upstream moves to (`month`, `view`, `yearPageIndex`, computed on the server, so its disabled-month skipping holds); the header dropdowns' events carry it as `detail.navigate`. The calendar is placed by `tediFieldOverlay` against the toggle (tedi-popover's `bottom-end` list) and closed by Escape or an outside press; Escape inside the month / year grid goes back to the day grid. `$attributes` land on the `<input>`, which most of the events do not pass through, so listen on an element around the picker. Keyboard navigation inside the grid and the focus trap are not ported |
| `time-picker` | All three `tedi-time-picker--{scroll,slots,dropdown}` classes are unstyled and dropped; `variant` still selects the markup branch. Only `--disabled` and `--bordered` are emitted. Controlled: a click on an hour, a minute or an item, or a slot's `change`, dispatches `tedi-time-picker-select` (`detail` `value`, `committed`) with the value upstream's `selectHour()` / `selectMinute()` / `selectSlot()` build, and the owner re-renders; the clicked row scrolls into the band. The scroll-wheel engine (selecting by scrolling, keyboard roving, the 9.0 item-height re-sync and gesture/scroll-settle guards) is not ported |
| `tag` | `tedi-tag--primary` not emitted — TEDI ships no rule for it; the base `.tedi-tag` block is the primary appearance |
| `select` | Native-`<select>` subset (see table above). `clearable` / `showClearOnInteraction` are declared but inert |
| `search` | Autocomplete mode runs on `tediSearch`. Search never filters: pass the already-filtered `suggestions` on each render (e.g. `wire:model.live`). `searchEvent`/`suggestionSelect` are the DOM events `tedi-search:search` and `tedi-search:select` (detail `{index,label,id,item}`) on the input. Prefer `item` to `index`: the list is re-queried when the field is filled. The custom-row `ng-template` becomes the `rows` slot of `tedi:search-suggestion` rows with `:custom="true"`, and `tediSearchFooter` becomes the `footer` slot. `panelOpen` is the initial state only. `resultsCountText` is a Closure or a `:count` string. `tedi-search__announcement` is dropped (no rule). The panel stays in the document with `z-index: var(--z-index-dropdown)` |
| `ellipsis` | CSS clamp only; no overflow measurement, so no reveal-on-hover tooltip |
| `inline-edit` | The editor is the `control` slot, server-rendered and `x-show`n rather than created on entry, so `wire:model` on the control works. `editStart` / `editCommit` / `editCancel` are the DOM events `tedi-inline-edit:edit-start`, `:edit-commit`, `:edit-cancel` on the root. `editing` is the initial state only. Escape restores the editor's values on entry (`revert-on-cancel`, React's behaviour; upstream Angular leaves it to an `editCancel` handler). `sync-display` writes the committed value into the read view client-side. Inert without the bundled `tediInlineEdit` behaviour |
| `accordion`, `tabs`, `carousel`, `header.toggle`, `footer.section`, `collapse`, `dropdown`, `popover`, `tooltip`, `slider`, `modal`, `sidenav`, `button-group`, `table`, `table-of-contents-collapsible`, `truncate`, `search` (autocomplete mode), `form-field`, `number-field`, `toast-container`, `dock-panel`, `skip-links`, `category-search` | Inert without the bundled Alpine behaviour; markup and classes are still correct. `form-field` degrades to its server-rendered state: the clear button shows or hides as rendered and does not follow typing |
| `dropdown`, `popover`, `tooltip` | Panels stay where they are written instead of being re-parented into a `.cdk-overlay-container` (divergence 3 above) |
| `dropdown` | `value` does not drive item selection — Angular's items read it through `inject(DROPDOWN_API)`, which `@aware` cannot reproduce. Pass `:selected` on each `<tedi:dropdown-item>`. `container-id` replaces Angular's generated `containerId` and wires the trigger to the content `<ul>`. The trigger's default `aria-haspopup` (derived from `dropdown-role`) and its open-only `aria-controls` are set by `tediDropdown` at runtime. With `interactive-content`, the item's role, ARIA state and tabindex are stamped onto the projected `a[href], button` by Alpine; without JS the control keeps its native semantics |
| `tooltip` | The touch handling is not ported. `trackPosition` is the initial value of the Alpine scope's reactive `trackPosition` (switch it live with an `x-effect`). `open-with="none"` is upstream's controlled mode: an outside press or focus elsewhere does not close it (Escape still does, as CDK's overlay does upstream). For element triggers, `aria-describedby` is set on the resolved focusable child by Alpine at runtime; the `role="tooltip"` content's id is `description-id`, or an Alpine `$id` when omitted |
| `modal` | Only the `[(open)]` template branch is ported. `ModalService` / `ModalRef` / `MODAL_DATA` and the `ConfigKey`s that exist only for them (`scrollBehavior`, `fullscreen`, `maxWidth`, `closeOnEscape`, `data`) are not, nor is the CDK focus trap. `ModalRef.canClose` becomes a cancelable `tedi-modal-close` event (`detail.reason`: `backdrop` \| `escape` \| `close-button` \| `programmatic`); Alpine's `close()` bypasses it. The heading-derived `aria-labelledby` is set by `tediModal` on open, not server-side. `tedi-modal--bottom` dropped — TEDI ships no rule for it; `position="bottom"` emits `--center` and is placed bottom-centre with inline styles, as `ModalService`'s position strategy does |
| `breadcrumbs` | The ellipsis dropdown is a `dropdown-role="list"` panel. `tedi-breadcrumbs__dropdown-item` is emitted although TEDI no longer ships a rule for it, because upstream documents it as the restyle hook for collapsed crumbs |
| `multiselect` | Deprecated upstream (use TEDI-ready Select `multiple`); upstream removed its stories, so it has no Storybook entry. The deprecation console warning is not ported |
| `text-editor` | Quill loads on demand from `dist/tedi-text-editor.js` (see [Installation](#the-text-editors-extra-assets)); inert without `@tediScripts`, and the editing area is empty until Quill starts (the value is never written into the page as markup). No `ControlValueAccessor`: `wire:model` / `x-model` on the component (`x-modelable`), `disabled` is a prop, `touched` / `dirty`, `reset()` and `focus()` are not ported. The value is always Quill HTML, as upstream (ngx-quill's other formats are not exposed by TEDI either). `modules` is a PHP array, so Quill handlers and binding functions cannot be passed (`null` bindings work). The form field's feedback text id is not added to `aria-describedby` (pass it yourself); the counter's is. `name` (a hidden input) is a Blade extension |
| `table` | Markup layer only, the same spirit as `select`. `@tanstack/angular-table` is not ported, so sorting, filtering, selection and expansion **state** are the consumer's and come back in through `:columns` / `:rows`. With the engine go row virtualisation, drag reorder, column resizing and `state` persistence. The column filter popover is ported (`filterable` + an Htmlable `filterTemplate`, `filterActive`, `filter-popover-width`, `filter-actions`). Its draft state and `clearOnClose` are yours; the footer buttons run the column's `filterActionAttributes` and dispatch `tedi-table:filter-action` (detail `{column, action}`), then close. The small-viewport filter modal and `filterModalBreakpoint` / `filterModalFullscreen` are not ported: the popover is used at every width |
| `carousel` | Content + navigation sit in `.tedi-carousel__body`, which `tedi:carousel-content` renders itself; an `overlay` navigation goes in its `navigation` slot instead of directly inside `tedi:carousel`. The looping clone buffer, wheel scrolling, per-breakpoint `slidesPerView`/`gap` and LiveAnnouncer are not ported |
| `sidenav` | `SideNavService` becomes the nav's Alpine scope (`tediSidenav`, with `tediSidenavItem` / `tediSidenavDropdownItem`); the sibling `sidenav.toggle` / `sidenav.overlay` talk to the nav over window events. `isMobile()` is the explicit `mobile` prop: `desktopBreakpoint` is not declared, so a page that follows the screen size renders a desktop and a mobile nav behind `show-at` / `hide-at`. A `collapsible` nav's items render both their expanded and collapsed markup (and a mobile nav's items both their trigger and their drilled-open heading), x-shown by Alpine, because collapsing is client-side. Facts Angular reads from its children (`showTitle`, a selected subitem, the open item's text) travel up as markers in the rendered slot (`View\SidenavMarkers`). Item text for the tooltip / secondary sidenav title is `label` or the slot's text. `footer`'s `sticky` is a boolean (no `BreakpointInput`). The drawer `top` comes from `sidenav.toggle` over the `tedi-sidenav:toggle` event and is re-measured on window resize, not with a `ResizeObserver` on the header; `header.toggle` does not supply it. The open drawer's focus trap keeps the toggle, the overlay, the toast container and the announcer regions active; a Livewire morph of an element it made `inert` drops the attribute until the drawer reopens |
| `button-group` | `enableMobileDropdown` + `mobileBreakpoint` become the explicit `dropdownMode` prop; the collapsed dropdown is built from `items` only, so a slot-only group cannot collapse |
| `breadcrumbs`, `horizontal-stepper`, `button-group` | Angular's `contentChildren` registration becomes explicit props — an `items` array, or `step-number` on each stepper item |
| `vertical-stepper-item` | Same `contentChildren` case: nested steps go in the `sub-items` slot and each carries `:sub-item="true"`, because Blade cannot set it on the slot's children. `route`/RouterLink becomes a plain `href`, and `routerLinkActive`'s auto-selection (plus the `opened` effect it drives) becomes explicit `:selected` / `:opened`. `tedi-vertical-stepper--compact` dropped — TEDI ships no rule for it |
| `process-timeline`, `process-timeline-item` | `orientation` is `horizontal` or `vertical` (default `horizontal`); Angular's breakpoint-object form and its `{ xs: "vertical", md: "horizontal" }` default are not ported. `contentChildren` numbering becomes explicit `index` / `last` props on each item, and `last` defaults to false where Angular's standalone item counts as last. Title and description are the item's `title` / `description` slots. The overflow fallback (a horizontal timeline that doesn't fit turns vertical) runs on the bundled `tediProcessTimeline`; without it the timeline stays horizontal |
| `filter` | **No native form control.** `wire:model` binds through `x-modelable="model"` on the root rather than through a hidden `<input>`: the model is `string`, `string[]` or `boolean` depending on the mode, and only Alpine can carry all three. Nothing is submitted in a plain non-Livewire `<form>` POST |
| `filter` | `tedi-filter-dropdown--custom` and `tedi-filter-dropdown__item--select-all` are dropped — Angular emits both, TEDI ships no rule for either |
| `filter` | The `cleared` output is not re-emitted; the custom-content dropdown's clear button forwards `clear-attributes` (e.g. `wire:click`) instead |
| `filter` | `group-allow-multiple` is a Blade-only prop with no Angular input. Angular reads its group's mode from `filterGroup.allowMultiple()` — a different object from the filter's own `allowMultiple()` — to decide `role="radio"` (managed single-select group) versus `aria-pressed` (everything else). `@aware` cannot carry it, because the filter declares `allowMultiple` itself and Laravel resolves the child's own data first (CONVENTIONS.md §3). **Inside a `<tedi:filter-group allow-multiple>`, mirror it as `group-allow-multiple` on each child filter**; omitted, the child assumes a single-select group, matching filter-group's default |
| `filter-group` | The managed-group `ControlValueAccessor` is not ported. `managed` is an explicit prop gating `role="group"` / `role="radiogroup"` — and, on each child, `role="radio"` instead of `aria-pressed`. Selection comes from `wire:model` on each child `<tedi:filter>`, as with `checkbox-group` / `radio-group`. A multi-select group must also mirror `group-allow-multiple` onto each child — see the `filter` row |
| `vertical-spacing`, `vertical-spacing-item` | Angular's attribute directives port as wrapper `<div>`s carrying the class and the inline `--vertical-spacing-internal`. The inline style is *merged* (`$attributes->style()`) where Angular's `setAttribute('style', …)` clobbers. For `vertical-spacing-item` the wrapper takes the margin, so the child's own bottom margin collapses through it and the effective gap is `max(child margin, size)` — apply the class directly where that matters |
| `hide-at`, `show-at` | TEDI ships no display-utility classes, so visibility is an Alpine `matchMedia` binding (`tediBreakpoint`) rather than CSS. Angular's structural forms (`*hideAt` / `*showAt`) that remove the element from the DOM are not ported — only the attribute form's `display` toggle. Without the bundled JS the content is **visible** at every width; Angular hides until its breakpoint observer emits, so the no-JS fallback deliberately errs toward showing content rather than losing it |
| `choicegroup` | Angular is an attribute directive applied to an existing group host; Blade renders a wrapper element instead. `spacing` only ever decides `--stacked` (upstream never writes a gap either) |
| `table-of-contents`, `table-of-contents-item`, `table-of-contents-collapsible` | Controlled by `active-id`, like upstream; the root is an `x-modelable` Alpine scope. Nested items go in the `sub-items` slot and the row suffix in the `suffix` slot (Blade cannot split one slot by type). Level and hierarchical numbers are computed server-side from the rendered slot. With `default-open=false` off-trail groups stay in the DOM, hidden by `x-show`. The collapsible's list opens in a `<tedi:sheet>` (Angular 11) that stays where it is written (fixed, `--z-index-modal`), and `scroll-container` is a CSS selector. `tedi-table-of-contents__row--level-1`, `tedi-table-of-contents-collapsible` dropped — no rule |
| `floating-button` | Always a `<button>` (no `href`). `placement` / `offset` are arrays. `--horizontal` dropped — no rule |
| `truncate` | `max-length` is a number only (breakpoint object not ported); `[(expanded)]` sets the initial state only. `tedi-truncate__text` dropped — no rule |
| `skeleton`, `skeleton-block` | Breakpoint `xs`–`xxl` override objects not ported. The completed-label announcement goes through a body-level live region in place of CDK `LiveAnnouncer` |
| `print` | Directive ported as a wrapper `<div>`; `visibility` is Angular's `tediPrint`. Cannot cancel a `no-print` on the same element — put `class="show-print"` on that component |
| `file-dropzone` | The TEDI-Ready dropzone. The list is server state (`:files`, rejected entries first); the selection pipeline runs in the bundled `tediFileDropzone` before Livewire sees the files, as `file-upload`'s does, plus `duplicates` (`skip` / `rename` / `replace`), drag and drop into the input, and the single-file trim. `validator` is a JavaScript expression; `file-template` is a PHP callable standing in for the `tediFileDropzoneFile` template, and rows the client adds always use the built-in attachment. `keep-rejected-files` works in multiple zones only. Under `wire:model` a multiple zone sends Livewire only the new files, because Livewire 4 appends each multiple upload to the bound array; the server list is then the record, so `duplicates="replace"` cannot drop the listed namesake client-side (do it in `updatedX`). A plain `id` is the input's. `tedi-file-dropzone__icon` / `__instructions` dropped — no rule |
| `community-file-dropzone` | Deprecated (was `file-dropzone` until the Angular 10.0.0 sync). Markup subset — Angular's `FileService`, `ControlValueAccessor` and async validators are the server's job here (see the table above). Its stylesheets are loaded scoped under its root's `data-tedi-community-file-dropzone` attribute so they cannot restyle the TEDI-Ready dropzone |

Six classes are emitted that TEDI ships **no CSS rule** for
(`tedi-empty-state--default`, `tedi-empty-state--separate`,
`tedi-feedback-text--hint`, `tedi-text-group--vertical`,
`tedi-breadcrumbs__dropdown-item`, `tedi-file-dropzone__file`). These are
faithful — the Angular components emit them too, upstream documents
`tedi-breadcrumbs__dropdown-item` as the hook for restyling collapsed crumbs,
and the dropzone's focus restoration finds its rows by `__file` — and are allowlisted as `$deadUpstream` in
`tests/IntegrityTest.php`, which fails if an entry ever goes stale.

Everywhere else the guardrail wins and the class is **dropped**: a class with no
rule is DOM noise a consumer may mistake for a hook (CONVENTIONS.md §4). Each
drop is recorded in its component's docblock — among them all three
`tedi-time-picker--<variant>` classes, `tedi-slider--invalid`, the `__label`
class on both group components, and `tedi-tag--primary` (the base `.tedi-tag`
block already *is* the primary appearance).

## Upgrading

### Breaking changes in the Angular 11.0.0 / React 22.0.0 sync

The date-time field has its own section below.

**SideNav** (Angular #564)

- Wrap items in `<tedi:sidenav.list>`: the nav no longer renders its own
  `<ul class="tedi-sidenav__list">`. Items and dropdown items render as
  `<li tedi-sidenav-item>` / `<li tedi-sidenav-dropdown-item>`, and the
  dropdown renders as `<ul tedi-sidenav-dropdown>`. The group title is
  `<li tedi-sidenav-group-title>`, or a `<div>` with `as="div"`. The
  `<tedi-sidenav-*>` host elements are gone, and consumer attributes land on
  the `<li>`.
- `tedi:sidenav.dropdown-group` is removed, with its
  `tedi-sidenav-dropdown-group*` classes. Instead, put a
  `tedi:sidenav.dropdown-list` in the dropdown item's `children` slot. The
  3rd level opens as a secondary sidenav:

  ```blade
  <tedi:sidenav.dropdown-item href="/t">Treatments
      <x-slot:children><tedi:sidenav.dropdown-list>
          <tedi:sidenav.dropdown-item href="/t/1">Active</tedi:sidenav.dropdown-item>
      </tedi:sidenav.dropdown-list></x-slot:children>
  </tedi:sidenav.dropdown-item>
  ```

- `tedi:sidenav`:
  - `size` → `density`: `large` → `default`, `medium` stays, `small` →
    `compact`. The old `medium` / `small` also set 14px text; add
    `text-size="small"` to keep it.
  - `dividers` → `divided`, and `collapsed` → `default-collapsed` (applies
    only with `collapsible`). `mobile-item-open` is removed: an open drawer
    drills down to the selected subitem on its own.
  - Classes: `tedi-sidenav--large` / `--small` / `--dividers` →
    `--default` / `--compact` / `--divided`.
- `tedi:sidenav.item`:
  - `has-dropdown` is removed; giving the `dropdown` slot makes the item a
    dropdown.
  - `open` is the initial state. By default an item starts open when it or a
    subitem is `selected`.
- `tedi:sidenav.dropdown`: `parent-label` is removed (the item's text is
  used).
- `tedi:sidenav.toggle`:
  - It is labelled "Menu" / "Menüü" (`sidenav.toggle`, overridable with
    `label`), and `aria-expanded` carries the state. The
    `sidenav.toggle.true` / `.false` keys are gone.
  - The collapse button uses `sidenav.collapse.true` / `.false`.
- Events: the nav no longer listens to `tedi-sidenav:close-all`. The overlay
  listens to `tedi-sidenav:state` and dispatches `tedi-sidenav:overlay-click`.
  `tedi-sidenav:toggle { open, top }` is unchanged. Alpine state names
  changed: `tediSidenavOpenCount` and `tediSidenavItemToggled` are gone, and
  an item's state is `sidenavItemOpen`.

**Footer and Collapse** (Angular #841, #961)

- `tedi:footer`:
  - The `tedi-footer__center` wrapper is gone. The body and sides go in the
    default slot, and a side's `placement` sets its CSS `order`. The
    `start` / `end` slots still work but are deprecated.
  - The footer needs the bundled JS (`tediFooter`) for its mobile layout.
    The parts render as `<tedi-footer-body>`, `<tedi-footer-section>`,
    `<tedi-footer-side>`, `<tedi-footer-bottom>` and `<tedi-footer-list>`
    instead of `<div>`s.
- `tedi:footer.section`:
  - `collapse` is deprecated in favour of `collapsible`, which makes the
    section an accordion only below `mobile-breakpoint`.
  - The heading is an `<h2 class="tedi-text--white tedi-footer-section__heading">`
    (set `heading-level`), not a `<strong>`.
  - The classes `--collapse`, `__button` and `__content-wrapper(--collapsed)`
    are gone.
- `tedi:footer.bottom` wraps its children in `div.tedi-footer-bottom__inner`.
  `tedi:footer.side` puts `--{placement}` before `--vertical-{position}`.
- `tedi:collapse-button`: the default-size icon is 18px (was 16px). The
  collapse extender's `padding-top` applies only while open.

**Sheet, pagination and table of contents** (Angular #974, #977)

- `pagination`:
  - The mobile pickers are `tedi:sheet`s instead of `tedi:modal`s.
  - `tedi-pagination-option-picker-modal*` → `tedi-pagination-option-picker*`,
    inside `<tedi-pagination-option-picker>`.
  - The titles are `<h3>`, and the Alpine `picker` state is gone.
- `table-of-contents-collapsible`:
  - The list is a `<nav class="tedi-table-of-contents tedi-table-of-contents__sheet">`
    inside a `tedi:sheet`. The `__sheet-panel`, `__sheet-header`,
    `__sheet-nav` and `__backdrop` elements are gone.
  - The dialog is named by the sheet title, and the bar title is an h6.
  - `--hidden` keeps the bar in layout. `hide-on-scroll` applies only to a
    sticky bar. The TOC scope's own `open` / `close()` are gone; use the
    sheet's.
- `sheet-header`: the layout sits in `tedi-sheet-header__center`
  (`display: contents`), and the `end` slot is wrapped. The collapse toggle
  loses `tedi-sheet-header__collapse-toggle` and shows `expand_less` when
  collapsed.
- `sheet`: Escape on a collapsed sheet closes it only when focus is inside.
  The drag offset is `--tedi-sheet-drag-offset`, not an inline `transform`.
  The trigger calls `activateFromTrigger(toggle)` instead of `toggle()`.

**Top nav** (Angular #1022, React #1266)

- The stylesheet is Angular's `top-nav.component.scss`, replacing React's
  module. The root is `<tedi-top-nav class="tedi-top-nav">` with an inner
  `<nav class="tedi-top-nav__nav">` that takes `aria-label`.
- `tedi:top-nav-item`:
  - `icon` → `icon-left`; no alias is kept.
  - `is-active` → `selected` (the old name still works). The classes
    `tedi-top-nav__link--active` / `__subitem-link--active` are now
    `--selected`.
  - An item with a `key` or a submenu is always a `<button>`, and `href` is
    ignored. `aria-controls` is set only while the submenu is open.
- Text is 16px by default. Set `text-size="small"` and
  `submenu-text-size="small"` to keep 14px.
- `tedi:top-nav-group`:
  - The root is a `<div>` (was `<section>`), and the title is a labelling
    `<p>`; `heading-level` is opt-in.
  - The icon is 18px.
- `tedi:top-nav-separator`: the `<li>` is `aria-hidden`, and the span loses
  `role="separator"`.
- `tedi-top-nav__submenu-inner--inline` is removed.

**Form controls and smaller components**

- `number-field`:
  - At min/max the step buttons get `aria-disabled="true"` and stay
    focusable; they are no longer `disabled`.
  - `aria-invalid="false"` is no longer rendered.
  - Announcements go to the field's own live region, not
    `#tedi-toast-announcer-polite`.
- `spinner`: an unknown `size` renders as 16 (`tedi-spinner--size-16`). The
  tag's loading spinner is size 12.
- `accordion-item-header`: `expand-action-inverted` defaults to null, which
  means true on `brand-primary` / `brand-secondary` backgrounds. Pass
  `:expand-action-inverted="false"` to keep the old look there.
- `tooltip-trigger` / `info-tooltip`: `aria-describedby` points at the
  tooltip only while it is open, and is not server-rendered.
- `map-button` / `category-search`: no `aria-busy` while loading.
- File upload (Angular #970):
  - `Tedi::formatFileSize()` writes English bytes as `512 B` (no-break
    space) and prints values from 1024 GB up in TB.
  - The clear button reads "Remove" and is named "Remove all files" when the
    files show as tags.
  - The selection announcements are polite.
- `file-dropzone`: an entry with only an `error` is listed as rejected, and
  `duplicates="rename"` acts as `skip` in a single-file zone.

### Breaking changes in the Angular 11.0.0 date-time-field port

**`date-time-field`** is now ported from Angular 11's own TEDI-Ready
component instead of React's. Markup that passes `value`, `display`,
`mode`, `layout`, `open`, `step`, `placeholder`, `required`, `read-only`,
`clearable`, `min-year` / `max-year`, `month-year-select-type`,
`show-outside-days`, `first-day-of-week`, `disabled-days`, `current-month`,
`view` and `year-page-start` still renders, but:

- **The markup and classes are Angular's.** The root is
  `<tedi-date-time-field class="tedi-date-time-field">`, itself the field
  surface (`tedi-field-surface*`, `--small` / `--large`), with the
  `tedi-date-input` directly inside. Gone: `tedi-date-time-field__container`,
  the inner `tedi-date-field tedi-field-surface` shell,
  `__textfield`, `__popup` (now `__overlay`, `role="dialog"` named "Choose
  date and time"), `__calendar`, `__calendar--split`, `__split-time-header`,
  `__split-time-body`, `__split-separator-line`, `__range-separator-line`,
  `__range-time`, `__time-picker`, `__time-picker--wheel` and `__time-body`.
  New: `__range--single-month`, `__range-time-header(--centered)`,
  `__range-date`, `__time-step--wide`, `__time-header--range`, `__time-back`,
  the `tedi:date-time-field-range-switch` and `tedi-date-time-field-modal`.
  The React stylesheet (`date-time-field.module.scss`) is replaced by
  Angular's. CSS or tests that target the old classes need updating.
- **The icon button loses `aria-haspopup="dialog"` / `aria-controls`**
  (React's); it keeps `aria-expanded`. An `aria-describedby` on the tag now
  goes to the `<input>`.
- **The step buttons** ("Select time", "Back") are small neutral
  `tedi:button`s (`data-date-time-field-step` kept) instead of `tedi:link`s,
  and "Select time" is disabled until the dates are picked.
- **`available-times`** defaults to `null` (the wheel). An empty array now
  means "no times" (the slot grid's empty message), as upstream; it used to
  fall back to the wheel. It also takes a callable of the day ('Y-m-d').
  **`time-variant` is removed**: slots are always the radio-card grid, in
  `time-grid-variant` `button` (default) or `radio` (default in
  `multi-step`); upstream has no dropdown variant here.
- **A value without a time** ('Y-m-d') is an end whose time is still to be
  picked: its time picker shows no selection (`tedi-time-picker--empty`)
  where it used to show 00:00. New state props: `draft` (what the picker
  shows; defaults to `value`), `borrowed-dates`, `active-range-end` and
  `step-width`.
- **`display`** defaults to the value formatted as `dd.mm.yyyy HH:mm` (a
  range joined with " – ") instead of an empty string.
- **Range mode shows one month** unless you pass `:number-of-months="2"`
  (Angular's `xs` value; React's port always showed two). The range's input
  is read-only, as upstream.
- **Renamed, old names still accepted:** `disabled` → `input-disabled`,
  `step-minutes` → `minute-step`.
- **Events:** the range switch adds `tedi-date-time-field-range-end`
  (`detail.end`), the modal adds `tedi-date-time-field-confirm` (and closes
  with `tedi-modal-close`), `tedi-date-time-field-step` carries
  `detail.width`, and `tedi-time-picker-select` carries `byPointer` /
  `confirmed` for slot picks. The handlers that turn them into the next state
  are the owner's; see `storybook/resources/views/livewire/date-time-field-state.blade.php`.
- New props: `name`, `size`, `invalid`, `time-grid-variant`,
  `slot-columns`, `range-time-layout`, `range-time-auto-switch`,
  `auto-advance-to-time`, `time-heading`, `select-time-label`,
  `back-label`, `min-date`, `max-date`, `disable-past`, `disable-future`,
  `available-days`, `unavailable-days`, `selection-level`,
  `show-week-numbers`, `number-of-months`, `modal`, `fullscreen` (inert).

**`time-picker`** emits `tedi-time-picker--scroll` / `--slots`, `--empty`
(no value) and `tedi-time-picker__slot` on each slot card, which TEDI now
styles; the slots grid's inline style sets `--tedi-time-picker-grid-columns`
instead of `grid-template-columns`. New `min-time` / `max-time` props. With
no value and a minute click, `tedi-time-picker-select` uses the hour the
wheel is parked on.

### Breaking changes in the field overlays and modals

- **`time-field`**: `modal` defaults to `md`, as upstream. Below `md` an open
  time field now renders the time-picker modal instead of the popover (pass
  `:modal="false"` to keep the popover), and the root carries
  `x-data="tediTimeField(…)"`. The popover panel is now
  `.tedi-popover__container` around a `<tedi-popover-content
  class="tedi-time-field__popover-content">`, 8px below the field (was a bare
  `__popover-content` div 4px below); the wrapper also carries
  `tedi-popover`, and the field an `id` the panel is labelled by.
- **`date-field`**, **`time-field`**: with the JS bundle the open panel is
  `position: fixed` and placed by `tediFieldOverlay` (it flips above the field
  when there is no room below). The `date-field` panel anchors to the date
  input, as upstream, so it starts 4px below the input rather than below the
  field's border.
- **`date-field`**, **`time-field`**: Escape and a press outside the field
  now hide an open popover on the client and dispatch `tedi-date-field-close`
  / `tedi-time-field-close` (`detail.reason` `escape` / `outside`), as
  upstream closes it. Set `open` to false on that event; a panel your
  component keeps open stays hidden until it is closed and reopened. Both
  panels always carry `x-show="! fieldOverlayHidden"`.
- **`pagination`**: below `md` (with the JS bundle) the page list and the
  page-size `<select>` are replaced by the compact triggers and their picker
  modals; the root carries `x-data="tediPagination(…)"`.
- **`modal`**: `position="bottom"` now emits `tedi-modal--center` and places
  the dialog at the bottom centre with inline styles (it used to emit no
  position class and land at the top left).

### Breaking changes in the calendar month/year pickers

- **`calendar-header`, `date-picker-header`** (and so `calendar`,
  `date-picker`, `date-field`, `date-time-field`): in `dropdown` mode the
  month and year triggers now sit inside `<tedi-dropdown>` /
  `<tedi-dropdown-trigger>`, with a listbox panel beside them, instead of
  being bare children of `__title` / `__controls`. **CSS or tests that select
  the trigger as a direct child need updating.** `tediDropdown` now writes
  `id`, `aria-expanded` and (while open) `aria-controls` on the trigger.
- **`date-picker-header`**: `grid` mode no longer renders
  `aria-haspopup="listbox"` on its trigger (upstream's grid button opens no
  popup).
- **`calendar`**: the prev/next chevrons are now disabled when the month (days
  view) or year (months view) they move to has no selectable day, and the
  month/year grids disable fully disabled months/years — computed, as
  upstream does, from `disabled-days`, `available-days`, `unavailable-days`
  and the new `min-date` / `max-date`. A whitelist (`available-days`) inside
  one month therefore disables both chevrons. The years-view chevrons stop at
  `min-year` / `max-year`, and `input-disabled` now disables the chevrons too.
- **`date-picker`**: the chevrons are disabled when no enabled month exists
  before / after the shown one within `start-year` … `end-year`.
- **`modal`**: an Escape that something inside the modal already handled (a
  dropdown, popover or tooltip closing, an inline-edit cancelling) no longer
  also closes the modal.
- **Overlay positioning** (dropdown, popover, tooltip, filter, multiselect):
  inside a `transform`ed ancestor the panel now lands on its trigger instead
  of being offset by that ancestor's position. Remove any offset you added to
  compensate.

### Breaking changes in the Angular 10.0.0 / React 21.0.0 sync

- **`sheet`** is now ported from Angular 10.0.0's own sheet instead of
  React's, so its parts emit Angular's class names. Markup written with the
  `tedi:sheet*` tags keeps working; **custom CSS or tests that target the old
  classes need updating**: `tedi-sheet__header`, `__header--brand|default|center`,
  `__header-start`, `__header-actions`, `__title` and `__collapse-toggle` are
  now `tedi-sheet-header`, `tedi-sheet-header--brand|default|center`,
  `tedi-sheet-header__start`, `__actions`, `__title` and `__collapse-toggle`;
  `tedi-sheet__body*` is `tedi-sheet-body*`; `tedi-sheet__footer*` is
  `tedi-sheet-footer*` (the `--split` layout and `__footer-side` wrappers are
  gone). The radius is a `tedi-sheet__panel--radius-card|none` class rather
  than an inline `--tedi-sheet-radius`, the closed overlay is `hidden` instead
  of `tedi-sheet__overlay--hidden`, `data-status` reads `closed` rather than
  `unmounted`, and the `tedi:sheet` root is `display: contents`
  (`tedi-sheet`), so it no longer generates a box.
- **`sheet` behaviour** follows Angular: `collapsed` is no longer reset when
  the sheet reopens (set `collapsed = false` yourself if you relied on it); a
  sheet that is open on page load does not take focus; closing returns focus
  only while it is still inside the sheet; outside dismissal reacts to
  `click`, not `pointerdown`; Escape with a modifier key no longer closes.
- **`sheet-header`**: defaults to `variant="default"` and **no close button**,
  as Angular does (and React 21.0.0-rc.32, #1188). A header that relied on the
  old defaults needs `variant="brand"` and `close-button` to look as before.
  The brand header's close button is now the `tedi:closing-button`. The
  sheet's backdrop is now hidden while it is collapsed, so a docked sheet no
  longer needs `:show-overlay="false"` to keep the page usable.
- **`sheet` deprecations** (still working): `tedi:sheet-closer` → use
  `tedi:sheet-close`; the footer's `end` slot → put `tedi-sheet-footer-end` on
  the end elements; the header's default slot as custom content → use the
  `content` slot.
- **`file-upload`**: sizes in the hint follow the app locale (`1,5 MB` in
  Estonian, `1,5 МБ` in Russian) and the kilobyte reads `kB`, not `KB`. A
  `max-size` of `0` is now a limit rather than "no limit". Tests that assert
  the old hint text need updating.
- **`file-dropzone`** (community): its default label key is now
  `file-dropzone.instructions`; `file-dropzone.label` is gone from the
  translations. Override it in your own lang files under the new key.
- **`file-dropzone`** is now the **TEDI-Ready** dropzone (Angular 10.0.0),
  with a different API and markup: a `role="button"` zone, `instructions`
  instead of `label`, `error` / `success` / `hint` / `invalid` instead of
  `state` / `has-error`, `duplicates`, `keep-rejected-files`, `validator`,
  `show-file-size`, and file entries using `isValid` / `error` /
  `removeAttributes`. It needs the bundled JS (`@tediScripts`). The community
  dropzone, deprecated upstream, keeps its old markup and props under a new
  tag: rename `<tedi:file-dropzone>` to `<tedi:community-file-dropzone>` to
  keep the old component, or move to the new one. A published override of
  `components/file-dropzone.blade.php` now overrides the TEDI-Ready one; move
  it to `components/community-file-dropzone.blade.php`.
- **`table-card`** is now ported from Angular's `content/table-card`, not
  React's. Markup that only passes props and `rows` still renders, but:
  - **The default slot holds the rows.** Write each pair as a
    `<tedi:table-card-row label="…" value="…">` (the value, or rich content in
    its slot). Child row-groups move from the default slot to `<x-slot:groups>`
    as `<tedi:table-card-group>`s, each with its own rows and an optional
    `<x-slot:actions>`. `<tedi:text-group-list>` is removed, together with
    React's text-group stylesheet and the restated `tedi-card__content--separator`
    rule. `rows`, a `summary` array, `default-open` and `default-selected`
    still work but are deprecated: use row tags, `<x-slot:summary>` with a
    `<tedi:table-card-summary label="…">`, `open` and `selected`.
  - **The root is the host `<tedi-table-card class="tedi-table-card">`**,
    and the card is a `tedi-table-card__card` inside it. Your `class`,
    `wire:key` and other attributes land on the host, and `id` is emitted only
    when you pass one. `aria-label` goes on the inner card with `role="group"`.
  - **The class names are Angular's.** The rows are a
    `tedi-table-card-rows` `<dl>` of `tedi-table-card-row`s instead of
    `tedi-text-group*`; the footer is `<tedi-table-card-actions>`, not
    `tedi-table-card__actions`; `tedi-table-card__header--select-title` and
    `tedi-table-card__body--has-footer` are gone, and the header separator is
    the body's `tedi-table-card__body--separator`. CSS or tests that target the
    old classes need updating.
  - **A numeric `label-width` is pixels**, as in Angular (it was a percent).
  - **Selection**: the title labels the checkbox whenever the card is
    `selectable`, not collapsible and has a title, with or without a
    subtitle. Otherwise the checkbox is named by `aria-label` (the visually
    hidden `<span>` is gone) and described by the title.
  - The footer's horizontal padding and an array `summary`'s padding follow
    the card's `padding` (they were a fixed `1`).
  - The toggle is named by the whole title group (title and subtitle), and the
    title no longer carries `tabindex="-1"`.

### Breaking changes in the Angular 10.0.0-rc.27 sync

- **`sidenav`**: its state now runs in the bundled `tediSidenav` behaviour
  instead of inline Alpine, so the sidenav needs `@tediScripts` (or
  `dist/tedi.js`) on the page; without it the nav renders its server state and
  no longer toggles. The Alpine property names (`tediSidenavCollapsed`,
  `tediSidenavMobileOpen`, …) are unchanged. While the mobile drawer is open
  everything outside the nav, the toggle, the overlay, the toast container
  and the announcer regions is `inert`, so other page controls cannot be
  reached until it closes.
- **`feedback-text`**: `valid` and `error` texts no longer carry
  `role="alert"` and are `aria-live="polite"` instead of `assertive`; a `hint`
  has no `aria-live` at all. Tests that assert the old attributes need
  updating.

### Breaking changes in the previously unported upstream features

- **`number-field`**: the increment and decrement buttons now step the value
  themselves (bundled `tediNumberField`): they write the input and fire `input`
  and `change`, so `wire:model` / `x-model` follow. If you wired the buttons
  through `decrement-attributes` / `increment-attributes` with a `wire:click`
  (or `x-on:click`) that changes the value, **remove it** — the value would now
  step twice. Handlers that do something else can stay; an `x-on:click` there
  runs after the step. The root `tedi-number-field` now carries the `x-data`,
  so an `x-ref` you put on the input resolves inside the number field's scope:
  a parent's `$refs.<name>` no longer reaches it.
- **`file-upload`**: `accept`, `max-size` and the new `validator` now filter the
  selection in the browser before `wire:model` uploads it, and a `multiple`
  field appends each selection to the previous one (Livewire re-uploads the
  whole list, so merge by name or replace the property). Files the field
  rejects are never uploaded. The input no longer carries an
  `x-on:change="handleSelection($event)"`; a selection that adds nothing never
  reaches a consumer's `x-on:change`. New props: `validator`,
  `keep-rejected-files`.

### Breaking changes in the Angular 10 sync

The re-sync to Angular 10.0.0-rc.21, React 21.0.0-rc.17 and core 6.13 is
mostly accessible-name work: labels say less, and state comes from ARIA
attributes instead of the label text. Check these before upgrading:

- **`table-of-contents`**, **`table-of-contents-collapsible`**: `bordered` is
  renamed `divided`, and the class `tedi-table-of-contents--bordered` is
  `tedi-table-of-contents--divided`. There is no alias.
- **`closing-button`**: the label is rendered once, as `title` while
  `show-title` is on (the default), otherwise as `aria-label`. The icon is
  `color="inherit"`.
- **`alert`**: `role` moves from `<tedi-alert>` to `.tedi-alert__body`, so the
  close and action buttons are outside the live region. The title has an id,
  and the close button is `aria-describedby` it. **`toast`**: the close button
  is "Close", described by the title.
- **`label`**: `required` renders only the `aria-hidden` asterisk (no
  ", Required field" text). Mark the control `required` as well.
- **`search`**: the `role="search"` landmark is unnamed unless `aria-label` is
  set, and `aria-label` no longer names the input. New `hide-label`: always set
  `label`, and hide it with `hide-label` rather than replacing it with
  `aria-label`.
- **`carousel-content`**: named "Carousel" by default; the
  `aria-roledescription` appears only when you name it (new `aria-labelledby`).
  Slide role descriptions are translated. The dot indicators are a `group`
  named "Slides", the active dot carries `aria-current`, and dots read
  "Slide N".
- **`pagination`**: page buttons read "Page N" (the current page too, with
  `aria-current`), and the nav is "Pages". The `currentPageAriaLabel` label
  defaults to `pageAriaLabel` and is deprecated upstream.
- **`number-field`**: the step buttons read "Decrease" / "Increase", without
  the step.
- **`table`**: select-all and row checkboxes have fixed names ("Select all
  rows" / "Select row", or the new per-row `selectionLabel`); the expand toggle
  is "Row details"; an open sub-row is no longer a `region`. Header content is
  wrapped in `<span class="tedi-table__header-label">`. A sortable column whose
  `header` is Htmlable now renders the header as-is, followed by an icon-only
  sort button, instead of wrapping the markup in the sort button. New column
  keys `label` and `rowHeader`.
- **`calendar-day-grid`**: the weekday header row is `aria-hidden`, and day
  labels omit the year unless the day is in another year.
- **`progress-bar`**: the visible value is `aria-hidden`.
- **`sidenav`**: the submenu toggle reads "{label} submenu"; `aria-expanded`
  carries the state.
- **`sheet`**: the overlay is `inert` while it animates out.
- **`file-upload`** is re-ported from Angular's new TEDI-Ready file-upload
  (it was React's). `id` is now `input-id` (`id` still works); `label` is
  removed (use `tedi:form.label for="…"` in a `tedi:form-field`);
  `has-clear-button` is `clearable` (default inherits); `helper` is replaced by
  `error` / `success` / `hint`; `announcement`, `required` and the default
  slot are removed; `size` defaults to `null` (inherits). `files` keys are
  camelCase (`isValid`, `isLoading`; the snake_case keys are ignored), with an
  optional `removeAttributes`. New: `invalid`, `stacked`, `clear-attributes`.
  The markup is Angular's: a `<tedi-file-upload>` root, a field surface with
  `__value` / `__tags` / `__actions` / `__clear` / `__add`, the hidden native
  input carrying `$attributes`; the React classes (`__container`, `__content`,
  `__items`, `__button`, `--error` / `--valid`) are gone, `aria-describedby`
  moves to the add button, and feedback ids are `{id}-error|success|hint`.
  The add button and the client-side selection pipeline need `dist/tedi.js`
  (`tediFileUpload`).
- **Translations**: these keys are removed or renamed — `required`,
  `toast.close`, `table.select-all.{true,false}`, `table.select-row.{true,false}`,
  `table.expand-row`, `table.collapse-row`, `pagination.page.{true,false}`,
  `sidenav.toggleSubmenu.{true,false}`, `date-picker.week-number-header`.
  `carousel` is now the lowercase role description (`carousel.label` is the
  name), and `table.sort.*` takes `:columnLabel`. Update any published or
  overridden `lang/vendor/tedi` files.

### Breaking changes in the Angular 9 sync

**Run `php artisan view:clear` after upgrading.** `tedi:form-field` is now a
class component. Views compiled before the upgrade still render it as an
anonymous component: it renders, but controls inside it do not register, so the
field shows no clear button until the views are recompiled. If you published
`form-field`, `text-field`, `date-input`, `date-field` or `date-time-field`,
re-publish them: `$__tediFieldControl` and `$__tediFieldId` no longer exist (use
`$fieldContext->control` and `$fieldContext->id()`).

The re-sync to Angular 9.0.1-rc.1, React 20.1.0-rc.1 and core 6.12 changes
markup, class names and props. Check these before upgrading:

- **Print.** `button` (and every component built on it), `closing-button`,
  `info-button`, `button-group-button`, `floating-button`, `header`, `footer`
  and `sidenav` now carry core's `no-print` utility.
- **`alert`**: the host no longer has `aria-live` or `aria-label`; name the
  close button with the new `close-aria-label`. Text takes the per-type colour.
- **`toast`**: the inner alert is `role="none"`; the toast is never a live
  region, and its `role` prop is inert (live again inside
  `tedi:toast-container`).
- **`card`**: the vendored stylesheet dropped `overflow: hidden`.
- **`timeline`**: card-variant item padding is 0.5 (was 1).
- **`sidenav`**: the mobile drawer is a fixed overlay and takes its `top` from
  `sidenav.toggle`.
- **`carousel`**: content and navigation are wrapped in `.tedi-carousel__body`,
  rendered by `tedi:carousel-content`; an `overlay` navigation goes in that
  component's `navigation` slot. Drag, swipe and keyboard are live, and with
  `loop=false` the arrows disable at the ends.
- **`table`**: control columns are 40px (were 60), which shifts
  `stickyFirstColumn` offsets. Control cells lose `--align-center` and gain
  `--control` / `--control-fit`; a labelled expand column loses its 150px width;
  `tedi-table__sr-only` is now `sr-only`.
- **`slider`**: the keep-space label class is `tedi-label--reserve-space`
  (`tedi-slider__label--reserve-space` is gone).
- **`form-field`**: `clearable` defaults to `true`, so the clear button shows
  on a filled text field or textarea. The root is `<tedi-form-field>` with the
  label inside it. The `textarea` prop, `tedi-form-field__input` and
  `--valid` / `--invalid` / `--disabled` are removed. A bare control no longer
  draws a box — use `tedi:text-field`.
- **`textarea`**: is clearable; the 7.5rem default height and the 12-row cap are
  gone.
- **`label-row`**: the root is `<tedi-label-row>`.
- **`feedback-text`**: renders an `id`.
- **`select`**: takes `value` and `name` props. The native `<select>` carries
  `tedi-select__trigger`, so it paints the field surface and fills the width
  below its label. **`pagination`**: the page-size `<select>` is wrapped in
  `tedi-pagination__page-size-select tedi-select`.
- **`number-field`**: label, field and feedback are wrapped in one
  `<tedi-number-field>` root (Angular's host), instead of three sibling roots.
- **`date-field`**, **`time-field`**: an open panel is anchored below the field
  (absolutely positioned) instead of sitting in the flow beside it.
- **`date-field`**: `size` defaults to `null` and inherits from the form field;
  surface classes are on the field; `read-only` keeps the clear button; a
  disabled form field disables the input. **`date-input`**: `read-only` no
  longer hides the clear button. **`time-field`**: `clearable` defaults to
  `null` (inherits); the clear button is hidden when disabled.
  **`date-time-field`**: the popup ARIA moves to the icon button, inside a
  surface shell. **`time-picker`**: the slots variant is laid out inline with
  `display: grid`.
- **`search`**: `tedi-search__input--has-button` is replaced by
  `tedi-search--has-button` on the root; `input-class` is gone. Events are
  `tedi-search:search` (`{value}`) and `tedi-search:select`
  (`{index,label,id,item}`).
- **`dropdown-item-value`**, `-label`, `-meta` are renamed `option-content`,
  `-label`, `-meta` (tags and classes; no alias).
- **`dropdown-trigger`**: `aria-haspopup` follows the content's role; the `id`
  moves to the `<ul>`, which gets `aria-labelledby`; `aria-controls` is present
  only while open; a disabled item swallows clicks.
- **`breadcrumbs`**: the ellipsis dropdown is a list (no `menuitem`), and
  crumbs are underlined.
- **`tooltip`**, **`info-tooltip`**: the `description` prop is removed;
  `aria-describedby` is set on the trigger's child by Alpine.
- **`modal`**: closing can be cancelled through `tedi-modal-close`;
  `aria-label` / `aria-labelledby` are on the inner dialog.
- **`floating-button`**: `position` defaults to `fixed` (was inline); new
  `placement`, `offset` and `z-index` props.
- **`heading-with-icon`**: `name` is now `icon`; the root is a
  `<tedi-heading-with-icon>` wrapper with `__icon` / `__heading` children; new
  `icon-variant`.
- **`truncate`**: `content` is now `text`; `more-label` / `less-label` and the
  slot are removed; the root is `<tedi-truncate>`; text is cut only when
  strictly longer than `max-length`, counted in graphemes; new `expanded`.
- **`skeleton`**: the root is `<tedi-skeleton aria-busy>`, with a polite empty
  region filled after `label-delay`; new `completed-label`. `skeleton-block`'s
  root is `<tedi-skeleton-block aria-hidden>`, and `width` auto writes no style.
- **`table-of-contents`**: the API and markup are replaced. Classes are
  `tedi-table-of-contents*`; `position`, `modal-breakpoint`, `scroll-aware`
  and `scroll-on-click` are removed; the consumer owns `active-id` (no scroll
  spy); `default-open` changes meaning and defaults to `true`; the mobile
  variant is the new `tedi:table-of-contents-collapsible`. On items, `id-to` is
  now `item-id`, `selected` is removed, there is no anchor, and rows carry
  `data-toc-item-id`.
- **`top-nav-item`**: no `aria-haspopup`. **`top-nav-separator`**: the
  `separator` role is on the inner span.
- **`file-upload`**: `accept` renders a hint plus `aria-describedby`; the column
  class is `flex`; `max-size` is in bytes.
- **`multi-value-field`**: the clear button carries
  `tedi-multi-value-field__clear-button`.
- **Storybook**: the Checkbox and Radio card story ids are renamed; Collapse
  and EmptyState move to `TEDI-Ready/Content/`; FloatingButton and
  TableOfContents move to `TEDI-Ready/Components/…`; the multiselect stories
  are gone.

## What's implemented

The first phase ported the **template-only** components: those whose rendered
markup is a pure function of their inputs (no `ControlValueAccessor`, no CDK
Overlay positioning, no open/close state, no DOM event handling).

The second phase added the **form-value-binding** components — the ones whose
Angular implementation is a `ControlValueAccessor`. Livewire makes that binding
the framework's job rather than the component's: `wire:model` goes on the native
control, so `{{ $attributes }}` sits on the `<input>` / `<textarea>` / `<select>`
rather than on the wrapper (CONVENTIONS.md §6). The calendar and date/time
components came with it, as documented subsets wherever they need an overlay.

The third phase added the **stateful and overlay-anchored** components — the
ones Angular builds on CDK Overlay, CDK Dialog or an injectable service. They
run on this package's own Alpine layer instead (`tediOverlay`, `tediDropdown`,
`tediModal`, and per-component inline state), documented in CONVENTIONS.md §8
and §11.

Later passes added the components that exist only in Angular's `community/`
entry point (see
[From Angular's `community/` entry point](#from-angulars-community-entry-point)
below), `filter`, the `tedi/directives/`, and the components that exist only in
React. As of Angular 10.0.0-rc.21 that covers every directory under
`src/tedi/components/<group>/` (75), plus `filter` and the four directives:
**158 Blade components** once sub-components are counted. With 10 from
`community/` and 58 from React, that is **226** in total.

| Angular component | Blade tag |
|---|---|
| `base/icon` | `<tedi:icon>` |
| `base/text` | `<tedi:text>` |
| `buttons/button` | `<tedi:button>` |
| `buttons/button-group` | `<tedi:button-group>`, `<tedi:button-group-button>` |
| `buttons/card-button` | `<tedi:card-button>` |
| `buttons/closing-button` | `<tedi:closing-button>` |
| `buttons/collapse-button` | `<tedi:collapse-button>` |
| `buttons/info-button` | `<tedi:info-button>` |
| `content/accordion` | `<tedi:accordion>`, `<tedi:accordion-item>`, `<tedi:accordion-item-header>`, `<tedi:accordion-item-content>` |
| `content/card` | `<tedi:card>`, `<tedi:card-header>`, `<tedi:card-content>`, `<tedi:card-icon>`, `<tedi:card-row>` |
| `content/carousel` | `<tedi:carousel>` + `-header`, `-content`, `-slide`, `-indicators`, `-navigation`, `-footer` |
| `content/calendar` | `<tedi:calendar>`, `<tedi:calendar-header>`, `<tedi:calendar-day-grid>`, `<tedi:calendar-month-grid>`, `<tedi:calendar-year-grid>` |
| `content/collapse` | `<tedi:collapse>` |
| `content/empty-state` | `<tedi:empty-state>` |
| `content/label` | `<tedi:form.label>` ¹ |
| `content/list` | `<tedi:list>` |
| `content/table` | `<tedi:table>`, `<tedi:table-toolbar>`, `<tedi:table-header-button>`, `<tedi:table-columns-menu>` ⁵ |
| `content/text-group` | `<tedi:text-group>`, `<tedi:text-group-label>`, `<tedi:text-group-value>` |
| `filter/filter` | `<tedi:filter>`, `<tedi:filter-group>` |
| `form/checkbox` | `<tedi:checkbox>` |
| `form/checkbox-card` | `<tedi:checkbox-card>`, `<tedi:checkbox-card-group>` |
| `form/checkbox-group` | `<tedi:checkbox-group>` |
| `form/date-field` | `<tedi:date-field>`, `<tedi:date-input>` ⁴ |
| `form/date-picker` | `<tedi:date-picker>` + `-header`, `-calendar-grid`, `-month-grid`, `-year-grid` |
| `form/feedback-text` | `<tedi:feedback-text>` |
| `form/file-dropzone` | `<tedi:file-dropzone>` |
| `form/form-field` | `<tedi:form-field>` |
| `form/inline-edit` | `<tedi:inline-edit>` |
| `form/input-group` | `<tedi:input-group>` |
| `form/label-row` | `<tedi:label-row>` |
| `form/number-field` | `<tedi:number-field>` |
| `form/radio` | `<tedi:radio>` |
| `form/radio-card` | `<tedi:radio-card>`, `<tedi:radio-card-group>` |
| `form/radio-group` | `<tedi:radio-group>` |
| `form/rating` | `<tedi:rating>` |
| `form/search` | `<tedi:search>`, `<tedi:search-suggestion>`, `<tedi:search-footer-actions>` |
| `form/slider` | `<tedi:slider>` |
| `form/text-field` | `<tedi:text-field>` |
| `form/textarea` | `<tedi:textarea>` |
| `form/time-field` | `<tedi:time-field>` ⁴ |
| `form/time-picker` | `<tedi:time-picker>` |
| `form/toggle` | `<tedi:toggle>` |
| `helpers/attachment` | `<tedi:attachment>` |
| `helpers/grid` | `<tedi:row>`, `<tedi:col>` ² |
| `helpers/option-content` | `<tedi:option-content>`, `<tedi:option-content-label>`, `<tedi:option-content-meta>` |
| `helpers/separator` | `<tedi:separator>` |
| `helpers/timeline` | `<tedi:timeline>`, `<tedi:timeline-item>` |
| `layout/footer` | `<tedi:footer>` + `.body`, `.section`, `.side`, `.bottom`, `.list`, `.list-item` |
| `layout/header` | `<tedi:header>` + `.top`, `.bottom`, `.content`, `.logo`, `.login`, `.logout`, `.profile`, `.role`, `.search`, `.language`, `.actions`, `.toggle`, `.mobile-button` |
| `layout/sidenav` | `<tedi:sidenav>` + `.list`, `.header`, `.header-logo`, `.footer`, `.footer-collapsed`, `.item`, `.dropdown`, `.dropdown-item`, `.dropdown-list`, `.group-title`, `.toggle`, `.overlay` |
| `layout/skip-links` | `<tedi:skip-links>`, `<tedi:skip-link>` |
| `loader/progress-bar` | `<tedi:progress-bar>` |
| `loader/spinner` | `<tedi:spinner>` |
| `navigation/breadcrumbs` | `<tedi:breadcrumbs>` |
| `navigation/horizontal-stepper` | `<tedi:horizontal-stepper>`, `<tedi:horizontal-stepper-item>` |
| `navigation/link` | `<tedi:link>` |
| `navigation/pagination` | `<tedi:pagination>` |
| `navigation/tabs` | `<tedi:tabs>`, `<tedi:tabs.list>`, `<tedi:tabs.trigger>`, `<tedi:tabs.content>` |
| `notifications/alert` | `<tedi:alert>` |
| `notifications/toast` | `<tedi:toast>`, `<tedi:toast-container>` ³ |
| `overlay/dropdown` | `<tedi:dropdown>` + `-trigger`, `-content`, `-item` |
| `overlay/info-tooltip` | `<tedi:info-tooltip>` |
| `overlay/modal` | `<tedi:modal>`, `<tedi:modal-header>`, `<tedi:modal-content>`, `<tedi:modal-footer>` |
| `overlay/popover` | `<tedi:popover>`, `<tedi:popover-trigger>`, `<tedi:popover-content>` |
| `overlay/sheet` | `<tedi:sheet>`, `<tedi:sheet-group>`, `<tedi:sheet-trigger>`, `<tedi:sheet-content>`, `<tedi:sheet-header>`, `<tedi:sheet-body>`, `<tedi:sheet-footer>`, `<tedi:sheet-close>` (`<tedi:sheet-closer>` is a deprecated alias) |
| `overlay/tooltip` | `<tedi:tooltip>`, `<tedi:tooltip-trigger>`, `<tedi:tooltip-content>` |
| `tags/status-badge` | `<tedi:status-badge>` |
| `tags/status-indicator` | `<tedi:status-indicator>` |
| `tags/tag` | `<tedi:tag>` |

Angular's `src/tedi/directives/` tree sits beside `components/` rather than
inside it. All four port, as wrapper elements — Blade has no directives, so this
follows the `choicegroup` precedent (CONVENTIONS.md §12). The fourth, `print`,
is listed under [Promoted to Angular `tedi/`](#promoted-to-angular-tedi) below:

| Angular directive | Blade tag |
|---|---|
| `directives/hide-at` | `<tedi:hide-at>` |
| `directives/show-at` | `<tedi:show-at>` |
| `directives/vertical-spacing` | `<tedi:vertical-spacing>`, `<tedi:vertical-spacing-item>` |

¹ Kept under `form/` rather than flattened, because `label` is the most generic
name in the library and a future collision is likely. Angular has since moved
the component to `content/label`; the Blade tag stays `<tedi:form.label>`.
² Named after the CSS classes it emits (`.tedi-row` / `.tedi-col`) rather than
after the Angular directory.
³ Placement, the timer and announcements need `<tedi:toast-container>` and the
bundled `tediToastContainer` (see divergences).
⁴ Angular's `date-field-modal` and `time-picker-modal` are ported as part of
`<tedi:date-field>` and `<tedi:time-field>` (`modal`), and
`pagination-option-picker` as part of `<tedi:pagination>`.
⁵ The markup layer only — the TanStack table engine is not ported. Sorting,
filtering, selection and expansion state are the consumer's and are rendered
back in through `:columns` / `:rows` (see the divergences table above).

### Shipped as a documented subset

| Component | What you get | What's missing |
|---|---|---|
| `<tedi:select>` | Native `<select>` styled with `tedi-input` | Searchable / multi-select custom combobox (needs CDK Overlay) |
| `<tedi:ellipsis>` | CSS line-clamped truncation | Reveal-on-hover tooltip (needs `ResizeObserver` measurement) |
| `<tedi:scroll-fade>` | Static markup | Scroll-driven fade state |
| `<tedi:table>` | The full markup: toolbar, sortable headers, column filter popovers with their footer actions, control columns, expandable and clickable rows, column menu | The `@tanstack/angular-table` engine — sorting/filtering/selection/expansion state, virtualisation, drag reorder, column resizing, persistence — and the small-viewport filter sheet |
| `<tedi:calendar>`, `<tedi:calendar-header>`, `<tedi:date-picker-header>` | The month/year pickers as `<tedi:dropdown>` listboxes — selected and disabled options, keyboard, focus return — and, on `tedi:calendar`, a DOM event for every control: day / month / year selection, prev / next, the grid-mode labels and the drill-down | Moving or selecting on the client: Blade renders once, so the owner re-renders with the new state (see the Storybook's Livewire owners). Keyboard navigation inside the grids; the range hover preview |
| `<tedi:time-picker>` | All three variants' markup, `min-time` / `max-time` (disabled rows, slots and items; the parked wheel inside the bounds), and a `tedi-time-picker-select` event for every pick | The `--dropdown` host class, which TEDI ships no rule for; selecting by scrolling or with the keyboard; clamping a wheel pick into the bounds (the owner's) |
| `<tedi:date-field>`, `<tedi:time-field>` | Input, tags, trigger, and the panel under an `open` prop, placed by upstream's CDK position lists (flip, fallback, reposition on scroll, `date-field`'s `hideOnScroll`); both modal branches (`modal`, `draft`; `date-field`'s `calendar-full-width`); DOM events for open, close (icon, Escape, outside press), clear, tag removal, typing and picks, and upstream's focus moves | Holding the open state and the value on the client — the owner sets `open` / `value` from the events — and `fullscreen` (inert: upstream styles it only on the `ModalService` pane) |
| `<tedi:file-upload>` | The full markup and ARIA, a native `<input type="file">` that `wire:model` binds, the file list rendered from `:files` (`isValid`, `isLoading`), the restrictions hint, error / success / hint texts, the form-field context, and Alpine for the picker, label naming, announcements (polite, with the upload results — uploaded / failed — when a later render clears a file's `isLoading`) and the client-side selection pipeline: appending, `accept` / `max-size` / `validator` checks, duplicate skipping in a multiple field, `keep-rejected-files` and the rejection summary | The ControlValueAccessor (`rejectedFiles` error, touched / dirty) and the `fileRemove` / `filesChange` outputs; `keep-rejected-files` in a single-file field; `validator` as a function (it is a JS expression). The below-`md` switch is the explicit `stacked` prop |
| `<tedi:file-dropzone>` | The TEDI-Ready dropzone: the full markup and ARIA (a `role="button"` zone named by its label, instructions and `required` note), a native `<input type="file">` that `wire:model` binds, the file list rendered from `:files` (rejected first, `size` with `show-file-size`, `file-template` rows), error / success / hint texts, and Alpine for the picker, keyboard, drag and drop, label naming, announcements, focus after a removal, the upload results (uploaded / failed, when a later render clears a file's `isLoading`), `zone-class`, and the client-side selection pipeline: `duplicates` (`rename` is `skip` in a single-file zone), `accept` / `max-size` / `validator` checks, appending, the single-file trim, `keep-rejected-files` and the rejection summary | The ControlValueAccessor (`rejectedFiles` error, touched) and the `fileRemove` / `filesChange` outputs; `keep-rejected-files` in a single-file zone; `validator` as a function (it is a JS expression); a `file-template` for the rejected rows the client adds |
| `<tedi:community-file-dropzone>` | Deprecated. Full markup, a native `<input type="file">` that `wire:model` binds, drag-and-drop into that input, and the file list / states rendered from `:files`, `state`, `has-error`, `error` | Angular's client-side file pipeline: `FileService` (append/replace, duplicate renaming), the `ControlValueAccessor`, and the `validators` / `validateIndividually` async validation that wrote `uploadState` |
| `<tedi:multiselect>` | The full combobox: trigger, selected-value tags, clear button, and an anchored listbox panel with select-all and selectable groups | Per-option custom content, and pointing the panel's width at an arbitrary element (`dropdownWidthRef`) — it is the trigger's width or `auto` |
| `<tedi:text-editor>` | The Quill 2 editor with upstream's toolbar, labels, Tab handling, states and ARIA, custom `modules`, the value as Quill HTML through `wire:model` / `x-model`, and the live character counter in a form field | The `ControlValueAccessor` (touched / dirty, `reset()`, `focus()`, reactive-forms validity); Quill handlers or binding functions in `modules`; automatic feedback-text ids in `aria-describedby` |
| `<tedi:sheet>` | Open/close, backdrop and Escape dismissal, focus (`cdkFocusInitial`, Tab cycling, return), scroll lock, collapse, drag and snap points (`snapPointChange` as `tedi-sheet:snap-point-change`), the header and footer layouts, the visually hidden dismiss buttons, multi-sheet navigation in a `<tedi:sheet-group>` (arrows, position, docked layouts, the trigger's `toggle`) | The CDK overlay (the sheet is rendered in place, fixed); detaching while closed (always behaves as `keepMounted`); the breakpoint form of `radius`; the `openChange` / `collapsedChange` outputs (use the Alpine `open` / `collapsed`). Header and footer projection is by named slot (`start`, `end`, `actions`, `content`) and by the `tedi-sheet-footer-end` attribute; the trigger is a wrapper whose first child gets the ARIA; a group's header layouts are rearranged client-side, so a Livewire morph of an open grouped header resets it to the plain layout until the group next changes |
| `<tedi:table-card>` | Every input of the card and its parts: both layouts, alignment, columns and `col-span`, label size and width, padding, row gap; the header (title, subtitle, heading level, title modifiers, end slot), selection with the title as the checkbox label, collapse (Alpine, with upstream's click guard), groups with their own layout and actions, the summary and the footer. `<tedi:table-card-stack>` joins direct child cards into one outlined block (Angular 11). React's `rows`, `summary` array, `default-open` and `default-selected` still work, deprecated | Breakpoint props (`[md]="{ columns: 2 }"`); `open` / `selected` set only the initial state (no two-way binding); the dev-mode warning for an unnamed collapsible card. The parts read the card's layout through `@aware`, so a part also finds a `padding` / `columns` / `label-size` written on an unrelated outer component when the card does not set one (an outer `<tedi:card :padding="0">`) — set it on the table card then; and inside another Blade component's own view, that component's same-named data wins even over the card's. `tedi-table-card-rows--vertical` is dropped (no rule) |
| `<tedi:date-time-field>` | Every layout of Angular 11's component: single side-by-side, range stacked (one or two months) or behind start / end tabs (`range-time-layout="button-group"`, with the empty state until both dates are picked), the multi-step date and time steps, and the modal (side by side or stepped, Next / Back / Confirm, a breakpoint `modal` resolved in the browser); the wheel (bordered in range, the end's `min-time` on a shared day) or the slot grid (`button` / `radio`, `slot-columns`); range end summaries and labels with `--:--` for a time still to pick; the day constraints; the panel placed by `tediFieldOverlay` (end-aligned, flip, push, height bounded by the room around the field); focus moved into each new step; DOM events for every intent (see the component's header) | Controlled: `value`, `draft`, `borrowed-dates`, `open`, `step`, `active-range-end`, the calendar's month / view / year page are props the owner sets from the events, and upstream's draft handling (date-time-field.util.ts) is the owner's — Storybook's `date-time-field-state` is a complete PHP port. The native pickers (`use-native-picker`, `use-native-time-picker`, Angular's default native time input below `md`), breakpoint values of `layout` / `number-of-months`, `localeCode` / `formatDate`, JS-callable matchers, `fullscreen`, focus trapping and the live-region announcements are not ported |
| `<tedi:top-nav>` | The whole desktop bar: items (link, button and submenu branches, `icon-left` / `icon-right`, `start` / `end` slots, new-tab note), separator, both submenu fits, both text sizes, and `tediTopNav`: opening the selected submenu, dismissal (outside press, Escape, bar links, subitems), the Tab order through a full-width submenu, closing a content-width submenu on focus out and keeping it in the viewport | The mobile menu below `mobileBreakpoint`, which Angular builds from its items as a `nav[tedi-sidenav]` on the restructured Angular 11 sidenav — pair `<tedi:sidenav>` with `<tedi:hide-at>` / `<tedi:show-at>` instead. A full-width submenu's groups are written in the nav's `submenu` slot (`<tedi:top-nav-submenu for="…">`), not in the item; `route` and the `clicked` outputs |
| `<tedi:table-of-contents>`, `<tedi:table-of-contents-collapsible>` | Every input, both variants, sticky geometry, numbering, the active trail, `scroll-active-into-view`, the bottom bar + `<tedi:sheet>` with its swipe-to-open and grow-from-the-bar animation, link close and `hide-on-scroll` | The CDK overlay container (the sheet is rendered in place, fixed) |

### From Angular's `community/` entry point

Angular ships a second entry point, `@tedi-design-system/angular/community`, next
to `tedi/`. Its components are built the same way — `ViewEncapsulation.None`,
global BEM classes — so they port under the same rules; CONVENTIONS.md §12
covers what differs (group mapping and the `Community/…` Storybook prefix).

The six components that exist **only** there are ported:

| Angular component | Blade tag |
|---|---|
| `community/form/choicegroup` | `<tedi:choicegroup>` ⁶ |
| `community/form/file-dropzone` | `<tedi:community-file-dropzone>` ⁷ ¹⁰ |
| `community/form/select/multiselect` | `<tedi:multiselect>` ⁷ ⁸ |
| `community/navigation/vertical-stepper` | `<tedi:vertical-stepper>`, `<tedi:vertical-stepper-item>` |
| `community/helpers/process-timeline` | `<tedi:process-timeline>`, `<tedi:process-timeline-item>`, `<tedi:process-timeline-title>`, `<tedi:process-timeline-description>` |
| `community/text-editor` | `<tedi:text-editor>` ⁷ ¹² |

⁶ Angular is an attribute directive with no template; Blade has no directives,
so it ports as a wrapper element carrying the same four host classes. It is the
community predecessor of `tedi/`'s `<tedi:radio-card>` / `<tedi:checkbox-card>`,
which is what TEDI-Ready ships — prefer those in new code.
⁷ Documented subsets — see the table above.
¹⁰ Deprecated upstream in favour of the TEDI-Ready dropzone, which took over
`<tedi:file-dropzone>` in the Angular 10.0.0 sync; this one moved to
`<tedi:community-file-dropzone>` (see "Upgrading").
⁸ Deprecated upstream in favour of TEDI-Ready Select with `multiple`, but
`tedi/`'s `select` is ported here as a native-`<select>` subset, so a
tag-rendering multi-select combobox still has no other home in this package. It was buildable only once §11's anchoring engine existed — the
"needs CDK Overlay" rationale in CONVENTIONS.md §7 item 4 is stale for anything
that just needs a positioned panel.
¹² Quill 2 ships as its own on-demand files, `dist/tedi-text-editor.js` and
`.css`, never inside `dist/tedi.js` — the counterpart of Angular's separate
entry point, which keeps `ngx-quill` / `quill` out of apps that do not use it.
See [The text editor's extra assets](#the-text-editors-extra-assets).

Everything else in `community/` duplicates a `tedi/` component under an older
name (`accordion`, `card`, `checkbox`, `radio`, `select`, `modal`, `dropdown`,
`dropdown-item`, `tabs`, `tag`, `status-badge`, `breadcrumbs`, `pagination`,
`progress-bar`, `search`, `textarea`, `form-field`, `input-group`) or, since
Angular 9, a component `tedi/` now ships itself (`floating-button`,
`table-of-contents`), and is covered by the `tedi/` port. Two community-only
components are still **not ported**: `input` (superseded by
`<tedi:text-field>`) and `table-styles` (a styling wrapper superseded by
`<tedi:table>`).

### Promoted to Angular `tedi/`

These components used to come from Angular's `community/` entry point or from
React. Angular 9 ships them in `tedi/` (`form/file-upload` and `content/table-card`: Angular 10; `form/date-time-field` and `layout/top-nav`: Angular 11), so they are now ported from there, and
each changed API in the process (see
[Breaking changes in this sync](#breaking-changes-in-this-sync)):

| Angular component | Blade tag | Was from |
|---|---|---|
| `buttons/floating-button` | `<tedi:floating-button>` | `community/` |
| `navigation/table-of-contents` | `<tedi:table-of-contents>`, `<tedi:table-of-contents-item>`, `<tedi:table-of-contents-collapsible>` ⁷ | `community/` |
| `loader/skeleton` | `<tedi:skeleton>`, `<tedi:skeleton-block>` | React |
| `content/heading-with-icon` | `<tedi:heading-with-icon>` | React |
| `content/truncate` | `<tedi:truncate>` | React |
| `directives/print` | `<tedi:print>` ⁹ | React |
| `form/file-upload` | `<tedi:file-upload>` | React |
| `content/table-card` | `<tedi:table-card>`, `<tedi:table-card-row>`, `<tedi:table-card-group>`, `<tedi:table-card-summary>`, `<tedi:table-card-actions>`, `<tedi:table-card-stack>` ⁷ ¹¹ | React |
| `form/date-time-field` | `<tedi:date-time-field>`, `<tedi:date-time-field-range-switch>` ⁷ | React |
| `layout/top-nav` | `<tedi:top-nav>`, `<tedi:top-nav-item>`, `<tedi:top-nav-submenu>`, `<tedi:top-nav-group>`, `<tedi:top-nav-subitem>`, `<tedi:top-nav-separator>` ⁷ | React |

⁹ Emits core's own print utilities (`no-print`, `show-print`, `break-before-*`,
`break-after-*`, `break-inside-*`), which are not `tedi-`-prefixed. That is
core's naming.
¹¹ Angular projects the rows, groups, summary, footer and end slot by selector.
A Blade slot cannot be split by element, so each is a slot of its own: rows in
the default slot, then `groups`, `summary`, `actions` (the footer's buttons) and
`end-slot`. The React port's `<tedi:text-group-list>` is gone with it, and so is
the scoped React text-group stylesheet it needed (CONVENTIONS.md §13.7).

### From the React package

`@tedi-design-system/react` is a **third, additive source**. The rule that kept
it out — CSS Modules hashing its class names — turns out to hold for the built
dist and not for the source: `section.module.scss` declares a literal
`.tedi-section`, and the TSX looks it up by that name. So a `*.module.scss`
vendors into `resources/scss/` exactly like an Angular `*.component.scss`, and
everything in CONVENTIONS.md §§2–11 applies unchanged. §13 covers the eight things
that differ, of which the important one is the new feasibility gate: because
these styles were never part of the Angular build, **every `var(--…)` they use
has to be checked against the installed `@tedi-design-system/core`** before the
component can be ported at all.

Thirty-four React-only components are ported:

| React component | Blade tag |
|---|---|
| `content/section` | `<tedi:section>` |
| `misc/stretch-content` | `<tedi:stretch-content>` |
| `misc/affix` | `<tedi:affix>` ⁸ |
| `misc/scroll-visibility` | `<tedi:scroll-visibility>` |
| `navigation/hash-trigger` | `<tedi:hash-trigger>` |
| `form/multi-value-field` | `<tedi:multi-value-field>` ⁸ ¹⁰ |
| `navigation/card-stepper` | `<tedi:card-stepper>` ⁸ |
| `community/dock-panel` | `<tedi:dock-panel>`, `<tedi:dock-panel-layout>` ⁸ |
| `community/map-components/resizer` | `<tedi:resizer>` ⁸ |
| `community/map-components/split-pane` | `<tedi:split-pane>` ⁸ |
| `community/card/card-notification` | `<tedi:community-card-notification>` ⁸ |
| `community/vertical-progress` | `<tedi:vertical-progress>`, `<tedi:vertical-progress-item>` ⁸ |
| `community/form/category-search` | `<tedi:category-search>`, `<tedi:category-search-category>` ⁸ |
| `community/map-components/map-button` | `<tedi:map-button>` ⁸ |
| `community/map-components/button-group` | `<tedi:map-button-group>` ⁸ |
| `community/map-components/map-dropdown` | `<tedi:map-dropdown>` ⁸ ¹⁰ |
| `community/map-components/map-select` | `<tedi:map-select>` ⁸ ¹⁰ |
| `community/map-components/edit-actions` | `<tedi:map-edit-actions>` ¹⁰ |
| `community/map-components/map-info` | `<tedi:map-info>` ⁸ |
| `community/map-components/map-accordion` | `<tedi:map-accordion>`, `<tedi:map-accordion-item>`, `<tedi:map-accordion-item-header>`, `<tedi:map-accordion-item-content>` ⁸ |
| `community/map-components/left-panel` | `<tedi:map-left-panel>` ⁸ |
| `community/map-components/right-panel` | `<tedi:map-right-panel>` ⁸ |
| `community/map-components/sheet` | `<tedi:map-sheet>` ⁸ (deprecated upstream) |
| `community/map-components/legend` | `<tedi:map-legend>` |
| `community/map-components/map-layer` | `<tedi:map-layer>` ⁸ |
| `community/map-components/base-map-selection` | `<tedi:base-map-selection>`, `<tedi:base-map-selection-option>` ⁸ |
| `community/map-components/map-preview` | `<tedi:map-preview>` ⁸ |
| `community/map-components/carousel` | `<tedi:map-carousel>`, `<tedi:map-carousel-item>` ⁸ (deprecated upstream) |
| `community/map-components/comparison` | `<tedi:map-comparison>` ⁸ |
| `community/map-components/scale-bar` | `<tedi:map-scale-bar>` ⁸ |
| `community/map-components/timeline` | `<tedi:map-timeline>` ⁸ |
| `community/map-components/color-and-icon-picker` | `<tedi:map-color-and-icon-picker>` ⁸ |
| `community/map-components/directions` | `<tedi:map-directions>`, `<tedi:map-directions-item>` ⁸ |

⁸ Documented subsets — see the table below.
¹⁰ React ships no stories for it, so it has no Storybook entry — Blast derives
components from story directories, and writing stories upstream does not have
would be inventing documentation.

Two React-only components in `tedi/` are **not** ported. `buttons/button-content`
is an internal primitive with no standalone export. `layout/mobile-nav` is
deprecated upstream; it reuses `tedi-sidenav--mobile` and adds only
`tedi-mobile-nav-toggle`, whose job `<tedi:sidenav.toggle>` already does.
(React's `misc/option-content` now has an Angular counterpart,
`helpers/option-content`, which is what `<tedi:option-content>` ports.)

React's `community/` tree is ported on request, component by component, under
the same token gate (CONVENTIONS.md §13). `dock-panel`, `vertical-progress`,
`form/category-search` and all twenty-two `map-components` (`resizer`,
`split-pane`, `map-button`, `button-group`, `map-dropdown`, `map-select`,
`edit-actions`, `map-info`, `map-accordion`, `left-panel`, `right-panel`,
`sheet`, `legend`, `map-layer`, `base-map-selection`, `map-preview`,
`carousel`, `comparison`, `scale-bar`, `timeline`, `color-and-icon-picker`,
`directions`) are ported from it, so every React community map component is
ported, and so is
`card/card-notification`, as `<tedi:community-card-notification>`: deprecated
upstream in favour of the TEDI-Ready `Card.Notification`, so it takes the
`community-` prefix (CONVENTIONS.md §12.1) and leaves `card-notification` free.
The rest of React's community `card` duplicates `<tedi:card>` and is not ported. React 22 removed
the community Card stories (#1274), so the component has no story here either
(CONVENTIONS.md §13.4). Community story titles stay
`Community/…` verbatim, as Angular's community stories do.

**Map components.** These are React's map-UI chrome (no map engine). Their tags
follow one scheme (CONVENTIONS.md §13.8): `map-` + the React directory name,
unless that name already contains `map` — so `map-button`, `base-map-selection`
and `map-preview` keep theirs, while `button-group` is `<tedi:map-button-group>`
(the TEDI-Ready `<tedi:button-group>` exists), `edit-actions` is
`<tedi:map-edit-actions>`, and `left-panel`, `right-panel`, `sheet` and
`legend` are `<tedi:map-left-panel>`, `<tedi:map-right-panel>`,
`<tedi:map-sheet>` and `<tedi:map-legend>`, and `carousel`, `comparison`,
`scale-bar` and `timeline` are `<tedi:map-carousel>`, `<tedi:map-comparison>`,
`<tedi:map-scale-bar>` and `<tedi:map-timeline>` (the TEDI-Ready carousel and
timeline exist), and `color-and-icon-picker` and `directions` are
`<tedi:map-color-and-icon-picker>` and `<tedi:map-directions>`. `resizer` and `split-pane` predate the scheme and keep
their tags. Their SCSS is vendored under `resources/scss/components/map-components/<React directory>/`.

The map stylesheets read tokens core 6.14 does not ship (`--button-primary-*`,
`--button-map-info-*`, `--drag-indicator-*`, `--sidepanel-*`, `--timeline-*`, …).
Until it does, `resources/scss/_map-component-tokens.scss` defines, with React's
values, every token that any of the twenty-two reads, that React's
`_map-component.variables.scss` defines and that core does not — and nothing
else. React's own file is not loaded, because it also redefines tokens core
owns (`--drag-indicator-light`, the `--sheet-*` tokens the Angular sheet reads).
Despite the name, `--button-primary-*` is not core's: core's buttons read
`--button-main-*`, so the map palette restyles no other button.

The vertical progress draws each step's status circle with React's community
`Tag`, which is not ported (it duplicates `<tedi:tag>`). Its stylesheet is
vendored verbatim and loaded only under the item's
`data-tedi-vertical-progress-item` attribute, because its class names (`.tag`,
`.tag--color-positive`, …) are unprefixed and would otherwise style every
`.tag` on the page.

| Component | What you get | What's missing |
|---|---|---|
| `<tedi:affix>` | Both positions, the full offset scale, and `position: sticky` written inline | `react-sticky-box`'s container measurement, and the `relative` prop that adds the rendered header height to the offset |
| `<tedi:multi-value-field>` | Tags, overflow counter, clear control, icon trigger, and the JSON hidden input | The ResizeObserver that measures how many tags fit — pass `:visible-count` |
| `<tedi:card-stepper>` | The card, counter, progress, navigation and the step list (in `<tedi:sheet>`) | The `CardStepper.Step` children API (pass `:steps`); uncontrolled navigation — the active step is server state, changes arrive as `tedi:step-change` |
| `<tedi:dock-panel>` | Docked panel, layout, collapse/restore, close, short title, dimensions (`max-width` / `max-height` included), resizing (`resizable`, `min-width` / `min-height`, the 8–92% default limits, clamping on workspace resize), the mobile Sheet presentation with content preserved, `minimize-counter`, and the three callbacks as `tedi:collapsed-change` / `tedi:close` / `tedi:presentation-change` DOM events | With `resizable`, the consumer's `style` stays on the panel (upstream moves `zIndex` / `--dock-panel-gap|rail-size|layer` to the resize layout), and without JS a resizable panel stays in its measurement state. Renders sibling elements rather than one root (upstream returns a fragment and its layout CSS selects the parts as direct children); the sheet is not portalled to `body`; `defaultCollapsed` is folded into the server-rendered `collapsed`; `labels` is a required array, as upstream |
| `<tedi:resizer>` | Drag to resize width or height between limits, indicator and handle styles | Mouse only, as upstream; no events (upstream has no callbacks). Icons are `<span>`s with `tedi:icon`'s classes (the vendored CSS targets `> span`) |
| `<tedi:community-card-notification>` | The block and its alert: `padding` (own, else the card's, else 1, written inline as the `--card-content-padding-*` properties the stylesheet reads), every `<tedi:alert>` prop and the `action` slot | The wrapper's community-card classes (`card__content`, the background class) and `data-name` / `data-padding`: the community card stylesheet is not ported. The vendored `[data-name='card-header'] + …` rule never matches Angular's header, which draws no bottom border anyway. The alert's inner markup is Angular's, so a close button sits by the alert's padding, not the card's. The card does not round corners around the wrapper: keep a header or content block on each side of it |
| `<tedi:split-pane>` | Two panes, drag/touch/keyboard divider, ratio limits, highlighted side, close button; `onRatioChange` / `onClose` as `tedi:ratio-change` / `tedi:close` | The close button is an icon-only `tedi:button` named by `aria-label`; `initial-ratio` is initial-only |
| `<tedi:vertical-progress>` | The stacked steps; every item state, the status circle, the title (string or slot), content in any state, `isToggable`, and `onItemOpen` as a bubbling `tedi:item-open` event (`detail.index`) from the edit button, or `edit-attributes` for `wire:click`. Which step is open is application state, as upstream | The `lg` padding: upstream pads the card 1.5rem and the content 2rem 2.5rem 0 from the lg breakpoint, and the port keeps the base 0.75rem and 1rem 0 0 at every width (breakpoint props, divergence 1). The card, grid and button are this package's `tedi:card`, flex utilities and an underline-free `tedi:link`, so the edit button's focus ring is the link's square one rather than React's rounded one. The event and its `x-on` listener need Alpine and an Alpine scope (a Livewire component or `x-data`) |
| `<tedi:category-search>` | Text and filter categories, live text search with `minQueryLength`, filter forms with Clear / Search / Close, saved drafts and results per category, Filters-edited notice, counts, empty / loading / error states, `validateFilters` (sync and async) and `validationMessage`, `searchOnOpen`, controlled `categoryId` / `open`, `minimizeCounter`, `focusOnOpen`, the desktop panel (positioned like floating-ui's `bottom-start` + `shift` + `size`, `maxPanelHeight` / `panelBoundary`), the mobile modal with both openers, `labels`, and every size | React's callbacks become slots (`filters`, `validation`, `results`) and DOM events (`tedi:search` / `tedi:validate-filters` with a `respond()` callback, `tedi:category-change`, `tedi:open-change`); controlled state is the root's `data-category-id` / `data-open`; `panelBoundary` is a CSS selector; the menu and panel are not portalled (an earlier overlay may need a stacking context, CONVENTIONS.md §11); the mobile modal is `tedi:modal`'s left position at `100vw`, which focuses the dialog rather than its close button and always restores focus; link actions are `tedi:link`s, so a wrapped action row is a few pixels shorter; labels are upstream's English defaults (upstream has no translations), localised through `labels` |
| `<tedi:map-button>` | Both sizes, icon and icon size, label or `hide-label` (with the right-hand tooltip), selected, active, hovered, underline, loading, disabled, the dropdown indicator, and `dropdown-items` (a map dropdown placed right-start, selected while open) | The tooltip is `tedi:tooltip` (Angular's, with its shadow and gap) and wraps the button in `<tedi-tooltip>`, so a `hide-label` button in a `tedi:map-button-group` does not get the strip's corners and dividers. The loading spinner is a decorative `tedi:spinner` at size 18 (16 in the small button); the loading button is described by a visually hidden "Loading". React's assertive announcement when the focused button switches into loading is not ported. Upstream leaves a dropdown button selected after an item click closes the list; here the selected look follows the open state |
| `<tedi:map-button-group>` | Horizontal / vertical strip, stretch, prefix / suffix (and their classes), `aria-label`; `onSelectionChange` as `tedi:selection-change` (`detail.id`) | A class component. Every `tedi:map-button` in its slot becomes an item, not only direct children. The group root sits in a `display: contents` wrapper carrying `data-tedi-map-button-group`, the scope of React's button-group module, which also styles the Angular group's `.tedi-button-group` |
| `<tedi:map-dropdown>` | Trigger slot, `items` (React's `MapDropdownItem` keys plus `attributes`) or custom content, placement, row / column layout, same width, close on item click; floating-ui's list navigation, outside-press and Tab dismissal (Escape does not close, as upstream); `onItemClick` / `onOpenChange` as `tedi:item-click` / `tedi:open-change` | `isOpen` is initial-only, `focusManager` is not ported. The reference props are written into the trigger's opening tag, and the root is a `display: contents` `<span>`. Enter on an item activates it once and closes the list (upstream runs it twice and stays open). `tedi:open-change` also fires when an item click closes the list |
| `<tedi:map-select>` | `<tedi:select>` with React's control override class | The port's select is native, so `tedi-map-select__single-value` has no element |
| `<tedi:map-info>` | The box, and with a `popover` slot the toggle, chevron and open state, focus moved into the popover and back | The `popover` slot's attributes go to `tedi:popover-content` (upstream spreads `PopoverContentProps`); the wrapper sits inside `<tedi-popover>` |
| `<tedi:map-accordion>` (+ `-item`, `-item-header`, `-item-content`) | Primary / secondary headers, separator, disabled items, the toggle button (or custom `open-icon` / `close-icon`), `dropdown-content` (a `tedi:map-dropdown`), the `actions` and `close` slots, the 300ms height animation, expander mode with the "<title> (n)" bar, hash matching; `onToggleItem` as `tedi:toggle-item` | `default-open-item` seeds the state; `x-model` on the tag stands in for the controlled `openItem`. `renderCloseButton(id)` is each header's `close` slot, which must wire its own `toggle(id)`. While collapsed the items are hidden rather than unmounted. The print branch (`usePrint`) and `selected` (unused upstream) are not ported |
| `<tedi:map-left-panel>` | Brand header with `icon` slot and white close button, `header` / default / `footer` slots, drag-resizable or fixed width, the reopen tab, focus moved to it on close; `onOpenChange` as `tedi:open-change` | `defaultOpen` / `open` are the initial `open`, `x-model` on the tag binds it. The hidden part is `display: none` rather than unmounted, so a reopened panel keeps its width and content state. React's `ClosingButton color="white"` rule is restated for Angular's closing button, whose 1px alpha-01 border survives |
| `<tedi:map-right-panel>` | `items` (`title` / `content` strings or Htmlable), open items, toggle and close buttons, single / multi look, the expander; `onCloseItem` as `tedi:close-item` | `renderCloseButton` is not ported. Closed items are removed client-side and return on a server re-render |
| `<tedi:map-sheet>` | Bottom / top sheet, overlay, title, `actions` / `footer` slots, active-actions look, peek mode with click and drag-to-open; `onClose` as `tedi:close` | Deprecated upstream (use `<tedi:sheet>`). Controlled `open` is `x-model` on the tag; `hasActiveActions` seeds the scope's `activeActions`. A touch drag works (upstream reads `clientY` off the TouchEvent and never moves). React's module loads scoped under `data-tedi-map-sheet` (it styles `.tedi-sheet`, which the Angular sheet owns); upstream's literal `undefined` classes are not emitted |
| `<tedi:map-layer>` | Checkbox / select / label items nested through `children`, "select all" with its indeterminate state, unchecking clearing the direct children, the hover actions; a `tedi:layers-change` event (upstream has none) | Checkboxes are `tedi:checkbox` in a `tedi:form.label`, the select is the native `tedi:map-select` (full row width), and the link-style action buttons are icon-only `tedi:link`s (24px rows, React's are 29px). A `label` item's children render once (upstream renders them twice, with duplicate ids) |
| `<tedi:base-map-selection>` (+ `-option`) | The thumbnail trigger (stacked with `multiple`) and, below `md`, the map-button trigger, selected while open; the `top-start` popover of options (all three option looks, selected / multiple / disabled, the info / error tooltip icon, the hover tooltip with the title); the transparency slider and number field kept in step and clamped; focus to the first option on open; `onTransparencyChange` as `tedi:transparency-change` | Both triggers are rendered and one is shown (upstream swaps them off a JS breakpoint), inside a `<span>` the popover anchors to; the `id` sits on the thumbnail trigger only. `transparency` is initial-only, `x-model` on the tag makes it controlled. `onSelect` is the consumer's click handler on the option; `selected` is a prop. The tooltip, slider, input group and field are the Angular ones, and the option's tooltip adds `<tedi-tooltip>` elements around the button. Escape closes the popover (in upstream's Storybook an option's open tooltip takes the first Escape) |
| `<tedi:map-preview>` | The 200×150 preview card, its small corner map button with the `south_east` / `north_west` icon and Close / Open name; `isOpen` + `onToggle` as `x-model` on the tag + `tedi:toggle`; `renderClosedState` / `renderOpenState` as the `closed` / `controls` slots | While closed the content is hidden, not unmounted. The `controls` slot sits in a wrapper whose `display` is bound. The map button is `tedi:map-button`, so its hover tooltip wraps it in `<tedi-tooltip>` |
| `<tedi:map-carousel>` (+ `-item`) | The bounded row of `item-count-shown` items and the two floating arrow buttons, disabled at the ends | Deprecated upstream (use `<tedi:carousel>`). Each child goes in a `tedi:map-carousel-item`, which upstream adds itself. The arrows are the Angular `tedi:floating-button`, named by `aria-label`. No keyboard or swipe, as upstream |
| `<tedi:map-comparison>` | The two layers, `primary` outline, `width` / `height` / `position`, the divider following a press and a mouse or touch drag, the horizontal divider below `md`; `onClose` as `closable` + `tedi:close` | No keyboard handling and no ARIA role on the divider, as upstream. The layers are the `left` / `right` slots. The close button is an icon-only `tedi:button` named by `aria-label`, its icon passed at React's 18px |
| `<tedi:map-scale-bar>` | The scale line and label from `zoom-level`, with upstream's formula, server-side | The ratio's thousands separator is a comma (upstream uses the browser's locale) |
| `<tedi:map-timeline>` | The clock with its popover (`popover` slot), the ticks with every tenth labelled, horizontal and vertical, the needle with click-to-place and head drag | The ticks and needle are placed in percentages of the bar, server-side (upstream measures the bar and writes pixels; same result). Dates are `Carbon::parse()` strings in the app's timezone, labelled in upstream's fixed `et-EE` format. No keyboard, touch, play or step handling, and the clock never follows the needle, as upstream; a vertical click is mirrored about the bar's middle, as upstream. React's module loads scoped under `data-tedi-map-timeline` (it styles `.tedi-timeline`, which the Angular timeline owns) |
| `<tedi:map-color-and-icon-picker>` | Colour swatches or icons, the `none` swatch, row / column layout, `show-labels` (icon and label rows), `show-inline` (a row of buttons, no dropdown), the label with its asterisk and the hidden input; the list is `<tedi:map-dropdown>`, so its keyboard and dismissal rules apply; `selectedValue` + `onSelect` as `selected-value` (initial) + `x-model` / `wire:model` on the tag + `tedi:select` | The trigger gets an `id` (the `name` by default), so the label's `for` names it; inline, the label gets `<id>-label` and the listbox's `aria-labelledby` names it (upstream's `for` and `aria-labelledby` name no element). `aria-expanded` follows the open state (upstream's trigger hard-codes `false`). The option buttons carry `aria-selected` and, as swatches, an `aria-label` (upstream's swatches have no name). Enter chooses and closes, as Space does (the map dropdown's divergence). `className` is not ported (upstream never applies it); the root is a `display: contents` div. Icons carry `data-name="icon"`, which the module's colour rules select |
| `<tedi:map-directions>` (+ `-item`) | The route line and stop markers, each item's drag handle and remove button (shown on hover), the swap button while there are exactly two items; dnd-kit's behaviour without dnd-kit: pointer drag with the dragged item's shadow, the other items' 200ms shift and the drop indicator, Escape to cancel; dnd-kit's hidden instructions and assertive live-region announcements (English, as upstream); `onChange` as `tedi:change` (`detail.ids`, on every reorder, removal and swap) | Keyboard sorting works: Space or Enter picks the focused handle's item up, ArrowUp / ArrowDown move it, Space or Enter drops it, Escape cancels. Upstream describes these keys to screen readers but registers only the PointerSensor, so its keys do nothing. The handle and the remove button also show while they have keyboard focus (upstream's stay invisible). The list is reordered in the DOM at once: store `ids` and re-render in that order, with `wire:key` on each item; focus returns to the moved handle if a Livewire morph takes it. Removing an item moves focus to its neighbour's handle. No drop animation. The swap button's label is the `swap-label` prop (upstream hard-codes "Vaheta asukohad"). The handle icon restates React's 12px-on-24px disc inline. React's module loads scoped under `data-tedi-map-directions`, so its `:root` block, which sets core's `--stepper-*` tokens, is dead; the one differing value (`--stepper-item-vertical-line`, #d2d3d8) is restated inside the directions for the light theme |

### Not ported

Every Angular 10.0.0 TEDI-Ready component is ported. What remains are the
documented subsets above plus three places
where a primitive has not been wired up yet:

| Component | Would gain |
|---|---|
| `date-field`, `time-field` | `fullscreen`, once upstream styles the standalone modal fullscreen. Angular 11.0.0 has the rules only on the `ModalService` pane (`.tedi-modal-dialog--fullscreen` / `--fullscreen-<bp>`), whose structure (`cdk-dialog-container` > `.tedi-modal`) the standalone `.tedi-modal` > `.tedi-modal__dialog` does not have |

## Storybook

The components are documented in a real Storybook, via
[area17/blast](https://github.com/area17/blast). It lives in `storybook/` — a
small Laravel app that installs this package through a Composer path repository,
which is the topology Blast is built for.

```bash
npm install && npm run build        # build dist/tedi.css, which the stories render against

cd storybook
composer install
cp .env.example .env && php artisan key:generate
composer start                      # serves the app + launches Storybook
```

Then open <http://localhost:6006>. The first run installs Storybook's npm
dependencies inside `vendor/area17/blast`, so it takes a few minutes; later runs
start immediately.

`composer start` runs `start.sh`, which does three things: publishes `dist/` to
`storybook/public/vendor/tedi`, serves the host app on the `APP_URL` from `.env`,
and runs `php artisan blast:launch`. Both processes are needed — Storybook Server
renders each story by making an HTTP request back to the Laravel app.

Some stories mount real Livewire components from
`storybook/resources/views/livewire/`: `FileUpload` (Controlled clearing, With
reactive forms), `FileDropzone` (Controlled clearing, With reactive forms), `Directions` (Default,
With Initial Items, Empty), `CategorySearch` (Live Data (Estonian registers)),
`VerticalProgress`, and every `DateField`, `TimeField`, `TimePicker`,
`Calendar`, `DateTimeField` and `DatePicker` story.
The date and time stories' owners (`date-field-state`, `time-field-state`,
`time-picker-state`, `calendar-state`, `date-time-field-state`,
`date-picker-state`) hold what upstream keeps in signals — the open state, the
value, the month, grid and year page, the modal draft — and apply the
components' DOM events, so the pickers open, pick, navigate and close as
upstream's do. Blast registers
its `/storybook_preview` routes outside the `web` middleware group, so
`storybook/bootstrap/app.php` adds `web` to them; without that, a story page has
no session and every Livewire request answers 419. That covers the deployed
build, where `storybook-static` is served by the same app. Under the local
`:6006` dev server the preview runs on Storybook's origin, so Livewire's
update request to `APP_URL` is cross-origin, carries no session cookie and
still fails; open the story's `/storybook_preview/…` URL directly to try the
round trip locally.

### Structure

The sidebar mirrors the Angular Storybook one-for-one: the directory a story
lives in *is* its Storybook title, so
`storybook/resources/views/stories/TEDI-Ready/Components/Buttons/Button/full-width.blade.php`
becomes the story *Full Width* under *TEDI-Ready/Components/Buttons/Button* —
the same title the Angular `button.stories.ts` declares. Each Angular story
export is one Blade file. `storybook/CONTRACT.md` documents the authoring rules.

### Package-specific stories

The one-for-one rule has one known exception: a story that exists here but
upstream does not. Each one has Blast's `example` status (not `stable` or
`subset`). Its `.md` says it is a package-specific example, and it is listed
below.

| Story | Why it exists |
|---|---|
| `Community/Form/CategorySearch` · Live Data (Estonian registers) (`community-form-categorysearch--live-data-estonian-registers`) | Shows `tedi:category-search` against real data over a Livewire round trip, which upstream's in-memory examples cannot. The Address category calls Maa- ja Ruumiamet's [In-ADS gazetteer](https://inaadress.maaamet.ee/inaadress/gazetteer) and the Company category [Äriregister's autocomplete](https://ariregister.rik.ee/est/api/autocomplete) **live**, including from the deployed Storybook. Both are public and need no key. |

The live story calls the registers server-side, from
`storybook/resources/views/livewire/category-search-live-data.blade.php`
through `App\LiveData\RegisterSearch`, and answers `tedi:search` with
`$wire.search(...)`. It sends a generic demo User-Agent and nothing from the
visitor. Queries must be 3 to 100 characters. Identical queries are cached for
5 minutes, and searches are rate-limited per session, per IP and app-wide, so
the public deployment is not an open proxy. If a register fails or times out,
or a limit is reached, the panel says so and shows a few committed results
marked Sample, so the story also renders and works offline.
`storybook/config/live-data.php` holds the URLs, timeouts, cache lifetime and
limits; the `LIVE_DATA_*` environment variables override them. The cache and
the limits use the default cache store, which `storybook/config/cache.php` makes
`file` when `CACHE_STORE` is unset (Laravel's own default, `database`, does not
exist in this app). Point
`LIVE_DATA_INADS_URL` at an unreachable host to see the fallback. Like the other
Livewire stories, it needs the story's `/storybook_preview/…` URL locally (see
above). Behind a reverse proxy, the per-IP limit needs Laravel's trusted
proxies configured. Otherwise every visitor shares the proxy's IP, and the
per-session and app-wide limits still apply.

The Storybook app has its own PHPUnit suite for this code (`cd storybook &&
composer test`). It fakes every request with `Http::fake()` and blocks stray
ones.

### Docs pages

Every component also has a **Docs** page (`…--docs`), the Blade equivalent of the
Angular Storybook's autodocs. Blast tags a component with `autodocs` as soon as
its story directory contains any `.md` file:

| File | Becomes |
|---|---|
| `<component-dir>/README.md` | the component description at the top of the Docs page |
| `<component-dir>/<story>.md` | that story's description, under its heading |

Both are ported verbatim from the Angular story file — its `parameters.docs.description.component` /
`.story` if present, otherwise the doc comment above the `export default` / `export const`.
All 112 components have a `README.md`; 239 stories have a per-story description,
which is every upstream story that carries one.

Two known gaps. `Community/Form/FormField` has no description because the Angular
story has none — its `README.md` is an HTML comment that renders nothing and
exists only to switch the Docs page on. And the props table on a Docs page is
Storybook's, built from the component's *first* story; because that ordering is
alphabetical (above) rather than Angular's export order, 23 of the 66 pages
audited when the stories were first ported land
on a story that declares no `argTypes` and show "No inputs found for this
component" instead of the table. The per-story Controls panel is unaffected.

Stories are regenerated from the Blade files by `php artisan blast:generate-stories`;
`blast:launch` also runs a watcher that does it on save. Don't run the command
by hand while `blast:launch` is up — the watcher runs it too, and two concurrent
runs corrupt the generated `.stories.json`.

Component titles, story names and the group hierarchy match Angular exactly.
One thing does not: Storybook lists the stories **inside** a component
alphabetically rather than in Angular's export order. Each story still carries
its Angular export position in the directive's `order` key, so the sequence is
recorded and applies wherever Storybook honours it.

Every Angular `TEDI-Ready` group now has a Blade counterpart, including
`TEDI-Ready/Components/Overlay/*`. Under `Community/`, the community-only
components that have upstream stories are present — `Form/FileDropzone`,
`Form/TextEditor`, `Helpers/ProcessTimeline` and `Navigation/VerticalStepper` — plus `Form/FormField`, which is where Angular
files the shared form-field stories, and React's `Card` (With Notification only), `Layout/DockPanel`, `VerticalProgress` (with `VerticalProgress/VerticalProgressItem`), `Form/CategorySearch` and `Map components/` `Resizer`, `SplitPane`, `MapButton` (its stories include the map button group's), `MapInfo`, `MapAccordion`, `LeftPanel`, `RightPanel`, `Sheet`, `Legend`, `MapLayer`, `BaseMapSelection`, `MapPreview`, `Carousel`, `Comparison`, `ScaleBar`, `Timeline`, `ColorAndIconPicker` and `Directions`. React ships no stories for `MapDropdown`, `MapSelect` and `EditingActions`, so they have no directory. `multiselect` has none, because upstream
removed its stories when it deprecated the component; `floating-button` and
`table-of-contents` moved to `TEDI-Ready/Components/` with their promotion. `<tedi:choicegroup>` has no directory
because Angular has no story file for it: it is a directive, exercised through
the community `radio` / `checkbox` stories, which belong to components the
`tedi/` port already covers.

### Angular stories with no Blade equivalent

809 stories across 112 components are ported. Some Angular stories exist purely
to demonstrate behaviour this package documents as not ported (see the
divergences table above). Those are deliberately absent rather than faked:

| Skipped Angular story | Why |
|---|---|
| `Checkbox`: VerticalTree, WithReactiveForms · `Radio`: WithReactiveForms | Managed-group `ControlValueAccessor` / reactive forms — use `wire:model` instead. VerticalTree also needs the JS-only indeterminate state |
| `Checkbox`: States — the Indeterminate row | `indeterminate` has no HTML attribute; it is set only from JS |
| `Select`: ValueType, EllipsisTags, Examples, Tooltip, ReactiveForms, CustomSearchFunction, Outputs, VirtualScroll, OpenForVisualTest, ClearButtonOnInteraction | The searchable/multi-select combobox; the port is the native-`<select>` subset |
| `Ellipsis`: NoTooltip | Needs the `ResizeObserver` overflow measurement the CSS-clamp subset does not do |
| `FileUpload` Docs page: the "With reactive forms" description | Documents Angular reactive forms (`FormControl`, `Validators.required`, the `rejectedFiles` error). Replaced by a note describing the Livewire equivalent (`wire:model` plus server validation) |
| `FileDropzone` Docs page: the "With reactive forms" and "Controlled clearing" descriptions | Document Angular reactive forms and the two-way `[(files)]` binding. Replaced by notes describing the Livewire equivalent |
| Community `TextEditor` Docs page: the install paragraph and the "Error" description | The install paragraph tells Angular apps to install `ngx-quill` / `quill` and forward Quill's stylesheets; here Quill ships with the package and loads on demand. The Error description says the state follows a touched control; here it is explicit (`invalid`). Both replaced by notes |
| `FileUpload` Docs page: the "Controlled clearing" description | Documents Angular's two-way `[(files)]` binding, and says a one-way binding never reaches the field again — untrue for `:files`, which re-renders on every request. Replaced by a note |
| `Card`: BreakpointProps · `Footer`: WithResponsivePlacement · `TextGroup`, `ProgressBar`: Responsive · `Pagination`: ResponsiveAlign, ResponsiveVisibility · `TableCard`: WithResponsiveLayout | Breakpoint props |
| `Skeleton`: Responsive, Accessibility · `Truncate`: ResponsiveMaxLength | Breakpoint props; Accessibility is a playground that mounts/unmounts skeletons on a timer |
| `ProgressBar`: Animated, Announced · `InputGroup`: StartDynamic, EndDynamic, AllControls · `Attachment`: LabeledActions | Runtime state / `output()` events |
| `TopNav`: Responsiveness, Responsiveness frame | The mobile menu, which is not ported (see the subset table) |
| `FileUpload`: Responsiveness – mobile | Upstream's phone-frame page (hidden, `!dev`); Responsiveness shows the stacked field in a 360px box instead |
| `Header`: LoggedInWithSidenav | Composes `header` and `sidenav`, which are ported separately; the combined story is not |
| `Card`: WithDottedSeparator, PrescriptionExample | A style this port doesn't emit |
| `DatePicker`, `TimePicker`, `TimeField`, `DateField`, `Filter`: WithReactiveForms · `TextField`, `Textarea`: WithTemplateDrivenForms, WithReactiveForms | Angular reactive / template-driven forms — use `wire:model` instead |
| `Search`: AutocompleteAsync, WithReactiveForms | The debounce and loading transition is consumer runtime (a Livewire round-trip); reactive forms: use `wire:model` |
| `DateField`, `TimeField`: NativePicker · `DateField`: CustomFormatAndParse, CustomLocale · `DateTimeField`: Native | Breakpoint props (`useNativePicker`), JS format/parse callables, and `localeCode` |
| `DateTimeField`: WithReactiveForms | Angular reactive forms — every `DateTimeField` story's Livewire owner holds the value instead |
| Community `FileDropzone`: Replace | Exercises the `mode` input, part of the unported `FileService` file pipeline |
| `DateField`, `TimeField`: OpenForVisualTest | Hidden upstream (`!dev`), visual-regression only, driven by a play function |
| `Sheet`: OpenForVisualTest, OpenBrandForVisualTest, OpenSmallForVisualTest, OpenWithoutHandleForVisualTest, CollapsedForVisualTest, OpenSnapPointForVisualTest, OpenScrollableForVisualTest | Chromatic snapshot fixtures (`chromatic.disableSnapshot: false`), driven by a play function |

Angular's Hover / Active / Focus matrix rows are reproduced in full.
`storybook-addon-pseudo-states` isn't one of Blast's dependencies, so
`storybook/start.sh` installs it on top of them and `.storybook/main.js` loads it
from there; a matrix story opts in with a `pseudoStates` arg. See
`storybook/CONTRACT.md` §5.

### React stories

The React-sourced components' stories are taken from `*.stories.tsx` under the
same rule, with one mechanical exception: **React's own titles are inconsistently
cased** (`TEDI-Ready/…`, `Tedi-Ready/…`, `Tedi-ready/…`). Left alone they would be
three sidebar roots, and on a case-insensitive filesystem the directories collide
outright, so the case is normalised to `TEDI-Ready` and nothing else is changed.
Two of them open groups beside `Components/` — `TEDI-Ready/Content/Section` and
`TEDI-Ready/Layout/TopNav` — which is upstream's structure, kept. React's
`community/` stories keep their `Community/…` title verbatim
(`Community/Layout/DockPanel`, and `Community/Map components/…` with its space).

These React stories have no Blade equivalent:

| Story | Why |
|---|---|
| `HashTrigger`: TabsWithHashTrigger | Demonstrates the Tabs component selecting a tab from the URL hash, which this port's tabs do not do — `<tedi:hash-trigger>` emits a `tedi:hash-match` event to wire yourself |
| `CardStepper`: Interactive | The `CardStepper.Step` children API driven by React state |

## Development

```bash
npm run build     # compile dist/tedi.css (+ js, fonts, and the text editor's tedi-text-editor.js / .css)
npm run watch     # recompile CSS on change
composer test     # class-parity test suite
```

The component SCSS under `resources/scss/components/**` is a **verbatim vendored
copy** from the Angular repo so it can be re-synced on TEDI releases — don't edit
it. Divergences belong in the Blade templates. Files ending `.module.scss` are the
same thing vendored from the React repo, for the components that exist only there
(CONVENTIONS.md §13); the suffix is kept as the provenance marker.

Porting rules live in [CONVENTIONS.md](CONVENTIONS.md). Read it before adding a
component.

### Upstream baseline

The port is in sync with these upstream commits. The next re-sync diffs from
here (`git -C .reference/angular diff <sha> origin/rc -- src/tedi src/community`):

| Repo | Version | Commit |
|---|---|---|
| `TEDI-Design-System/angular` (`rc`) | 11.0.0 | `489eecac` |
| `TEDI-Design-System/react` (`rc`) | 22.0.0 | `61f3065d` |
| `TEDI-Design-System/core` (`rc`) | 6.14.0 | `cd9cff3d` |

`.reference/` holds plain clones of the three repos and is git-ignored. The
Angular block of `lang/*/tedi.php` is regenerated from
`src/tedi/services/translation/translations.ts` with
`node scripts/generate-lang.cjs`; the React block at the foot of each file is
left alone.

## License

MIT
