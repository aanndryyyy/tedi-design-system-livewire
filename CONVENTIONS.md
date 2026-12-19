# TEDI → Blade porting conventions

This document is the **single source of truth** for porting TEDI components from
`@tedi-design-system/angular` to Blade. Every component must follow it so the
library reads as one system rather than 42 individual translations.

Read this **before** writing any component. When the Angular source does
something this document doesn't cover, extend this document first, then write
the component.

---

## 1. Why Angular is the source (not React)

| Repo | Styling | Usable as port source? |
|---|---|---|
| `angular` | `ViewEncapsulation.None` on the styled components → plain global BEM classes (`tedi-button`, `tedi-button--primary`) | **Yes — this is the source** |
| `react` | CSS Modules (`*.module.scss`) → hashed class names **in the built dist**; the SCSS *source* is plain BEM | **Additive source** — see §13 |
| `core` | Design tokens, base/reset, typography, fonts, icons, utilities. **No component styles.** | Yes — as the token/base layer only |

The port therefore reads markup + class logic from `angular/src/tedi/components/**`,
and gets its tokens from `@tedi-design-system/core`. Use the React repo only as a
secondary reference for prop documentation.

---

## 2. File layout

```
resources/views/components/<group>/<component>.blade.php   # anonymous Blade component
resources/scss/components/<group>/<component>/*.scss       # copied verbatim from Angular
```

`<group>` mirrors the Angular tree: `base`, `buttons`, `content`, `form`,
`helpers`, `layout`, `loader`, `navigation`, `notifications`, `overlay`, `tags`.

Usage is the Flux-style short syntax, registered via
`Blade::anonymousComponentNamespace()` (the two class components,
`tedi:form-field` and `tedi:inline-edit`, are the exception explained in §5):

```blade
<tedi:button variant="primary">Salvesta</tedi:button>
<tedi:tags.tag type="danger">Vigane</tedi:tags.tag>
```

**Flattening rule:** components whose name is unambiguous across the whole
library are additionally exposed at the top level (`<tedi:button>`,
`<tedi:icon>`, `<tedi:tag>`). Do this by placing the file at
`components/<name>.blade.php` and keeping the group folder only when the name
would collide (e.g. `form/label` vs `content/label`).

**Never edit the copied SCSS.** It is a verbatim vendored copy so it can be
re-synced when TEDI releases. Divergences belong in the Blade template.

### Two Blade compiler traps the composed components hit

**Always leave whitespace after `</x-slot:…>`.** It compiles to `@endslot`, and
Blade matches directives on a word boundary — so a word character immediately
after the closing tag (`</x-slot:trigger>x`) is read as the non-existent
directive `@endslotx`. The failure is silent and ugly: a literal `@endslot`
survives into the output, the named slot's content lands in the **default** slot
instead, and an output buffer is left open (PHPUnit reports "Test code or tested
code did not close its own output buffers"). A single space or newline fixes it.
This is generic Blade behaviour, not a quirk of one component — it reproduces on
`<tedi:card>` as readily as on the overlay components.

**Never write an angle-bracketed `<tedi:…>` inside a `{{-- --}}` docblock.**
`BladeCompiler::compileString()` runs the component-tag compiler over the whole
file *before* it strips comments, so a tag in prose is compiled as a real tag.
An unpaired one — `<tedi:vertical-stepper>'s defaults` in a header comment —
swallows the next `@endif` it can reach, and the file dies with
`syntax error, unexpected end of file, expecting "elseif" or "else" or "endif"`
pointing at nothing in particular. Write `` `tedi:vertical-stepper` `` instead.
This is the same trap `storybook/CONTRACT.md` §6a documents for `@storybook`
blocks; it applies to every Blade file, comments included.

**Never open a component tag in one `@if` branch and close it in another.** The
component-tag compiler pairs tags before any conditional is evaluated — but it
does **not** error, which is what makes this dangerous. The compiler emits the
component's own `if ($component->shouldRender()):` guard between your two
branches, so your first `@endif` closes *that* rather than your own `@if`. The
result rebalances by accident and everything between the two branches ends up
inside the condition, so **the false branch silently renders nothing at all**.
No error, no warning, and no class-parity test can see it. Duplicate the small
amount of markup, or move the condition inside the component.

---

## 3. Mapping table — Angular → Blade

| Angular | Blade |
|---|---|
| `foo = input<Type>('default')` | `@props(['foo' => 'default'])` |
| `foo = input.required<T>()` | `@props(['foo'])` + `@if(! $foo) throw @endif` guard where cheap |
| `host: { '[class]': 'classes()' }` | `$attributes->class([...])` on the **root element** |
| `<ng-content />` | `{{ $slot }}` |
| `<ng-content select="[header]" />` | named slot `{{ $header }}` |
| `@if (cond) { … }` | `@if ($cond) … @endif` |
| `@for (x of xs; track x)` | `@foreach ($xs as $x)` |
| `inject(_IdGenerator)` | `Tedi::id('tedi-tag')` |
| `\| tediTranslate` | `__('tedi::tedi.remove')` |
| `inject(ParentComponent)` | `@aware(['size' => 'default'])` — see the rule below |
| `output<Event>()` | **nothing** — let the consumer bind `wire:click` / `x-on:click` via `$attributes` |
| `inject(ElementRef)` + `AfterContentChecked` | an **explicit prop** (see §5) |
| `inject(BreakpointService)`, `xs`/`sm`/`md`… inputs | **not ported** (see §7) |

### `:prop="null"` cannot switch off a non-empty default

Blade resolves `@props` defaults with `isset()`, so an explicitly-passed `null`
is indistinguishable from "not passed" and falls back to the default. Angular
inputs that accept `null` to *suppress* something (`empty-state`'s `icon`) can
therefore not be turned off that way.

Give such props an empty-string escape hatch and document it on the prop:
`icon=""` hides the icon, `:icon="null"` does not. Applies to any nullable prop
with a non-empty default.

### `@aware` only sees what the consumer explicitly passed

`@aware` reads the **parent's attribute bag**, which contains only attributes the
consumer actually wrote. A `@props` default on the parent that the consumer
omitted does **not** reach the child.

So the child's `@aware` fallback **must equal the parent's `@props` default**:

```blade
{{-- parent: radio-card-group.blade.php --}}
@props(['grouped' => false])

{{-- child: radio-card.blade.php --}}
@aware(['grouped' => false])   {{-- same default — both paths now agree --}}
```

If the two disagree, `<tedi:radio-card-group>` and
`<tedi:radio-card-group :grouped="false">` render differently, which is a bug.
`tests/AwareTest.php` pins this for each parent/child pair — add a case there
whenever you introduce one.

### Never `@aware` a prop name the child also declares

`@aware` does not read the parent's bag first. Laravel's
`getConsumableComponentData()` checks `currentComponentData` — the **current**
component's own data — before walking up. So when a child both declares
`value` and `@aware`s `value`, it resolves **its own**, not the parent's.

The failure is silent and total: `<tedi:dropdown value="b">` with items that each
carry their own `value` would have every item compare itself against itself, so
every item renders selected. No class-parity test catches it, because each
item's class list is individually plausible.

Where Angular reads a parent's state to decide a child's appearance, and the
child has its own prop of that name, use an **explicit prop** (§5) instead —
`<tedi:dropdown-item :selected="…">`. Reserve `@aware` for names the child does
not own (`containerId`, `dropdownRole`, `size`).

---

## 4. The class-list rule (most important)

Angular computes a class string in `classes()`. Blade must produce **the exact
same class list** for the same inputs. Always build it with
`$attributes->class([...])` so consumer classes merge instead of being dropped:

```blade
@props([
    'variant' => 'primary',
    'size'    => 'default',
])

<button {{ $attributes->class([
    'tedi-button',
    'tedi-button--'.$variant,
    'tedi-button--'.$size,
]) }}>
    {{ $slot }}
</button>
```

Conditional classes use the `'class' => $bool` form:

```blade
'tedi-tag--loading' => $loading,
'tedi-tag--closable' => $closable,
```

Do **not** hand-concatenate class strings, and do **not** put `class="..."`
alongside `$attributes->class()` — that silently drops consumer classes.

### Ruling: classes Angular emits but TEDI never styles

Several Angular components emit modifier classes the vendored SCSS has no rule
for (`tedi-accordion__item--disabled`, `tedi-pagination--no-arrows`,
`tedi-progress-bar--value-bottom`, …). Strict class parity says emit them;
the stylesheet guardrail says don't. **The guardrail wins — drop them.**

Rationale: a class with no rule is not styling, it is DOM noise a consumer may
mistake for a hook. Keeping the guardrail strict is what catches genuinely
invented names, and every exception weakens it. Where dropping is *not*
behaviourally identical, keep the class and add it to `$deadUpstream` in
`tests/IntegrityTest.php` with a comment — that list is the audited record, and
a test fails if an entry ever goes stale.

Always record the omission in the component's docblock so a future re-sync (if
TEDI ships the missing rule) can restore it.

### Ruling: element selectors in the vendored SCSS

Some TEDI styles target the Angular **tag name**, not a class —
`.tedi-button tedi-icon { … }`, `tedi-timeline-title { … }`,
`tedi-carousel { … }`. A `<span class="tedi-icon">` matches none of them.

**Render the literal custom element** (`<tedi-icon>`, `<tedi-timeline-item>`),
keeping the class list as well, so both selector forms match. Custom elements
are valid HTML; TEDI's own class rules supply `display`, so no fallback is
needed.

The rule is mechanical, and stronger than "grep this component's own SCSS":

> **The Blade root element must be the Angular selector's element name whenever
> that selector is an element** (`selector: "tedi-foo"` → root `<tedi-foo>`), and
> must carry the literal attribute whenever the selector is attribute-based
> (`input[tedi-checkbox]` → `<input tedi-checkbox>`). **A class alone is never
> sufficient**, because sibling and descendant rules in *other* components key on
> the element.

That last clause is why grepping only the component's own file misses defects.
Real examples, all found this way:

| Rule | Lives in | Breaks |
|---|---|---|
| `&__spinner-wrapper { tedi-spinner { --tedi-spinner-size: 12 } }` | `tag.component.scss` | a 48px spinner inside a 24px tag |
| `.tedi-toast__wrapper tedi-alert { box-shadow: … }` | `toast.component.scss` | the toast drop shadow |
| `label:has(input[tedi-checkbox]) + tedi-feedback-text { … }` | `checkbox.component.scss` | hint text not indented under the label |
| `tedi-header-profile tedi-icon.tedi-header-profile__icon { font-size: var(--icon-06) }` | `header-profile.component.scss` | profile icon at 18px instead of 36px |

**Also check `display`.** Unknown elements default to `display: inline`. Most
TEDI rules set the display themselves (`.tedi-spinner { display: flex }`,
`tedi-toast { display: block }`), which makes the swap safe. Where neither the
element rule nor the class rule sets one — `carousel-slide.component.scss` is
the known case — verify what Angular actually computes before swapping.

**Check for the whole library at once**, rather than per component: grep the
vendored SCSS for element selectors, grep the rendered story HTML for the
corresponding tags, and diff the two lists. Worth wiring into CI.

### Ruling: Alpine `:class` must come *after* `$attributes->class()`

An `x-bind:class="{…}"` written before `{{ $attributes->class([…]) }}` puts a JS
expression in an attribute whose name ends in `class`. Test helpers and any
naive DOM scraping can pick that up instead of the real class list.
`classesOf()` now rejects bound attributes, but keep the real `class` first
anyway — it is the attribute that matters.

---

## 5. DOM introspection → explicit props

Several Angular components inspect their own projected content at runtime.
`BaseButtonDirective` is the canonical case: it counts child nodes to decide
`tedi-button--icon-only`, `--pl` (pad left) and `--pr` (pad right).

Blade renders once on the server and cannot inspect its own slot reliably.
**Translate every such case to an explicit prop**, uniformly:

| Angular runtime detection | Blade prop |
|---|---|
| icon is the only child | `:icon-only="true"` |
| first child is an icon | `icon-start="add"` |
| last child is an icon | `icon-end="arrow_forward"` |

When `icon-start` / `icon-end` are given, the component renders the
`<tedi:icon>` itself, so it also knows the padding modifiers without guessing.

### The form-field context: `Tedi::fieldContext()`

The form field is the one place where Angular's DI runs in both directions and
an explicit prop would mean repeating every value on two components. A control
injects `TEDI_FIELD_CONTEXT` from the enclosing `tedi-form-field` (size, whether
the field box owns the surface, invalid, valid, disabled, clearable), and the
form field reads the control back through
`contentChild(TEDI_FORM_FIELD_CONTROL)` (value, disabled, read-only, invalid,
reset).

Both halves go through one mutable object, `Tedi\Livewire\View\FieldContext`,
using only public Blade API:

- `tedi:form-field` is a **class component**
  (`src/View/Components/FormField.php`). Its constructor runs before its slot
  renders and builds the context from what the consumer wrote, with the
  defaults applied (`size` 'default', `clearable` true; `disabled` / `invalid`
  read like `@aware`: its own, else an enclosing input group's). The context
  goes into the component's data frame under the key `fieldContext`.
- A control calls `Tedi::fieldContext($__env, $control)`. That runs
  `$__env->getConsumableComponentData('fieldContext')`, the same lookup
  `@aware` makes. Only providers use the key, so the first hit is the
  **nearest** form field. The first control to call registers itself on the
  object. The form field's view renders after its slot, so it reads the
  registration from `$fieldContext->control` and the shared character-counter
  id from `$fieldContext->id()`. Only `tedi:text-field` and `tedi:textarea`
  register `reset`, so only they earn the clear button.

Four rules follow from this:

- The context is built from the form field's own props, so its size comes from
  the nearest form field or the default, never from an unrelated ancestor
  (a modal, a button group). Its `@props`-style defaults are applied once, in
  the class.
- It reaches controls in the form field's **slot**. A component's own
  template renders after its frame is popped, so a provider whose control sits
  in its own template must pass the context down **explicitly**. The date field
  and the date-time field build Angular's `childContext`
  (`FieldContext::child()`, where `ownsSurface` is always true) and pass it as
  the `field-context` prop through `tedi:date-input` to its `tedi:text-field`.
  A standalone date input passes on whatever context it sits in, so it paints
  its own surface.
- A provider whose control sits in a **slot** it does not own needs the form
  field's shape instead: `tedi:inline-edit` is a class component too and
  builds Angular's inline-edit `childContext` (`FieldContext::inlineEdit()`:
  small, the control paints its own surface, no clear button, the row's
  invalid / disabled) in its constructor, before its `control` slot renders.
- Explicit props on the form field (`value`, `characterCount`, `disabled`,
  `invalid`, `valid`) still win over what the control registers, for wrappers
  that know better.
- Never read the view factory's protected state (`componentStack`,
  `componentData`, `renderCount`) and never use a `View::composer('*')`. Use
  `getConsumableComponentData()` and explicit props only.

