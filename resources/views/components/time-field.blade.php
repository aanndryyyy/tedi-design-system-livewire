{{--
    TEDI Time Field — DOCUMENTED SUBSET.
    Port of angular/src/tedi/components/form/time-field/{time-field.component.ts,html}

    Angular's selector `tedi-time-field` is an element selector, but the vendored
    SCSS has no `tedi-time-field { … }` element rule — it styles `.tedi-time-field`
    only. Per the batch ruling this maps to a <div> carrying the host class.

    `{{ $attributes }}` goes on the inner <input>, not the root: this component
    exists so `wire:model` binds to a real form control (CONVENTIONS.md §6's
    native-control carve-out; precedent select.blade.php). The wrapper divs carry
    static classes.

    Divergences:
    - **The popover.** Angular wraps the field in `<tedi-popover>` (`position`
      `bottom-end`, `bottom-start` for the input trigger; `preventOverflow`;
      no arrow), whose panel is `.tedi-popover__container` (`role="dialog"`,
      labelled by the field, `data-placement`) around a
      `<tedi-popover-content maxWidth="none">`. Here the panel renders under
      an explicit `open` prop with the same markup, and the bundled
      `tediFieldOverlay` places it (resources/js/src/field-overlay.js) with
      the popover's CDK position list — the preferred position, the other
      alignment below, then both above — its 8px `offset`, and its horizontal
      push back into the viewport. The inline styles are the no-JS fallback:
      `absolute`, below the field at the preferred alignment. The trigger
      directive's `tabindex="-1"` / `[tedi-popover-trigger]` and the
      focus-forwarding into the input are runtime and not emitted; the
      field carries the `<id>_trigger` id the panel is labelled by.
    - **The modal branch** (`time-picker-modal.component.*`). `modal` takes
      `true`, `false` or a breakpoint name (`sm`|`md`|`lg`|`xl`), default `md`
      as upstream: the modal below that breakpoint, the popover from it up.
      A breakpoint name is resolved in the browser by `tediTimeField`
      (resources/js/src/date-field.js), exactly as `tedi:date-field`'s is — a
      deliberate exception to CONVENTIONS.md §7 item 1, because the choice is
      between two whole branches. Both branches render under `open`; the
      popover is `x-show`n off `modalActive` and the modal's `open` follows it.
      Without JS the popover shows. The field's own markup stays the popover
      branch's: the `__popover` wrapper and `__field--button-trigger`, which
      upstream drops in modal mode, change nothing visible (the wrapper's
      `tedi-popover` class follows `modalActive` anyway), and the icon's
      `aria-haspopup` / `aria-expanded` follow `modalActive`.
      The modal composes `tedi:modal` (size `small`, width `sm`, position
      `center`; upstream's `maxWidth: var(--tedi-containers-03)` becomes an
      inline `--_tedi-modal-max-width` on the host), `tedi:modal-header` with
      the `time-field.modal-title` `<h2>`, `tedi:modal-content` with the time
      picker, and `tedi:modal-footer` with Cancel / Confirm. Upstream opens it
      through `ModalService`; the standalone host carries
      `tedi-time-picker-modal` with the standalone size classes, and its
      `<form class="tedi-time-picker-modal__form">` (unstyled) is not
      rendered: it would nest inside a consumer's form. Its submit-on-Enter is
      ported instead: Enter on anything but a button or the picker confirms.
      The selection is an explicit `draft` prop, as date-field's: the picker
      shows `draft`, falling back to `value`. Confirm dispatches a bubbling
      `tedi-time-field-confirm`, closes and focuses the input, as upstream;
      every other close goes through `tediModal`'s cancelable
      `tedi-modal-close`. `$attributes` sit on the <input>, which neither event
      passes through — listen on an element around the field.
      `fullscreen` is declared but INERT, for the reason date-field's is:
      Angular 10.1.0-rc.4 still styles fullscreen only on the `ModalService`
      pane (`.tedi-modal-dialog--fullscreen[-<bp>]`), and the standalone
      `.tedi-modal` has no fullscreen rule.
    - **`useNativePicker` is dropped** (breakpoint prop, §7 item 1). The input is
      therefore always `type="text"`; the `type="time"` branch is unreachable.
    - `closeOnSelect` is dropped: runtime behaviour with no markup effect.
    - Angular 10's `name` and `required` inputs (#801) need no props here: both
      are plain attributes, and `$attributes` already lands on the <input>.
    - `output()`s are not re-emitted as such; blur-time normalisation of typed
      input (`9:5` → `09:05`) is JS and is not ported (§7 item 2, §8). The
      clock icon (and the input with `picker-trigger="input"`) dispatch a
      bubbling `tedi-time-field-open` (`detail.trigger`) while closed and
      `tedi-time-field-close` (`detail.reason`) while open; Escape and an
      outside press hide the popover and dispatch `tedi-time-field-close`
      (`'escape'` / `'outside'`), Escape returning focus to the input; the
      clear button dispatches `tedi-time-field-clear`, and the picker its
      `tedi-time-picker-select` (resources/js/src/picker-events.js). The
      owner sets `open` / `value` from them.
    - `open` is an explicit prop standing in for Angular's `popover().isOpen()`
      runtime signal (CONVENTIONS.md §5).
    - `value` is emitted as a `value` attribute only when non-empty — an
      unconditional `value=""` would blank a `wire:model`-bound field on the
      initial server render.
    - `aria-invalid` follows Angular's `invalid() || null`: present as `"true"`
      when invalid, absent otherwise. `aria-expanded` likewise
      (`popoverIsOpen() || null`).
    - THE FIELD CONTEXT (Angular 8.0's `TEDI_FIELD_CONTEXT`), resolved exactly
      as in date-field.blade.php — from what the consumer wrote on the nearest
      enclosing `tedi:form-field` (`Tedi::fieldContext()`), with form-field's
      defaults applied:
        - `size`: own → the form-field's → `default`; emitted as
          `tedi-time-field--small|large` on the root.
        - `clearable`: own → the form-field's → `true` (9.0, #572). The own
          prop's default is now null, not `true`, so it can inherit.
        - `invalid` / `disabled`: own, or the form-field's. `valid`: the
          form-field's.
        - `.tedi-time-field__field` paints the surface (`tedi-field-surface`
          and its `--invalid|--valid|--disabled` modifiers) unless the
          form-field has an `icon`, which makes it render a box that owns the
          surface. The time field owns its clear button, so it never asks the
          wrapper for one.
    - The clear button no longer carries `disabled` (9.0): a disabled field
      hides it instead (`showClear()` gained `!isDisabled()`).
--}}
@props([
    /** Id for the <input>, also used for the label's `for`. Auto-generated (Tedi::id()) when omitted. */
    'inputId' => null,
    /** Selected time in `HH:mm` format. */
    'value' => null,
    /** Placeholder shown when the input is empty. */
    'placeholder' => null,
    /** Marks the field invalid: `aria-invalid="true"` and the error surface. Combines with the form-field's `invalid`. */
    'invalid' => false,
    /** Disables interaction. Also suppresses the popover branch, as in Angular. Combines with the form-field's `disabled`. */
    'disabled' => false,
    /** default|small — overrides the wrapping form-field's size. Null inherits it (else `default`). */
    'size' => null,
    /** Show a clear button when the field has a value. Null inherits the form-field's `clearable` (else true). */
    'clearable' => null,
    /** scroll|slots|dropdown|none — `none` renders just the input with no picker UI. */
    'pickerVariant' => 'scroll',
    /** button|input — what opens the picker: only the icon, or also the input. */
    'pickerTrigger' => 'button',
    /** Predefined `HH:mm` strings for the `slots` and `dropdown` picker variants. */
    'timeSlots' => [],
    /** Grid columns for the `slots` picker variant. */
    'columns' => 3,
    /** Show the radio indicator dot on each card in the `slots` picker variant. */
    'showSlotIndicator' => false,
    /** Minute step for the `scroll` picker variant. */
    'minuteStep' => 1,
    /** Whether the picker panel is shown. Stands in for Angular's popover open state. */
    'open' => false,
    /** Open the picker in a modal: true always, false never, sm|md|lg|xl → modal below that breakpoint (resolved in the browser). */
    'modal' => 'md',
    /** Upstream: make the modal fullscreen (true|false|breakpoint). INERT — the standalone modal has no fullscreen rule; see the header comment. */
    'fullscreen' => false,
    /** The modal's uncommitted selection (`HH:mm`). Null → the modal's picker shows `value`. */
    'draft' => null,
])

@php
    // Unconditional: the id is referenced on every render path (CONVENTIONS.md §5,
    // precedent select.blade.php).
    $inputId = $inputId ?? \Tedi\Livewire\Tedi::id('tedi-time-field');

    $hasValue = $value !== null && $value !== '';

    // TEDI_FIELD_CONTEXT (Tedi::fieldContext): the nearest form-field's state.
    // Registered without `reset`: the time field owns its clear button.
    $fieldContext = \Tedi\Livewire\Tedi::fieldContext($__env, [
        'value' => $hasValue ? $value : null,
        'disabled' => (bool) $disabled,
        'invalid' => (bool) $invalid,
    ]);
    $disabled = (bool) $disabled || (bool) ($fieldContext['disabled'] ?? false);
    $invalid = (bool) $invalid || (bool) ($fieldContext['invalid'] ?? false);
    $isValid = (bool) ($fieldContext['valid'] ?? false);
    $resolvedSize = $size ?? ($fieldContext['size'] ?? 'default');
    $paintsSurface = ! ($fieldContext['ownsSurface'] ?? false);
    $clearableResolved = $clearable !== null ? (bool) $clearable : ($fieldContext['clearable'] ?? true);

    // controlDescribedBy() (Angular 10, #801): own ids first, then the ones the
    // wrapping form-field pushes, de-duplicated — as text-field.blade.php.
    $describedBy = array_values(array_unique(array_merge(
        preg_split('/\s+/', trim((string) $attributes->get('aria-describedby', '')), -1, PREG_SPLIT_NO_EMPTY),
        $fieldContext['describedBy'] ?? [],
    )));

    // hasPicker(): useNativePicker is dropped, so it reduces to the variant check.
    $hasPicker = $pickerVariant !== 'none';
    // useMobileModal(): true | false | a breakpoint name resolved in the browser.
    $modalMode = ! $hasPicker ? false : match (true) {
        $modal === true, $modal === 'true' => true,
        is_string($modal) && in_array($modal, ['sm', 'md', 'lg', 'xl'], true) => $modal,
        default => false,
    };
    $modalBreakpoint = is_string($modalMode) ? $modalMode : null;
    // usePopover(): a picker, not always the modal, and not disabled. With a
    // breakpoint `modal` the popover markup renders and `modalActive` decides.
    $usePopover = $hasPicker && $modalMode !== true && ! $disabled;
    $inputIsTrigger = $pickerTrigger === 'input' && $hasPicker;

    // popoverPosition(), then toConnectedPositions(…, preventOverflow: true):
    // the other alignment on the same side, then the opposite side with the
    // preferred alignment and with the other one.
    $popoverAlign = $inputIsTrigger ? 'start' : 'end';
    $popoverOpposite = $popoverAlign === 'start' ? 'end' : 'start';
    // Derived from the input's id, not random per render: a Livewire morph
    // matches elements by id, and a new one would replace the field (and drop
    // the focus on its icon) on every round trip.
    $popoverId = 'tedi-time-field-popover-'.substr(md5($inputId), 0, 8);
    $overlayConfig = [
        'anchor' => '.tedi-time-field__field',
        'positions' => ['bottom-'.$popoverAlign, 'bottom-'.$popoverOpposite, 'top-'.$popoverAlign, 'top-'.$popoverOpposite],
        'gap' => 8,
        'push' => true,
        // Escape / outside press: closePopover() lands focus on the input; on
        // open, the picker's focusActiveItem().
        'closeEvent' => "tedi-time-field-close",
        'host' => ".tedi-time-field",
        'returnFocus' => ".tedi-time-field__input",
        'initialFocus' => '[data-unit="hour"]|.tedi-time-picker input:checked|.tedi-time-picker input:not([disabled])|.tedi-time-picker [role="option"][tabindex="0"]',
    ];
    $modalTitleId = $modalMode !== false ? \Tedi\Livewire\Tedi::id('tedi-time-field-modal-title') : null;

    $showClear = $hasValue && $clearableResolved && ! $disabled;

    $fieldClasses = [
        'tedi-time-field__field',
        'tedi-time-field__field--button-trigger' => $usePopover && ! $inputIsTrigger,
        'tedi-field-surface' => $paintsSurface,
        'tedi-field-surface--invalid' => $paintsSurface && $invalid,
        'tedi-field-surface--valid' => $paintsSurface && $isValid,
        'tedi-field-surface--disabled' => $paintsSurface && $disabled,
    ];

    $iconClasses = ['tedi-time-field__icon'];
    if ($open) {
        $iconClasses[] = 'tedi-time-field__icon--open';
    }

    $iconLabel = __('tedi::tedi.time-field.select-time');
@endphp

<div @class([
    'tedi-time-field',
    'tedi-time-field--small' => $resolvedSize === 'small',
    'tedi-time-field--large' => $resolvedSize === 'large',
]) @if ($modalBreakpoint !== null) x-data="tediTimeField({ modal: '{{ $modalBreakpoint }}' })" @endif @if ($inputIsTrigger) data-picker-trigger="input" @endif>
    {{-- The popover wrapper only exists in the popover branch; Angular renders a
         bare field div otherwise, and `.tedi-time-field__popover` is a flex box
         that would change the layout if emitted unconditionally. --}}
    @if ($usePopover)
    {{-- `<tedi-popover class="tedi-time-field__popover">`, host class
         included (`.tedi-time-field__popover`'s `display: flex` wins over its
         `inline-flex`). Upstream renders no wrapper in the modal branch, so a
         breakpoint `modal` drops the popover class while the modal is active. --}}
    <div
        class="tedi-popover tedi-time-field__popover"
        @if ($open) style="position: relative" @endif
        @if ($modalBreakpoint !== null) x-bind:class="{ 'tedi-popover': ! modalActive }" @endif
    >
    @endif

        <div @class($fieldClasses) @if ($usePopover) id="{{ $popoverId }}_trigger" @endif>
            <input
                inputmode="numeric"
                type="text"
                @disabled($disabled)
                @if ($inputIsTrigger) readonly @endif
                {{ $attributes->except('aria-describedby')->class(['tedi-time-field__input'])->merge(array_filter([
                    'id' => $inputId,
                    'value' => $hasValue ? $value : null,
                    'placeholder' => ($placeholder !== null && $placeholder !== '') ? $placeholder : null,
                    'aria-invalid' => $invalid ? 'true' : null,
                    'aria-describedby' => $describedBy !== [] ? implode(' ', $describedBy) : null,
                ], fn ($v) => $v !== null)) }}
            />

            <div class="tedi-time-field__actions">
                @if ($showClear)
                    <tedi:closing-button
                        size="small"
                        class="tedi-time-field__clear"
                        :icon-size="18"
                        :aria-label="__('tedi::tedi.time-field.clear')"
                    />
                    <tedi:separator axis="vertical" size="1rem" />
                @endif

                @if ($usePopover)
                    <tedi:button
                        type="button"
                        variant="neutral"
                        size="small"
                        :class="implode(' ', $iconClasses)"
                        :aria-label="$iconLabel"
                        :aria-expanded="$open ? 'true' : null"
                        aria-haspopup="dialog"
                        :x-bind:aria-haspopup="$modalBreakpoint !== null ? 'modalActive ? null : \'dialog\'' : null"
                        :x-bind:aria-expanded="$modalBreakpoint !== null && $open ? 'modalActive ? null : \'true\'' : null"
                    >
                        <tedi:icon name="schedule" color="inherit" size="inherit" />
                    </tedi:button>
                @elseif ($hasPicker)
                    <tedi:button
                        type="button"
                        variant="neutral"
                        size="small"
                        class="tedi-time-field__icon"
                        :aria-label="$iconLabel"
                        :disabled="(bool) $disabled"
                    >
                        <tedi:icon name="schedule" color="inherit" size="inherit" />
                    </tedi:button>
                @else
                    <span class="tedi-time-field__icon tedi-time-field__icon--static" aria-hidden="true">
                        <tedi:icon name="schedule" color="inherit" size="inherit" />
                    </span>
                @endif
            </div>
        </div>

        @if ($usePopover && $open)
            {{-- `.tedi-popover__container` around `<tedi-popover-content>`, as
                 `<tedi-popover>` renders it. tediFieldOverlay places it (see the
                 header); the inline styles are the no-JS fallback. --}}
            <div
                id="{{ $popoverId }}"
                class="tedi-popover__container"
                role="dialog"
                tabindex="-1"
                aria-labelledby="{{ $popoverId }}_trigger"
                data-placement="bottom"
                style="position: absolute; top: calc(100% + 8px); {{ $popoverAlign === 'start' ? 'left' : 'right' }}: 0"
                x-data="tediFieldOverlay(@js($overlayConfig))"
                x-bind:data-placement="fieldOverlaySide"
                x-show="{{ $modalBreakpoint !== null ? '! modalActive && ' : '' }}! fieldOverlayHidden"
            >
                <tedi:popover-content class="tedi-time-field__popover-content" max-width="none">
                    <tedi:time-picker
                        :value="$value"
                        :variant="$pickerVariant"
                        :time-slots="$timeSlots"
                        :columns="$columns"
                        :show-slot-indicator="(bool) $showSlotIndicator"
                        :minute-step="$minuteStep"
                    />
                </tedi:popover-content>
            </div>
        @endif

    @if ($usePopover)
    </div>
    @endif

    @if ($open && $hasPicker && ! $disabled && $modalMode !== false)
        {{-- time-picker-modal.component.html. `modal=true`: open now. A
             breakpoint name: rendered closed, and opened by tediTimeField's
             `modalActive` once Alpine runs (popover fallback without JS). --}}
        <tedi:modal
            class="tedi-time-picker-modal"
            size="small"
            width="sm"
            position="center"
            style="--_tedi-modal-max-width: var(--tedi-containers-03)"
            :open="$modalMode === true"
            :aria-labelledby="$modalTitleId"
            :x-effect="$modalBreakpoint !== null ? 'modalActive ? show() : close()' : null"
            x-on:keydown.enter="if ($event.target.tagName !== 'BUTTON' && ! $event.target.closest('.tedi-time-picker')) { $event.preventDefault(); $refs.timeFieldConfirm.click() }"
        >
            <tedi:modal-header>
                <h2 id="{{ $modalTitleId }}">{{ __('tedi::tedi.time-field.modal-title') }}</h2>
            </tedi:modal-header>
            <tedi:modal-content class="tedi-time-picker-modal__content">
                <tedi:time-picker
                    :value="$draft ?? $value"
                    :variant="$pickerVariant"
                    :time-slots="$timeSlots"
                    :columns="$columns"
                    :show-slot-indicator="(bool) $showSlotIndicator"
                    :minute-step="$minuteStep"
                />
            </tedi:modal-content>
            <tedi:modal-footer>
                <tedi:button type="button" variant="secondary" x-on:click="requestClose('programmatic')">
                    {{ __('tedi::tedi.time-field.cancel') }}
                </tedi:button>
                {{-- Backticks, not quotes: the event name is not a class, and
                     IntegrityTest harvests quoted 'tedi-…' literals as classes. --}}
                <tedi:button
                    type="button"
                    x-ref="timeFieldConfirm"
                    x-on:click="$dispatch(`tedi-time-field-confirm`); close(); setTimeout(() => document.getElementById({{ \Illuminate\Support\Js::from($inputId) }})?.focus({ preventScroll: true }))"
                >
                    {{ __('tedi::tedi.time-field.confirm') }}
                </tedi:button>
            </tedi:modal-footer>
        </tedi:modal>
    @endif
</div>