#### Exception: `tedi:form-field` is the one class component

(`tedi:inline-edit` is the second, for the same reason, and follows the same
three points. Its frame carries only `fieldContext` and the written `disabled`
/ `invalid`; its other props reach the view through `render()`, so its `size`
never reaches the editor through `@aware`. See
`src/View/Components/InlineEdit.php`.

`tedi:map-button-group` is the third. It provides no field context but the
same kind of thing: React's map ButtonGroup `cloneElement`s its MapButton
children into group items, and only a constructor runs before the slot. Its
frame carries one marker, `mapButtonGroup`, which `tedi:map-button` reads with
`getConsumableComponentData()`; its props reach the view through `render()`.
See `src/View/Components/MapButtonGroup.php`.)

Every other component is anonymous (§2). The form field is a class because
only a constructor runs **before** the slot. An anonymous template runs after
its slot, which is too late to provide a context to the controls inside it. It
is registered by an explicit alias in `TediServiceProvider`
(`Blade::component(FormField::class, 'tedi::form-field')`). That alias wins for
both `<tedi:form-field>` and `<x-tedi::form-field>`; every other `tedi::*` tag
still resolves through the anonymous namespace. Being a class changes three
things:

- **Props are constructor parameters** and are documented in the class. Only
  `value` stays in the view's `@props`. The view gets a multi-word prop as a
  constructor parameter, because `@props` in a class view cannot map
  `character-limit` to `$characterLimit`. The class's `data()` adds only the
  props the consumer **wrote** to the frame, as an anonymous component does.
  So a descendant's `@aware(['disabled' => …])` (checkbox, radio, select) still
  sees the same values as before.
- **Laravel's class-component attribute forwarding applies.** Inside a
  wrapper's template, a form field with an unwritten constructor parameter
  takes it from the wrapper's `$attributes` (`size`, `disabled`, `icon`, …),
  and Laravel strips those names from that bag for the tag body. A control
  that forwards `{{ $attributes }}` gets `size` / `disabled` / `invalid` back
  through the context, but a wrapper's stray `icon` lands on the field.
- **Class vs anonymous is decided when the PARENT template compiles.** Views
  compiled before the switch still render `form-field.blade.php` anonymously
  until `php artisan view:clear`. The view handles this: with no
  `$fieldContext` it builds one itself, so nothing fails. The controls inside
  found no context, though, so such a field draws no clear button until the
  cache is cleared.

## 6. Attribute merging & the root element

- Exactly **one** root element per component, and `{{ $attributes }}` goes on it.
  One exception: where upstream returns a fragment and its vendored CSS
  addresses the parts as direct children of a parent component, the parts may
  be sibling roots. `tedi:dock-panel` is the case (`.tedi-dock-panel-layout >
  .tedi-dock-panel[…]`, `> .tedi-dock-panel__sheet-spacer`); `$attributes` go on
  the docked panel.
- Use `$attributes->class([...])` for classes; plain `{{ $attributes }}` already
  includes them, so never emit both.
- Pull props that must not leak to the DOM through `@props`, never read them off
  `$attributes`.
- For components rendering a native form control, forward `wire:model`
  automatically — it lands via `$attributes` on the `<input>`, so put
  `{{ $attributes }}` on the **control**, not the wrapper, and give the wrapper
  static classes.

### Computed non-class host attributes (`role`, `aria-live`, `aria-label`, …)

Angular's `host: { '[attr.role]': ..., '[attr.aria-live]': ..., '[attr.aria-label]': ... }`
bindings become computed non-class attributes on the root element (`alert`,
`status-badge`). Emit them via `$attributes->merge([...])`, chained after
`->class()`, **never** as raw `attr="{{ $value }}"` alongside `$attributes`/
`{{ $attributes }}` — raw emission plus `$attributes` on the same element
produces two attributes of the same name in the output if the consumer also
passes one (e.g. their own `aria-label`), which is invalid HTML. `merge()`
lets a consumer-supplied value win while falling back to the computed
default, matching how `class`/`style` already merge instead of duplicate:

```blade
{{ $attributes->class([...])->merge(array_filter([
    'role' => $role !== 'none' ? $role : null,
    'aria-live' => $ariaLive,
    'aria-label' => $ariaLabel,
]))->style([...]) }}
```

`array_filter` drops `null` entries so the attribute is omitted entirely
(matching Angular's `[attr.x]="null"` removing the attribute) rather than
rendering `role=""`.

### Forwarding an attribute array: `$attributes->only([])->merge($x)`

Props such as `close-attributes`, `clear-attributes` and
`increment-attributes` forward a consumer's array onto an inner element. They
are spread with `{{ $attributes->only([])->merge($x) }}`: an empty bag, then
`$x`. It reads like a trick, but both halves matter:

- **It has to start with `$attributes`.** On a child *component* tag
  (`<tedi:button {{ … }}>`), Blade's component-tag compiler recognises an
  attribute spread only when the expression begins with `$attributes`.
  `{{ (new ComponentAttributeBag)->merge($x) }}` there is left uncompiled and
  breaks the PHP.
- **It has to go through `merge()`.** `merge()` HTML-escapes the values;
  `ComponentAttributeBag::__toString()` does not (it only swaps `"` for `\"`).
  `new ComponentAttributeBag($x)` printed directly would emit a consumer's
  value unescaped. `NotificationComponentsTest::test_forwarded_button_attributes_are_html_escaped`
  pins this.

Use the same idiom on plain HTML tags too, so there is one way to do it.

---

## 7. Known divergences from Angular (document, don't fake)

1. **Breakpoint props are not ported.** Angular's `xs`/`sm`/`md`/`lg`/`xl`/`xxl`
   inputs are resolved *at runtime in JavaScript* by `BreakpointService`, which
   picks the value for the currently-matched breakpoint. Server-rendered Blade
   has no viewport, and TEDI's CSS has no breakpoint-variant classes to emit
   instead. Components accept the **base props only**. Consumers who need
   responsive behaviour use TEDI's utility classes or their own CSS.
   **Ruling on declaring them anyway:** do **not** declare `xs`…`xxl` as inert
   `@props`. They are omitted entirely, so a consumer passing one gets a visible
   stray HTML attribute rather than silent no-op — a louder, more honest failure.
   The single exception is a breakpoint-ish prop whose *name* does not signal
   this (`attachment`'s `verticalBelow`), which is declared and documented as
   inert precisely so it does not leak into the DOM looking like a real
   attribute. If in doubt, omit. `date-field`'s and `time-field`'s `modal`
   (`tediDateField`, `tediTimeField`), `pagination`'s compact picker
   below `md` (`tediPagination`) and `footer`'s `mobileBreakpoint`
   (`tediFooter`, which turns collapsible sections into accordions) are
   resolved client-side instead, because each chooses between two whole
   branches rather than a class. Without JS the desktop branch shows.
2. **`output()` events are not re-emitted.** Consumers bind Livewire/Alpine
   listeners directly to the rendered element.
3. **Tooltip/dropdown/modal positioning** is ported, but by this package's own
   anchoring engine rather than CDK Overlay — see §11. Anything that was
   documented as "blocked on overlay positioning" before §11 existed is no
   longer blocked; a component still carrying that note is stale.
4. **`form/select` ports as a native-`<select>` subset, not the Angular
   combobox.** Angular's `tedi-select` is a custom combobox built on CDK
   Overlay (a div trigger + an overlaid `<ul cdkListbox>`), with virtual
   scrolling, multiselect tags, a search input, and custom option/value
   templates — none of it native `<select>` markup. Per divergence #3 above,
   CDK Overlay positioning is out of scope, so the port renders a genuine
   native `<select>` instead: it works with `wire:model` out of the box, needs
   no ControlValueAccessor reimplementation, and only emits classes the
   vendored SCSS actually defines (`tedi-select`, the shared
   `tedi-input`/`tedi-input--disabled|small|error|valid` modifiers, and
   `tedi-select--multiselect`). Dropped as a result: `searchable`, `groupBy`,
   virtual scroll, multiselect tag rendering, custom option/value templates,
   `tooltip`, `ellipsis`, and `clearable` (see `select.blade.php`'s header
   comment for the full rationale per prop). **The "CDK Overlay is out of
   scope" half of this rationale is stale** — §11 supplies the anchoring, and
   `community`'s `multiselect` is ported on top of it. What still keeps
   `tedi/`'s own select native is the rest: virtual scroll, custom
   option/value templates, and a ControlValueAccessor a native `<select>` +
   `wire:model` gets for free.

---

## 8. Interactivity policy

Where a component is inert without JS (tabs, carousel, accordion, pagination),
ship the correct TEDI markup **plus minimal Alpine**. Alpine ships with Livewire,
so this adds no dependency.

Alpine usage must be additive: the markup and classes stay identical to Angular,
with `x-data` / `x-on` layered on top. A consumer who strips the JS still gets
correct static markup — **including the classes that only appear when open**.
An `x-show`n panel must be in the DOM with its real class list, not conjured by
JS, or the parity tests in §10 have nothing to assert against.

**Where the behaviour lives.** Inline in the template by default. Move it into
`resources/js/` as an `Alpine.data()` only when it is too large to read inline
or is shared by several components — currently `tediBreakpoint`,
`tediCarousel`, `tediOverlay` and `tediDropdown` (§11), `tediFilter`,
`tediFormField`, `tediFileUpload`, `tediProgressBar`, `tediMultiselect`, `tediSearch`,
`tediModal`, `tediTableOfContents`, `tediTableOfContentsCollapsible`,
`tediScrollVisibility`, `tediHashTrigger`, `tediSheet`, `tediProcessTimeline`,
`tediRating`, `tediDateField`, `tediTimeField`, `tediFooter`, `tediFooterBottom`, `tediFooterList`, `tediFieldOverlay`, `tediPagination`, `tediToastContainer`, `tediNumberField`,
`tediDockPanel`, `tediDockPanelSheet`, `tediResizer`, `tediSplitPane`, `tediSidenav`, `tediSidenavItem`, `tediSidenavDropdownItem`, `tediSkipLinks`, `tediInlineEdit`, `tediScrollSpy`, `tediCategorySearch`, `tediCategorySearchCategory`, `tediTabsList`, `tediSlider`, `tediMapDropdown`, `tediMapAccordion`, `tediMapAccordionContent`, `tediMapLayer`, `tediMapSheet`, `tediBaseMapSelection`, `tediMapComparison`, `tediMapTimeline`, `tediMapDirections`, `tediTopNav` and `tediTextEditor` (a loader only — see "On-demand modules" below). The header comment
of `resources/js/tedi.js` lists them with one line each.

**The JS layout.** `resources/js/tedi.js` is the entry point and holds nothing
but imports and the `Alpine.data()` registrations. Each behaviour is a module
under `resources/js/src/`, exporting a factory of the same name:

| File | Exports | Notes |
|---|---|---|
| `src/breakpoint.js` | `breakpoint` | Shared by `hide-at` and `show-at`; one `matchMedia` query off core's `$grid-breakpoints`, with `mode` choosing which side is visible |
| `src/position.js` | placement maths | Pure functions over rectangles — no Alpine, no DOM writes |
| `src/overlay.js` | `overlay` | Open/close, dismissal, and the DOM writes that apply `position.js` |
| `src/dropdown.js` | `dropdown`, `dropdownTrigger`, `getFocusableElements` | `dropdown` composes `overlay` and adds the ARIA menu keyboard layer (§11). `dropdownTrigger` is the trigger directive's init/keys (`initTrigger`, `triggerActivationKeydown`, `triggerKeyup`, `triggerFocusout`), mixed into every x-data that renders `tedi:dropdown-trigger` |
| `src/filter.js` | `filter` | Composes `overlay`, mixes in `dropdownTrigger`, and adds the filter's selection state plus its `aria-activedescendant` listbox layer — deliberately **not** `dropdown`, whose roving-tabindex menu is a different ARIA pattern |
| `src/form-field.js` | `formField` | The clear button's live visibility and reset: follows typing, and `clear()` empties the control, fires `input` and `change` and focuses it. The scope sits on `.tedi-form-field__buttons`, beside the slotted control |
| `src/file-upload.js` | `fileUpload` | The selection pipeline in a capture-phase `change` listener on the root (so it runs before Livewire's `wire:model` handler): duplicates, `accept` / `maxSize` / `validator`, and `input.files` rewritten with a `DataTransfer` (appended for `multiple`); kept rejected files, the rejection summary and a client clear button cloned from an inert `<template>` of prototypes and re-applied after every Livewire morph from the template's `data-state`. Also the picker, label naming and announcements. The file list itself is server state |
| `src/announcer.js` | `announce`, `ensureRegions` | Not an `Alpine.data()`: upstream's `ToastAnnouncerService` — one root-level live region per politeness, one child per message. Used by `file-upload` and `toast-container` |
| `src/progress-bar.js` | `progressBar` | Opt-in throttled live-region announcements for `progress-bar`; observes the `<progress>` attributes |
| `src/search.js` | `search` | Composes `overlay` and adds the search autocomplete's `aria-activedescendant` combobox layer (wrapping arrow keys, as upstream does). Reads rows from the DOM so a Livewire morph is picked up; the panel state sits on a hidden child because Livewire does not patch attributes of an element `x-show` is showing |
| `src/multiselect.js` | `multiselect` | Composes `overlay` and adds the community multiselect's selection state plus its `aria-activedescendant` listbox layer — the same ARIA pattern as `filter`, not `dropdown`'s menu |
| `src/modal.js` | `modal` | |
| `src/carousel.js` | `carousel` | Bounded or looping navigation, fractional `slidesPerView`, pointer drag with `swipeThreshold`, and the keyboard handler. The pointer is captured only once a drag passes `minSwipeDistance` (capturing on pointerdown retargets plain clicks on slide links to the viewport in Chromium); the click after a swipe is swallowed in the capture phase, and native `dragstart` is prevented |
| `src/table-of-contents.js` | `tableOfContents`, `tableOfContentsCollapsible` | Controlled `activeId`, active-trail `isOpen`, `scrollActiveIntoView`; the collapsible's sheet and hide-on-scroll |
| `src/scroll-spy.js` | `scrollSpy` | Upstream's opt-in `scrollSpy()` / `useScrollSpy` helper, not part of the TOC: a consumer scope that owns `activeId` (first visible id under a `-offset 0 -55% 0` IntersectionObserver, last id at the scroll bottom) and `scrollToSection(id)`, which holds the id until scrolling has been idle for 100ms. The TOC binds to it with `x-model.parent="activeId"` (plain `x-model` would hit the TOC's own `activeId`). `scrollContainer` is a CSS selector, re-resolved on every reconnect; reconnects after each Livewire `morphed` and when `ids` is reassigned. Private state in a closure |
| `src/scroll-visibility.js` | `scrollVisibility` | Scroll-threshold visibility for `scroll-visibility`; owns a `scroll` listener, so it is a module rather than inline |
| `src/hash-trigger.js` | `hashTrigger` | `hashchange` + `scrollIntoView` for `hash-trigger` |
| `src/sheet.js` | `sheet`, `sheetGroup` | The bottom sheet (Angular `overlay/sheet`): open/close, focus, drag and snap points; `sheetGroup` is `tedi:sheet-group`'s multi-sheet navigation (the presented sheet, arrows, position, docked layouts) |
| `src/process-timeline.js` | `processTimeline` | The community process timeline's overflow fallback: a horizontal timeline whose stages don't fit turns vertical, measured in the horizontal layout as upstream does. Writes the layout classes and separator axis onto the server markup and re-applies them after a Livewire morph |
| `src/rating.js` | `rating` | The rating's hover preview and the live `--selected` / `--hover` classes, star glyph variant and star caption. Reads the checked radio; never writes the value (the radios are native, so `wire:model` / `x-model` own it) |
| `src/toast-container.js` | `toastContainer`, `TediToast` | Upstream's `ToastService` + `toast-container.component.ts`. Clones a `tedi:toast` `<template>` prototype per toast, keeps the position groups, and runs the timer, pause on hover/focus, exit and close as upstream. Announces through `announcer.js`. The window `tedi-toast` listener and `window.TediToast` are registered once at module load and route to the most recent container, so several containers on a page never duplicate a toast. Slotted server toasts are adopted on init; the root is `wire:ignore`d |
| `src/number-field.js` | `numberField` | The step buttons (±step, clamped, decimal-safe; fires `input` and `change`; ignored at a bound, where the button is `aria-disabled`), the live disabled / invalid state recomputed on input, after a step and after a Livewire morph, the external label that describes the buttons, and the polite value announcement in the component's own live region |
| `src/date-field.js` | `dateField`, `timeField` | Resolves a breakpoint-name `modal` on `tedi:date-field` (and, as the same factory, `tedi:time-field`): one `matchMedia` query off `breakpoint.js`'s BREAKPOINTS sets `modalActive`. The popover is `x-show`n off it and the modal's `tediModal` follows it with an `x-effect`. It holds viewport state only, never open state, so a Livewire morph cannot leave a stale flag |
| `src/footer.js` | `footer`, `footerBottom`, `footerList` | `tediFooter` is the footer's `isMobile` (`injectFooter()`): one `matchMedia` query per breakpoint of `breakpoint.js` keeps `tediFooterBreakpoint` (current index) and `tediFooterMobile`, computed when the scope is created so the parts' first binding pass is right. The parts bind their `--mobile` classes, a collapsible section's accordion classes and its icon's `x-show` through `$data.…`, so a part outside a footer evaluates `undefined` and keeps the server's desktop markup. `footerBottom` inserts and positions the `separator` dots between the strip's children (MutationObserver + ResizeObserver, as upstream's `syncDots()`); `footerList` toggles `tedi-footer-list__item--followed` on items followed on the same row. Both re-apply after a Livewire `morphed` |
| `src/field-overlay.js` | `fieldOverlay` | Places the server-rendered picker panel of `date-field` / `time-field` / `date-time-field` / `date-picker` (the scope sits on the panel; present = open). CDK's connected-position choice over the component's own position list (`pickConnectedPosition()` in `position.js`): first that fits the viewport, else the most visible; `fixed`, transformed-ancestor origin subtracted, re-chosen on scroll/resize/anchor or panel resize, re-applied when a Livewire morph restores the server's fallback `style`. Optional horizontal push, `hideOnScroll` and `maxHeight` (upstream's `overlayMaxHeight()`: the panel's height bounded by the room on the roomier side of the field); Escape and an outside press always — each hides via `fieldOverlayHidden` and dispatches the configured close event with a `reason`. Focus to `initialFocus` on open (only when the user opened it from the field), back to `returnFocus` after Escape or when the owner removes the panel with focus inside. Private state in a closure |
| `src/picker-events.js` | `installPickerEvents` | Not an `Alpine.data()`: delegated document `click` / `change` / `keydown` listeners (the date picker's Escape back to its day grid, and Enter / Space on a time-picker slot), plus a capture `pointerdown` that tells a slot's pointer pick from a keyboard one (`byPointer` / `confirmed`, the date-time field's `SlotPickSource`), installed once at load, that turns a click on a calendar, date-field, time-picker, time-field, date-time-field or date-picker control into a bubbling DOM event carrying upstream's next state (`tedi-calendar-select` / `-prev` / `-next` / `-view-change`, `tedi-date-field-open` / `-close` / `-clear` / `-tag-remove` / `-input`, `tedi-time-picker-select`, `tedi-time-field-open` / `-close` / `-clear`, `tedi-date-time-field-open` / `-close` / `-clear` / `-step` / `-range-end` / `-input`, `tedi-date-picker-open` / `-close` / `-select` / `-clear` / `-navigate` / `-input`). Where the next state needs server knowledge (the date picker skipping fully disabled months), the server renders it onto the control as `data-navigate`. Reads what it needs from the server markup at click time (`data-calendar`, `data-date`, `data-calendar-nav`, `data-calendar-view`, `data-tag-id`, `data-value`, `data-unit`), so a morph needs no re-wiring. Also keeps a typed-into field input on its `value` attribute after a re-render, and returns focus to a calendar header dropdown's trigger after the owner re-renders |
| `src/pagination.js` | `pagination` | `pagination`'s compact picker below `md` (`matchMedia`; the two option pickers are `tedi:sheet`s and close when their trigger disappears), the windowed page rows (48px rows, CDK's 240/480px buffers) with hrefs/labels filled from server templates, centring the selected row before reveal, and page-size rows written into the `<select>` |
| `src/dock-panel.js` | `dockPanel`, `dockPanelSheet` | The community dock panel: collapse state, events, and the mobile presentation — moves the content/footer/action slot nodes between the docked panel and a `tediSheet`-based sheet (`dockPanelSheet` composes `sheet()` by property descriptors and reroutes Escape / drag-dismiss to the panel). Resizable mode: measures the panel and workspace, drives `tediResizer` with upstream's limits, clamps on workspace resize. Restores the server layout on Livewire `morph` and re-applies on `morphed`; private state lives in a closure, not on the Alpine object |
| `src/resizer.js` | `resizer` | The community resizer: mouse drag of the wrapper's inline width/height between limits; re-applies the size after a Livewire morph. `configure()` / `size()` let `tediDockPanel` drive it |
| `src/split-pane.js` | `splitPane` | The community split pane: mouse/touch drag and keyboard on the `role="separator"`, live `flex-grow` / `aria-valuenow`, `tedi:ratio-change` / `tedi:close`; re-applies the ratio after a Livewire morph |
| `src/skip-links.js` | `skipLinks` | The skip links' click handler: focuses the target by id (as written, then URI-decoded) instead of following the fragment, so a `<base href>` cannot reroute it; leaves modifier clicks and non-`_self` targets alone; closes an open mobile sidenav unless the target is inside it; a non-focusable target gets `tabindex="-1"` and `tedi-skip-links__target` until blur |
| `src/file-dropzone.js` | `fileDropzone` | The TEDI-Ready dropzone: `file-upload.js`'s pipeline shape (capture `change` listener, `input.files` rewritten, prototypes re-applied after a morph from `data-state`) plus `duplicates` skip / rename / replace, drag and drop handed to the input as a `change`, the single-file trim, kept rejected rows cloned ahead of the server's valid rows, label naming of the zone, and focus to the previous row after a removal |
| `src/file-selection.js` | — | Pure helpers shared by `file-upload.js` and `file-dropzone.js`: accept matching, the rejection summary, count-worded messages, the validator call and writing `input.files` |
| `src/upload-results.js` | `uploadResultsMessage` | Upstream's `upload-results.ts`, shared by `file-upload.js` and `file-dropzone.js`: compares the server's file list (from the prototype template's `data-state`, on init and after every morph) with the last one seen, following files by `id`, else a unique name or name + size + mtime, and words the uploaded / failed results. The behaviours announce them politely, queued behind a selection message still waiting out the file dialog |
| `src/inline-edit.js` | `inlineEdit` | The inline edit's enter / commit / cancel: Enter and Escape on the root (with upstream's exceptions, and React's open-menu Escape), a document `focusout` listener while editing that treats elements named in `aria-controls` / `aria-owns` as inside, focus to the editor on entry and back to the trigger on a keyboard exit, the revert of the editor's values on cancel, and the optional client-side read-view update. The feedback link and `aria-invalid` on the editor's control are re-applied after a Livewire morph |
| `src/map-dropdown.js` | `mapDropdown` | The community map dropdown (`tedi:map-dropdown`, and `tedi:map-button`'s `dropdown-items`). Composes `overlay` and adds floating-ui's list navigation: DOM focus roves over `role="option"` buttons (arrows wrap, hover focuses on mousemove), the active item takes focus on open, ArrowDown / ArrowUp on the trigger open it, Tab and an outside press close it, Escape does not. Events are dispatched from the root because the panel is teleported (§11). Private state in a closure |
| `src/map-accordion.js` | `mapAccordion`, `mapAccordionContent` | The community map accordion: the open-item list (`x-modelable`), toggle events, expander-mode collapse and item count; and react-animate-height's 300ms height animation on each item's content wrapper, which watches the accordion scope's `isOpen(id)` |
| `src/map-layer.js` | `mapLayer` | The community map layer tree: checkbox and select state seeded from the items, "select all" with its indeterminate state, clearing a node's direct children on uncheck, as upstream |
| `src/base-map-selection.js` | `baseMapSelection` | The community base map selection: the `md` `matchMedia` flag that picks the trigger, the clamped `transparency` (`x-modelable`) that keeps the slider, its progress and the number field in step and dispatches `tedi:transparency-change`, and focus to the panel's first control on open. The popover itself is a nested `tediOverlay` |
| `src/map-comparison.js` | `mapComparison` | The community map comparison's divider: press and mouse / touch drag on the root, the `md` axis switch; writes the clip-path and indicator position imperatively and re-applies them after a Livewire morph |
| `src/map-timeline.js` | `mapTimeline` | The community map timeline's needle: click on the bar and head drag, clamped, as a percentage of the bar; sizes the canvas to the bar; re-applies after a Livewire morph. The ticks are server-rendered |
| `src/map-directions.js` | `mapDirections` | The community map directions: dnd-kit's sortable list without dnd-kit — pointer drag (closestCenter over the start-of-drag rects, the vertical list strategy's 200ms shifts, the drop indicator, Escape cancels) and keyboard sorting (Space / Enter, arrows, Escape), dnd-kit's English announcements in the live region, remove (focus to the neighbour's handle) and swap. Listeners are delegated from the root and the list is read from the DOM on every operation, so items added by a morph need no wiring; reorders the DOM and dispatches `tedi:change` (`ids`); refocuses the moved handle after a Livewire `morphed`. Private state in a closure |
| `src/map-sheet.js` | `mapSheet` | The deprecated community map sheet: the 10ms / 300ms slide-in and unmount timers, overlay and close button dismissal (`x-modelable="open"`), peek mode's header click and window-level mouse / touch drag-to-open |
| `src/text-editor.js` | `textEditor` | The text editor's loader, and nothing else: on init it `import()`s `dist/tedi-text-editor.js` and inserts `dist/tedi-text-editor.css` before the page's other stylesheets (URLs rendered by the Blade component), then calls the module's `mount()`. Owns `editorValue`, which the root's `x-modelable` exposes. The initial value is read from the root's `data-value` in `init()`, never passed in the `x-data` expression (see below) |
| `src/sidenav.js` | `sidenav`, `sidenavItem`, `sidenavDropdownItem` | Upstream's root `SideNavService` on the nav's scope: collapse (`toggleCollapse()`), the open items and the one open 3rd level (`openDropdownItem`, or the inline set on the collapsed rail), the mobile drawer (scroll lock, focus trap with `hideOutside()`, Escape, a followed link closes it, drilling down to the current page on open), the back buttons' focus, the secondary sidenav's position (`secondaryPosition()`) and dismissal (Escape, outside click, focus leaving the nav, a followed link). Items and dropdown items are descendants and call the nav through Alpine's data stack; toggle and overlay are siblings and use window events (`tedi-sidenav:toggle`, `tedi-sidenav:overlay-click`, `tedi-sidenav:state`). Every name is prefixed, as the item's trigger sits inside a tooltip scope |
| `src/tabs-list.js` | `tabsList` | The tab list's overflow: upstream's `checkOverflow()` (natural tablist width measured with the `--overflow` class off) on a `ResizeObserver`, the "More" menu's items (every trigger but the active one, built with `x-for`, each holding a clone of its trigger's content), picking one by clicking its trigger, and scroll mode's fades and scroll-into-view. A `MutationObserver` on the tablist re-reads the triggers, which also covers Livewire morphs; the client-built items sit in a `wire:ignore`d `<tedi-dropdown-content>` |
| `src/category-search.js` | `categorySearch`, `categorySearchCategory` | The React community category search. React's callbacks become slots and DOM events: `tedi:search` / `tedi:validate-filters` carry `detail.respond(resultOrPromise, getResultCount?)`, which the listener calls synchronously, so sync results skip the loading state as upstream's do. Per-category drafts, results and validation; filter drafts are the form's fields (FormData on submit, `form.reset()` on Clear). The validation slot's rendered content is the app's message, read after Alpine's flush (React reads it in the same commit). Controlled `data-open` / `data-category-id` / `data-minimize-counter` via a MutationObserver. Places the panel like floating-ui's `bottom-start` + `shift` + `size` relative to the root, and moves the bar, panel and live region into the modal for the mobile presentation (restored around a Livewire morph). Focus checks wait for Alpine's x-show, which toggles `display` a frame after the flush. Its method names avoid every name of the dropdown, overlay, modal and form-field scopes nested inside it: a method called from inside one of them resolves `this.x` there first |
| `src/slider.js` | `slider` | The slider's live value (progress fill, `showCurrentValue` label, thumb tooltip text), hover / focus / drag state, `tedi-slider--dragging`, and the thumb tooltip's open and `trackPosition` state, handed to the nested `tediOverlay` with an `x-effect`. A PHP `valueFormatter` arrives as a server-formatted list, one entry per step. The input's `value` / `valueAsNumber` setters are wrapped on that one input so a script write (`x-model`, `wire:model`) re-syncs, since it fires no `input` event; destroy() deletes the instance properties. State names are `slider…`-prefixed, because the nested overlay scope and a consumer's `x-model` both see them |
| `src/top-nav.js` | `topNav` | The top nav's open submenu (`openKey`; with no `open-key`, the first toggle the server marked `data-top-nav-selected`), dismissal (document `mousedown` outside, Escape unless handled or focus is elsewhere, bar links, subitems with focus back to the button), upstream's Tab order through a full-width submenu rendered after the bar (`handleTab`, `handleFocusIn`, ignoring pointer focus), closing a content-width submenu on focus out and fitting it into the viewport via `--_top-nav-submenu-shift`. Private state in a closure |

A new behaviour is a new file in `src/` plus two lines in `tedi.js` (an import
and an `Alpine.data()` call). Do not add a second `Alpine.data()` call site.

**Private state is declared.** Alpine merges nested `x-data` scopes, and an
assignment to a property the object does not declare is written to the nearest
*enclosing* scope that has that key. `tediFormField`'s undeclared `_root` once
overwrote the dock panel's root element this way. Declare every private field
in the returned object (`_root: null`), or keep it in a closure; never assign
an ad hoc property on `this`. Related: in a method called from a child's
directive (`x-on:click` on a cloned button), `this.$el` is that child, not the
root, so a behaviour whose methods query the DOM keeps its root from `init()`.

`npm run build:js` bundles them with **esbuild** into a single classic (IIFE,
non-module, es2017) `dist/tedi.js`. That output is unchanged in kind from
before the split: consumers still load one plain `<script>`, and `dist/` is
committed so Composer consumers never run npm. npm was already required for
the sass build, so esbuild adds a devDependency, not a new prerequisite.

### On-demand modules

A behaviour whose dependency is too large for every page (Quill, for
`tedi:text-editor`) is a **second esbuild entry point**, not part of
`tedi.js`: `resources/js/<name>.js` → `dist/tedi-<name>.js`, built as a
minified ES module (`--format=esm --target=es2020`). The dependency is a
devDependency in `package.json`, bundled into that file. `tedi.js` registers
only a small loader `Alpine.data()` that `import()`s the module the first time
a component initialises, from a URL the Blade component renders with
`Tedi::asset('tedi-<name>.js')` (so it follows `config('tedi.asset_path')`);
a stylesheet the dependency needs is copied to `dist/tedi-<name>.css` and
inserted the same way. `npm run build:js` must leave `tedi.js` free of the
dependency; a test greps for it (`TextEditorComponentsTest`). The module exports
a `mount(root, options, model)` that returns `{ destroy }`. Two rules learnt
from the first one:

- Keep the component's `x-data` expression **identical across renders**. A
  Livewire morph that changes it makes Alpine re-initialise the component,
  which mounts the dependency a second time. Values that change per render go
  in `data-*` attributes; the module observes them with a `MutationObserver`.
- Mark the subtree the dependency builds `wire:ignore`, and carry the live
  server state (`invalid`, `disabled`, ARIA) on an element outside it.

Two consequences worth knowing. The bundle is **comment-stripped**, so the
prose that documents each behaviour lives in `resources/js/` and not in the
shipped file — a banner at the top of `dist/tedi.js` says so. And the modules
are real ES modules: `import`/`export` between them is fine, but nothing may
rely on a shared implicit scope the way the single-IIFE version could.

---

## 9. Definition of done, per component

1. Blade file exists at the mapped path, one root element, `$attributes` merged.
2. Every Angular `input()` is a `@props` entry with the **same default**.
3. Emitted class list matches Angular's `classes()` + `host` bindings exactly
   for every value of every prop union.
4. A parity test exists in `tests/` asserting the class strings (see §10).
5. The component has a story per Angular story export under
   `storybook/resources/views/stories/` (see `storybook/CONTRACT.md`), and a
   variant matrix fixture in `tests/fixtures/matrices/` covering each prop union.

---

## 10. Parity testing

Fidelity is proven by **class-string parity**, not by "it looks right".
For each component, enumerate the cartesian product of its prop unions, render
the Blade component, and assert the class list equals what Angular's `classes()`
would compute.

### NEVER assert class names with `assertStringContainsString()`

Class names are prefixes of one another. `tedi-button--pr` is a **substring of
`tedi-button--primary`**, so a substring assertion reports a class as present
when it is not — and a `assertStringNotContainsString` fails when the class is
genuinely absent. Every such assertion is silently unsound.

Use the token-based helpers on `Tedi\Livewire\Tests\TestCase`, which parse the
`class` attribute and compare exact tokens:

```php
public function test_button_variant_classes(): void
{
    foreach (['primary', 'secondary', 'neutral', 'danger'] as $variant) {
        $html = Blade::render('<tedi:button variant="'.$variant.'">x</tedi:button>');
        $this->assertHasClass('tedi-button--'.$variant, $html);
    }
}

public function test_padding_modifier_is_dropped(): void
{
    $html = Blade::render('<tedi:button icon-end="arrow_forward">x</tedi:button>');
    $this->assertHasClass('tedi-button--pl', $html);
    $this->assertMissingClass('tedi-button--pr', $html);
}
```

Both helpers take an optional third argument to disambiguate when a component
renders several elements with classes:

```php
$this->assertHasClass('tedi-spinner--size-48', $html, on: 'tedi-spinner');
```

`assertStringContainsString()` remains fine for non-class assertions (attribute
values, slot text, `wire:model` presence).

Extract the unions directly from the Angular `export type` declarations — that
is the authoritative list, and it catches variant-name typos mechanically.

---

## 11. Overlay positioning

Angular anchors `dropdown`, `tooltip` and `popover` with CDK Overlay. This
package has no CDK, and — importantly — **TEDI ships no placement CSS**. Its
stylesheet positions nothing: `.tedi-tooltip__container` and
`.tedi-popover__container` are `position: relative`, and every rule that reacts
to placement keys off a `data-placement` attribute to rotate the arrow. The
pane's x/y and the arrow's `left`/`top` are expected to arrive as **inline
styles**. So the placement maths cannot be dropped the way breakpoint props
were — without it the panel renders in the document flow and the arrow points
nowhere.

### The engine

`Alpine.data('tediOverlay')` in `resources/js/src/overlay.js` (with the maths in `src/position.js`) is a **direct port of
`tedi/components/overlay/overlay-position.util.ts`**, not an invention. It keeps
the upstream algorithm's observable behaviour:

| Upstream | Ported |
|---|---|
| `POSITION_MAP` — 12 `side[-align]` placements, each with a ±8px base gap | yes, as `BASE_GAP` + the component's own `offset` |
| `auto` / `auto-start` / `auto-end` — try top, bottom, right, left | yes, first side with room wins |
| `preventOverflow` → append the opposite-direction fallback | yes, flip when the preferred side does not fit and the opposite does |
| `applyHorizontalPush` — horizontal-only shift back into the viewport | yes; the cross axis is deliberately left alone so the panel scrolls with its trigger |
| `calculateArrowOffset`, incl. the `padding + size * 0.7` edge margin | yes, verbatim |
| `getPlacementFromPositionChange` → `data-placement` | yes, as the `side` property |

**Deliberately not ported:** focus trapping inside the panel. Escape-to-close,
outside-click dismissal and focus-return-to-trigger **are** ported — they are
what makes the component usable rather than merely correct.

### The dropdown keyboard layer (`tediDropdown`)

`overlay()` positions and dismisses; it does not know what is inside the panel.
Tooltip and popover need nothing more. The dropdown does, because ARIA's
menu/listbox pattern puts the items outside the tab order and expects the
component to move focus between them — and the port emitted exactly that markup
(`role="menuitem"`, `tabindex="-1"` on every item) while shipping nothing to
drive it, which left keyboard users unable to reach the items at all.

`Alpine.data('tediDropdown')` composes `overlay()` and adds the focus half of
upstream's dropdown, spread across three files there:

| Upstream | Ported |
|---|---|
| `dropdown.component.ts` — `activeIndex`, `updateTabindexes()`, `focusFirst/Last/Active/Next/PrevItem()`, `setActiveToSelectedOrFirst()` | yes |
| `dropdown-item.component.ts` — `@HostListener('keydown')`: Arrow / Home / End / Enter / Space / Tab, and the disabled-`mousedown` guard | yes |
| `dropdown-trigger.directive.ts` — ArrowDown/ArrowUp open-and-focus, Enter/Space on a non-native trigger (#669), the role-derived `aria-haspopup` and open-only `aria-controls` | yes, as `dropdownTrigger` |
| `tabOutOfDropdown` + `getFocusableElements` (`tedi/utils/elements.util.ts`) | yes, verbatim |
| Focus **trap** inside the panel | no — and upstream has none either. Tab leaves the dropdown by design |

Behaviours that are easy to "improve" by accident, and must not be: arrow keys
do **not** wrap at the ends; disabled items keep their roving `tabindex` in a
menu but lose it in a listbox; opening focuses the selected (or first enabled)
item **even when opened by mouse**; focus moves first and the panel closes
second, so focus is never left on a detached element. All four are upstream's.

Angular 9 additions, also ported:

- **`dropdown-role="list"` is not a widget.** No roving `tabindex`, no item key
  handling and no trigger arrow keys; opening focuses the panel's first
  focusable element. Tab is the browser's, Escape stays in `overlay()`.
- **`interactive-content` items.** The `li` is `role="none"`, and the item's
  role, ARIA state and roving `tabindex` live on its first `a[href], button`.
  Every state read goes through that target, so `aria-disabled` and
  `aria-selected` are read off the control, not the `li`.
- **Trigger keys (#669).** A non-native trigger toggles on Enter, and on Space
  at keyup for a press that began on it. A checkbox or radio trigger toggles on
  Enter, which also keeps Enter from submitting its form; Space stays the
  input's native click. Keys from other controls inside the trigger wrapper are
  left alone.
- **Trigger ARIA.** `aria-haspopup` follows the content's role (`menu` /
  `listbox`, nothing for `list`) unless given; `aria-controls` is present only
  while open; a non-native trigger gets `role="button"` / `tabindex="0"` only
  when it has none of its own.
- **Client-set attributes survive a Livewire morph.** The trigger is the
  consumer's own markup, so these attributes are set from JS, and Livewire's
  morph strips attributes the server HTML lacks while `x-init` never re-runs.
  The behaviour re-applies them from `Livewire.hook('morph.updated')` for that
  element only (an ancestor's `updated` fires before its children are patched),
  and unregisters the hook in `destroy()`. `tediSheet`'s trigger and the
  tooltip's `aria-describedby` follow the same rule. Any new JS that decorates
  consumer markup must do the same.

Two divergences, both because Blade has no component instances to query:

1. Angular reads items from `contentChildren(DropdownItemComponent)` and their
   `disabled()` / `value()` signals. The engine reads the DOM instead — the
   registry is `li[tedi-dropdown-item]`, disabled is `aria-disabled="true"`,
   and the listbox selection `setActiveToSelectedOrFirst` keys on is
   `aria-selected="true"`. Those attributes are already emitted, so this adds
   no markup; it does mean **the item template's ARIA is now load-bearing**.
2. Angular binds `keydown` per item; here one delegated listener sits on the
   panel (`x-on:keydown="menuKeydown($event)"`) and resolves the item with
   `closest()`. An anonymous Blade component has nowhere to hang per-instance
   Alpine state, and the handler needs the sibling list anyway.

**Enter/Space call `item.click()`.** Upstream invokes its own `onItemSelect()`;
this port must not, because the item's behaviour lives in the click handlers —
`x-on:click="hide(true)"` and whatever `wire:click` the consumer bound.
Synthesising the click is what keeps keyboard activation and mouse activation
on one path. Any future keyboard layer on a component whose actions are bound
in the template should do the same. The exception is an `interactive-content`
item: its `a[href]` / `button` activates itself on Enter, and preventing the
default would swallow a link's navigation, so Enter is left to the control and
the resulting click bubbles to the item. A disabled item swallows its clicks.

A `menuitemradio` / `menuitemcheckbox` item with `aria-checked="true"` counts
as selected for `setActiveToSelectedOrFirst`, as `aria-selected` does in a
listbox, so opening lands on the checked item (`tedi:category-search`'s menu,
React's `defaultActiveIndex`).

**Escape stays in `overlay()`.** It is already a document-level listener there
that closes and returns focus to the trigger, so neither the trigger's nor the
item's keydown handler re-binds it — a second handler would fire `hide` twice.

**One structural divergence.** CDK re-parents the pane into a
`.cdk-overlay-container` at `<body>`. The Blade panel stays where it was
written and is positioned `fixed` in viewport coordinates. That keeps the markup
a single tree and each component one root element (§6). A `transform`ed
ancestor becomes the containing block of a `fixed` panel, so `position()`
measures where `left: 0; top: 0` actually lands and subtracts it: the panel
still sits on its trigger (a dropdown in a centred `tedi:modal` relies on this).
Only translation is compensated: under a `scale()` ancestor the panel is off.
What stays different is that the panel cannot escape that ancestor's
`overflow` clipping or stacking context. Document that on the component; do
not work around it by re-parenting.

### The markup contract

Every anchored component wires the same three refs, and nothing else:

```blade
{{-- tediDropdown for the dropdown; tooltip and popover use tediOverlay directly. --}}
<tedi-dropdown x-data="tediDropdown({ placement: 'bottom-start', offset: -4, matchTriggerWidth: true })">
    <tedi-dropdown-trigger x-ref="trigger" x-on:click="toggle()"
                           x-on:keydown="triggerKeydown($event)"
                           x-on:keyup="triggerKeyup($event)"
                           x-on:focusout="triggerFocusout($event)"
                           x-init="initTrigger($el, { ariaHaspopup: null, containerId: … })">…</tedi-dropdown-trigger>

    <div class="tedi-dropdown__panel" x-ref="panel" x-show="open" x-cloak
         x-on:keydown="menuKeydown($event)"
         x-bind:data-placement="side">
        <div class="tedi-dropdown__arrow" x-ref="arrow"></div>
        …
    </div>
</tedi-dropdown>
```

- `x-ref="trigger"` — the anchor. `x-ref="panel"` — what gets `position/top/left`.
  `x-ref="arrow"` — optional; gets `left`/`top`.
- `x-show` (not `x-if`): the panel must exist in the DOM with its real class
  list even while closed, per §8.
- `x-cloak` on the panel, so it does not flash before Alpine boots. The rule
  behind it ships in `resources/scss/_alpine.scss` — Alpine provides no
  stylesheet of its own.
- **The panel and its arrow must be phrasing content — use `<span>`, never
  `<div>`.** An overlay trigger is often inline in running text, and `<p>` may
  only contain phrasing content, so the HTML parser auto-closes the paragraph
  and **hoists a `<div>` panel out of the component entirely** — out of the
  Alpine scope with it. The result is a panel whose `open` flips to `true` while
  it stays `display: none` forever, and a paragraph that breaks across two
  lines. Server-rendered HTML is well-formed, so *every class assertion still
  passes*; only a browser reveals it. Pack the wrapper tags with **no whitespace
  between them** — a text node renders as a visible gap inside a `<p>`. The SCSS
  keys on classes rather than elements and the panel is positioned, which
  blockifies it regardless of the `span` default, so nothing is lost.
  (Custom elements like `<tedi-tooltip-content>` are parsed as phrasing content
  already and need no change.)
- `data-placement` is **bound**, so per §4 it must come after
  `$attributes->class()` — as must every other `x-bind`.
- The engine's `offset` is *extra* px on top of the 8px base gap. Upstream
  dropdown replaces the base rather than adding to it (`Math.sign(offsetY) *
  offset`, default 4), so a dropdown passes `offset: -4` to land on the same 4px.
  Tooltip passes its own `offset` (default 4), which upstream adds on top, as
  here. Since Angular 9 (#802) the popover's gap is its own `offset` (default 8)
  plus 12px with an arrow, and it *replaces* the 8px base, so the popover passes
  `offset - 8 + (withArrow ? 12 : 0)` — 20px at the defaults, as before.

Every `tediOverlay` config key is documented at the function in `src/overlay.js`. Do
not add per-component positioning code to a template.

**One exception to "the panel stays where it is written": the map family.**
React's map components portal their floating lists (floating-ui's
`FloatingPortal`), and they sit in a map button group whose vendored CSS keys on
`:first-child` / `:last-child`, so a panel left beside its trigger would break
the strip's corners. `tedi:map-button` and `tedi:map-dropdown` therefore render
the panel inside `<template x-teleport="body">`, placed **inside** the trigger
button (a `<template>` is allowed there; the parser starts a fresh scope in it).
The panel's `x-ref` still resolves, because Alpine follows a teleported element
back to its scope; but `$dispatch` from inside it starts under `<body>`, so the
behaviour dispatches from its root element instead. The server render still
contains the panel with its real class list, inside the template.

### Server-opened panels (`tediFieldOverlay`)

`date-field` and `time-field` render their picker panel under an explicit
`open` prop, so `tediOverlay`'s open state does not fit them. Their panel
carries `tediFieldOverlay` instead: it only places the panel it sits on,
against a sibling `anchor`, with the component's CDK position list (upstream
mounts both through `cdkConnectedOverlay` rather than
`overlay-position.util.ts`). The server writes the first position as an
`absolute` inline-style fallback; the scope replaces it with `fixed`
coordinates.

A close the server did not ask for — Escape, an outside press,
`hideOnScroll` — hides the panel on the client at once (`fieldOverlayHidden`)
and dispatches the component's close event with a `reason`; opening, picking
and every other change are DOM events from `picker-events.js` that the owner
applies and re-renders. **A controlled picker reports intent; it never holds
state.** Anything a Livewire morph would have to reconcile (the open flag, the
value) stays on the server.

**Ids inside a morphed component must be stable.** Livewire's morph matches
elements by `id`, so an id that `Tedi::id()` regenerates on every render makes
the morph replace that element on each round trip, and focus inside it is
lost. Derive such an id from a stable input (`time-field`'s popover id is
hashed from the input id) or restore focus afterwards (`picker-events.js`
does for the calendar header's dropdown triggers).

---

## 12. The `community/` namespace

§1 names `angular/src/tedi/components/**` as the port source. `angular/src/community/**`
is a **second, additive source** and everything above applies to it unchanged:
its components are `ViewEncapsulation.None` too, so their CSS is global and
BEM-classed exactly like `tedi/`'s.

Three things differ, and only these three:

1. **Group mapping.** The community tree's own grouping (`components/buttons`,
   `components/form`, `components/navigation`) maps onto the *existing*
   `resources/scss/components/<group>/` tree — there is no `community/` folder in
   this package. The Blade file follows §2's flattening rule as usual.
2. **Storybook title prefix is `Community/…`, not `TEDI-Ready/…`** — take it
   verbatim from the community story's `title`, as `Community/Form/FormField`
   already does.
3. **Path-only SCSS edits are allowed.** §2 forbids editing vendored SCSS, but a
   community stylesheet may `@use` a `tedi/` one by relative path, and that path
   does not survive the move into `resources/scss/`. Rewrite **only the path**,
   leave every declaration untouched, and note the rewrite in a comment at the
   top of the vendored file so a re-sync knows what to redo. No vendored file
   needs this at present: `floating-button`, the one case, moved into
   `tedi/components/buttons/` in Angular 9 and is vendored from there with its
   `@use` intact.

Not every class this package emits is `tedi-`-prefixed: `print` (and every
button, the header, footer and sidenav) emit core's `no-print` / `show-print`
and `break-*` utilities. That is core's naming, so it ports verbatim; note that
the two class-existence guardrails in `tests/IntegrityTest.php` only harvest
`tedi-*` tokens, so unprefixed classes are covered by parity tests alone. (The
community `table-of-contents` used unprefixed classes; the `tedi/` one that
replaced it in Angular 9 does not.)

### 12.1 When `tedi/` ships a component under a community name

A community component and a newer TEDI-Ready one can share the Angular
selector (and so the Blade tag) while differing in API. `floating-button` and
`table-of-contents` were simply re-ported in place. When the community one is
merely deprecated upstream rather than removed, and the two APIs differ
enough that a re-port would silently break markup, the rule is:

1. The TEDI-Ready component takes the tag (`<tedi:file-dropzone>`).
2. The community one moves to `<tedi:community-<name>>`, markup and props
   unchanged, and its docblock says it is deprecated.
3. If both stylesheets style the same classes, the community sheets load
   scoped under a `data-tedi-community-<name>` attribute on the community
   root, through a glue file (§13.7's technique; an attribute rather than a
   class keeps the community class list as Angular renders it).
4. It is a breaking change: CHANGELOG, README "Upgrading", and both get tests.

Upstream's own `CLAUDE.md` warns that `community/` is "not a reference for TEDI
patterns" — that is a warning about *their* code style, not about the rendered
markup. The port still mirrors the markup and class list exactly, per §4.

---

## 13. The `react/` namespace

§1's table used to rule the React package out as a port source, because CSS
Modules hash its class names. That reasoning holds for the **built dist** and
only for it. In the source it does not:

```scss
/* react/src/tedi/components/content/section/section.module.scss */
.tedi-section { … }
```

```tsx
const SectionBEM = cn(styles['tedi-section'], className);
```

The selectors are written as ordinary BEM, and the TSX looks them up by their
literal name. Hashing happens in the Vite build, downstream of both. A
`*.module.scss` therefore vendors into `resources/scss/` exactly like an Angular
`*.component.scss`, and everything in §§2–11 applies to a React port unchanged.

React is a **third, additive source**, after `tedi/` and `community/`. Use it for
components that exist *only* there — where a component exists in Angular too,
Angular remains the source, because that is what the two other trees were ported
from and re-syncing against two upstreams is how a port drifts.

React's own `community/` tree used to be skipped wholesale. It is now ported on
request, component by component, under the same rules: `dock-panel`,
`card/card-notification` (as `tedi:community-card-notification`, §12.1's
naming, because React's `tedi/` ships its successor under the same name),
`vertical-progress`, `form/category-search` and the map components `resizer`,
`split-pane`, `map-button`, `button-group`, `map-dropdown`, `map-select`,
`edit-actions`, `map-info`, `map-accordion`, `left-panel`, `right-panel`,
`sheet`, `legend`, `map-layer`, `base-map-selection`, `map-preview`,
`carousel`, `comparison`, `scale-bar`, `timeline`, `color-and-icon-picker`
and `directions` are ported: the whole map family. `layout/mobile-nav` stays unported: it is deprecated upstream, and
`<tedi:sidenav.toggle>` already does its job.

Eight things differ, and only these eight.

### 13.1 The token check is the real feasibility gate

Because these styles were never part of the Angular build this package compiles,
nothing guarantees the installed `@tedi-design-system/core` defines the custom
properties they reference. **Before porting, grep core for every `var(--…)` the
stylesheet uses.** `sheet.module.scss` wants the `--sheet-*` tokens
(`--sheet-border`, `--sheet-header-background-brand`, …). Core 6.5 does not
define them and core 6.12 does, so the sheet became portable only with the
6.12 bump. (Angular 10.0.0 has since shipped its own sheet, which is now the
source.) A component whose tokens are missing does not port — and it fails
silently, as an unstyled element rather than a build error.

React's `community/` stylesheets can fail it: the map components depend on
tokens from React's own `community/styles/_map-component.variables.scss`, a
top-level `:root` block that also redefines tokens core owns
(`--drag-indicator-light`, the `--sheet-*` set the Angular sheet reads), so it
can be neither vendored globally nor loaded scoped (§13.7 rule 4). Instead, a
small non-vendored token file defines, with React's values, every token that
any of React's map components reads, that React's file defines and that core
does not; scoped as core scopes themes (`:root` / `.tedi-theme--dark`, plus
React's two width media queries where a value changes), with a header saying
to delete each token once core ships it. `resources/scss/_map-component-tokens.scss`
is the one case, and it already covers all twenty-two map components: a later
map port adds no tokens, only checks. `tests/Components/MapComponentsTest.php`
fails if the file ever defines a token core defines.

Note the names: React's map palette calls itself `--button-primary-*` /
`--button-neutral-*`, but core 6.14 defines no such token (core's buttons read
`--button-main-*`), so defining them restyles nothing outside the map family.

This replaces "are the class names stable" as the question to ask first.

### 13.2 Vendored filenames keep their `.module` suffix

`section.module.scss` is vendored as `section.module.scss`, not
`section.component.scss`. §2's "never edit the copied SCSS" exists so a re-sync
is a plain file copy and a plain diff; renaming the file on the way in defeats
that for no gain. The suffix also reads as the provenance marker it is — a
`.module.scss` under `resources/scss/components/` came from React.

`@use` statements in `resources/scss/index.scss` therefore name the file in full.

### 13.3 `:global` blocks and React-only class names port verbatim, and are dead

React stylesheets occasionally reach outside their module with CSS Modules'
`:global`, and what they reach for is React's *own* class vocabulary — which is
not always Angular's (the example is the React date-time field's sheet, vendored
until Angular 11 shipped its own):

```scss
/* date-time-field.module.scss */
:global .tedi-btn--link .tedi-btn__icon--left { … }
```

React's button is `tedi-btn`; Angular's — and therefore this package's — is
`tedi-button`. Sass compiles the block happily, and the resulting selector
matches nothing.

**Vendor it anyway, unedited, and note it in a comment at the top of the vendored
file.** Rewriting the class name would be inventing a rule TEDI does not ship,
and dropping the block would make the next re-sync diff lie. Where the dead rule
carried something the Blade component actually needs, that belongs in the
component, documented — not in the stylesheet.

The same goes for element selectors that target React's markup. React's `Icon`
is a `<span>`, and a module that styles it as `… > span` misses `tedi:icon`'s
`<tedi-icon>`. There the component renders the icon as a `<span>` carrying
exactly the class list, style and ARIA `tedi:icon` emits for the same props.
`tedi:resizer` and `tedi:split-pane` are the cases. The Angular icon sheet's
`.tedi-icon*` rules are class-based, so nothing is lost.

### 13.4 Storybook titles: verbatim, except for case

Take the React story's `title` as-is, the way §12.2 does for `community/`; a
React `community/` story keeps its `Community/…` title too
(`Community/Layout/DockPanel`), spaces included (`Community/Map components/…`). One
mechanical exception: React's own titles are inconsistently cased —
`TEDI-Ready/…`, `Tedi-Ready/…` and `Tedi-ready/…` all occur. Left alone they
would be three sidebar roots, and on a case-insensitive filesystem (macOS
default) the directories collide outright. **Normalise the case to `TEDI-Ready`,
change nothing else.**

Do not "fix" the rest. `TEDI-Ready/Content/Section` has no `Components/` segment
and `TEDI-Ready/Layout/TopNav` opens a new group beside it; both are upstream's
structure, and mirroring it is a smaller divergence than inventing a tidier one.

A React component with no `*.stories.tsx` (`multi-value-field`) gets no story
directory, and so — because Blast derives everything from directories — does not
appear in Storybook at all. That is the honest outcome; do not write stories
upstream does not have.

### 13.5 React's runtime introspection is wider than Angular's

§5 already says to translate DOM introspection into explicit props. React needs
it more often, because `Children.map` + `cloneElement` is idiomatic there and has
no server-side equivalent at all:

| React pattern | Blade |
|---|---|
| `cloneElement(child, { className })` — `scroll-visibility`, `hash-trigger` | a **wrapper element** carrying the classes, as `choicegroup` already does for an Angular directive |
| `Children.map` over typed children — `top-nav` reading its items to build the mobile nav | an explicit prop or slot; where the derived structure cannot be reconstructed, a documented gap |
| `ResizeObserver` / `useElementSize` measurement — `multi-value-field`'s `+N`, `affix`'s header offset | an explicit prop (`:visible-count`), documented as consumer-supplied |

### 13.6 Labels that Angular has no key for

`lang/*/tedi.php` is generated from Angular's
`src/tedi/services/translation/translations.ts` by `node scripts/generate-lang.cjs`.
React's `providers/label-provider/labels-map.ts` is a superset: it carries keys
for React-only components, in all three languages.

Add the missing keys **under the marked React block at the foot of each language
file**, copied from `labels-map.ts` — all three of `en`, `et` and `ru`, never a
subset and never a translation of your own. A label-map entry that is a function
of a count (`(count) => \`Veel ${count}\``) becomes a `:count` placeholder.

Keep the Angular-generated block above untouched, so regenerating it stays a
mechanical overwrite.

### 13.7 Scoped vendoring

Sometimes a React-only component is built on a React primitive whose stylesheet
**collides** with the Angular one this package already ships under the same
class names. `content/table-card` was the case until Angular 10.0.0 shipped its
own table card, which this package now ports instead (§13: Angular wins where
both exist). The rule and the worked example below are kept from it. Three
components use the technique today: `community-file-dropzone` (§12.1);
`vertical-progress-item`, whose status circle is React's community `Tag` (that
sheet collides with nothing here, but its class names are unprefixed (`.tag`),
so loaded globally it would style any `.tag` on a consumer's page; the same
attribute scoping keeps it inside the item); and `tedi:map-button-group` (its
React module styles the Angular button group's `.tedi-button-group`), with
§12.1's attribute scope on a `display: contents` wrapper, because the module
styles the root class itself and `meta.load-css` only nests selectors as
descendants; see `map-button-group.composition.scss`. The table card's rows were React's
`TextGroupList`, styled by React's `text-group.module.scss`, which also styles
`.tedi-text-group` and `.tedi-text-group--horizontal`, the classes Angular's
`<tedi:text-group>` uses. A global `@use` would restyle every Angular text group
(a `margin-bottom`, flex column lists, and so on).

The answer is to vendor the React sheet verbatim, as usual, and load it **nested
under the consuming component's root class** with `meta.load-css`, from a small
non-vendored glue file:

```scss
/* resources/scss/components/content/table-card/table-card.composition.scss */
@use 'sass:meta';

.tedi-table-card {
  @include meta.load-css('../text-group/text-group.module');
}
```

Every selector in the module gains a `.tedi-table-card ` prefix. The vendored
file stays byte-identical, and its rules apply only inside a table card. Pair it
with a composed Blade component (`<tedi:text-group-list>`) that is documented as
styled **only** inside that root.

This is allowed only when all of the following hold. Check them and write the
evidence into the glue file's header:

1. **The collision is the only obstacle.** Every token passes §13.1, and the
   component cannot just reuse the Angular primitive (its markup differs).
2. **Nothing leaks out.** Compile the stylesheet with and without the glue file
   and diff the two builds. The diff must be additions only, and every added
   selector must contain the scoping class.
3. **Nothing leaks in that changes the result.** Scoping stops React rules
   leaking out. It does not stop the Angular sheet's unscoped rules from also
   matching inside the root. List every class the composed markup shares with
   the Angular CSS and diff the declarations per class. Any Angular property
   that React does not override survives. For the table card, the only overlap
   is `.tedi-text-group--horizontal`: React overrides its `display` and `gap`
   and sets the same `align-items`. Angular's `.tedi-text-group > dt` does not
   match, because React wraps each pair in a row `div`.
4. **No top-level `:root`, `html`, `:global` or `@media print` block** in the
   loaded module. Nested under a class, these turn dead or change meaning.
5. **Specificity ties are resolved by order.** Every scoped selector gains one
   class of specificity. That preserves the module's internal cascade, but it
   can tie with a rule in another module that upstream meant to win. Table
   card's `[class*=…--list][class*=…--horizontal] > [class*=…__row]` gap
   override (0,4,0) now ties the scoped `--list.--horizontal > __row` (0,4,0).
   So the glue file is `@use`d **before** `table-card.module` in `index.scss`.

Do not load a whole React sheet to get one rule from it. The table card also
needs React Card's `tedi-card__content--separator`, but React's
`card.module.scss` styles `.tedi-card` itself, which Angular's card stylesheet
already owns. The card is therefore rendered with Angular's `<tedi:card>` /
`<tedi:card-content>`. The separator's one declaration is restated in the glue
file, scoped to `.tedi-table-card`, under React's class name. That is a
documented divergence in the §13.3 sense, recorded in the component's docblock.

### 13.8 Naming React's map components

React's `community/components/map-components/` is one family of twenty-two
components, and several of its names are taken here by TEDI-Ready components
(`button-group`, `sheet`, `carousel`, `timeline`; `dropdown` and `select` as
the bare names). §12.1 handles one collision at a time; the map family gets
one scheme up front, so no later port has to rename a shipped tag:

1. **Tag:** `map-` + the React directory name, unless that name already
   contains `map`: `map-button`, `map-dropdown`, `map-select`, `map-info`,
   `map-accordion`, `map-layer`, `map-preview` and `base-map-selection` keep
   theirs; `button-group` → `map-button-group`, `edit-actions` →
   `map-edit-actions`, `left-panel` → `map-left-panel`, `right-panel` →
   `map-right-panel`, `sheet` → `map-sheet`, `legend` → `map-legend`,
   `carousel` → `map-carousel`, `comparison` → `map-comparison`, `scale-bar`
   → `map-scale-bar`, `timeline` → `map-timeline`, `color-and-icon-picker`
   → `map-color-and-icon-picker`, `directions` → `map-directions`.
   Subcomponents append to that (`map-left-panel-header`,
   `map-accordion-item`). `resizer` and `split-pane` predate the scheme and
   keep their tags: they are generic, and React's dock panel uses the resizer
   too.
2. **Classes:** React's, verbatim (`tedi-button-group`, `tedi-sheet`,
   `tedi-timeline`). Where they collide with an Angular sheet's classes
   (`button-group`, `sheet`, `timeline` do; nothing else in the family does),
   the React module loads scoped under `data-tedi-map-<name>` (§13.7).
   The scope also stops React's rules leaking out, but not the Angular
   sheet's unscoped rules leaking in: `timeline`'s glue file puts back
   `column-gap`, which the Angular `.tedi-timeline` sets and a flex row
   applies.
3. **SCSS:** vendored under `resources/scss/components/map-components/<React
   directory>/`, file names verbatim (§13.2), and `@use`d in the
   map-components block of `index.scss`. A glue file's name must not share
   its first segment with the module it loads (Sass namespaces collide):
   `map-button-group.composition.scss`, not `button-group.composition.scss`.
4. **Stories:** `Community/Map components/<React title>` (§13.4). React files
   the map button group's stories under `MapButton`, so they live there.
