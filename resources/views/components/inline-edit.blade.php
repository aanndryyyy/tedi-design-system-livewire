{{--
    TEDI Inline edit.
    Port of angular/src/tedi/components/form/inline-edit/inline-edit.component.{ts,html}
    and inline-edit.directives.ts (Angular 10.0.0), with additions from
    react/src/tedi/components/form/inline-edit/inline-edit.tsx (React 21.0.0).

    Props are constructor parameters of src/View/Components/InlineEdit.php, a
    class component so it can hand the editor Angular's `childContext` before
    the `control` slot renders (CONVENTIONS.md §5). The view receives them
    resolved; `isDisabled` / `isInvalid` already include a wrapping form
    field's state.

    Slots:
      control   the editor — Angular's `ng-template tediInlineEditControl`.
                Any TEDI control with its own accessible label and its own
                binding (`wire:model.live.blur`, `x-model`). `tedi:text-field` and
                `tedi:textarea` read the row's context: small unless they set a
                size, their own surface, the row's invalid / disabled, no clear
                button.
      value     optional custom read view — `ng-template tediInlineEditValue`
                (tags, a status badge). Without it the read view is
                `display-value`, or `placeholder` while that is blank.
      (default) feedback text (`tedi:feedback-text`), linked to the trigger
                and, by tediInlineEdit, to the editor's control.

    Saving with Livewire: put `wire:model.live.blur` (or `.live`) on the
    control and bind `display-value` to the same property. Commit blurs the
    control, which sends the changed value; the server render then shows it.
    Escape restores the control's value on entry first (`revert-on-cancel`),
    so the blur that follows finds nothing dirty and sends nothing. (On
    Livewire 4 a bare `wire:model.blur` only updates the client.)

    Divergences:

    * The editor is server-rendered and `x-show`n, not created on entry and
      destroyed on exit: the control must exist for `wire:model` and keeps its
      state across a Livewire morph. Static markup shows the trigger (or the
      editor, with `editing`); the other one is `display: none`.
    * `output()`s are DOM events dispatched on the root (CONVENTIONS.md §7
      item 2): `tedi-inline-edit:edit-start`, `tedi-inline-edit:edit-commit`,
      `tedi-inline-edit:edit-cancel`.
    * `editing` is the initial state only (no `[(editing)]` two-way binding).
      `startEditing()`, `commitEdit()` and `cancelEdit()` are reachable from
      markup inside the editor (a Save button: `x-on:click="commitEdit()"`).
    * `revert-on-cancel` (default true) and `sync-display` (default false) are
      port additions, see tediInlineEdit. Angular leaves the revert to an
      `editCancel` handler and re-renders the read view from the binding.
    * `tedi-inline-edit--editing` and `tedi-inline-edit__feedback` are dropped:
      upstream emits them, the vendored SCSS has no rule for either
      (CONVENTIONS.md §4). The feedback wrapper keeps its id.
    * Overlays: upstream also treats CDK overlay panes opened during the edit
      as part of the editor. Here panels stay where they are written (inside
      the row), so only the aria-controls / aria-owns tracking is ported.
    * React's Escape-closes-an-open-menu-first (`[aria-expanded="true"]`
      target) and its `aria-invalid` on the editor's control are added.
--}}
@php
    $hasValue = trim($displayValue) !== '';
    $displayText = $hasValue ? $displayValue : $placeholder;
    $hasValueSlot = isset($value) && $value->isNotEmpty();
    $hasControl = isset($control) && $control->isNotEmpty();
    $hasFeedback = $slot->isNotEmpty();
    $feedbackId = \Tedi\Livewire\Tedi::id('tedi-inline-edit-feedback');
    $action = __('tedi::tedi.inline-edit.edit');

    // triggerLabel()
    $spoken = trim($displayText);
    $triggerLabel = implode(', ', array_filter([
        $label !== '' && $spoken !== '' ? $label.': '.$spoken : ($label !== '' ? $label : $spoken),
        $action,
    ], fn ($part) => $part !== ''));

    $isEditing = $editing && ! $readOnly && $hasControl;

    $config = [
        'editing' => $isEditing,
        'closeOnEnter' => $closeOnEnter,
        'closeOnEscape' => $closeOnEscape,
        'closeOnBlur' => $closeOnBlur,
        'revertOnCancel' => $revertOnCancel,
        'syncDisplay' => $syncDisplay && ! $hasValueSlot,
        'label' => $label,
        'placeholder' => $placeholder,
        'action' => $action,
    ];
@endphp

<tedi-inline-edit
    {{ $attributes->class([
        'tedi-inline-edit',
        'tedi-inline-edit--small' => $size === 'small',
        'tedi-inline-edit--fit-content' => $fitContent,
        'tedi-inline-edit--icon-end' => $editIconPosition === 'end',
        'tedi-inline-edit--invalid' => $isInvalid,
    ]) }}
    x-data="tediInlineEdit(@js($config))"
    x-on:keydown="handleKeydown($event)"
>
    @if ($readOnly)
        <span class="tedi-inline-edit__static">
            <span @class([
                'tedi-inline-edit__value',
                'tedi-inline-edit__value--placeholder' => ! $hasValue && ! $hasValueSlot,
            ])>@if ($hasValueSlot){{ $value }}@else{{ $displayText }}@endif</span>
        </span>
    @else
        @if ($hasControl)
            <div
                class="tedi-inline-edit__editor"
                x-show="editing"
                @unless ($isEditing) style="display: none" @endunless
            >
                {{ $control }}
            </div>
        @endif
        <button
            type="button"
            class="tedi-inline-edit__trigger"
            @disabled($isDisabled)
            aria-label="{{ $triggerLabel }}"
            @if ($hasFeedback) aria-describedby="{{ $feedbackId }}" @endif
            x-show="! editing"
            @if ($isEditing) style="display: none" @endif
            x-on:click="startEditing()"
        >
            <span @class([
                'tedi-inline-edit__value',
                'tedi-inline-edit__value--placeholder' => ! $hasValue && ! $hasValueSlot,
            ])>@if ($hasValueSlot){{ $value }}@else{{ $displayText }}@endif</span>
            @unless ($isInvalid)
                <tedi:icon class="tedi-inline-edit__icon" name="edit" :size="18" color="inherit" />
            @endunless
        </button>
    @endif

    <div id="{{ $feedbackId }}">
        {{ $slot }}
    </div>
</tedi-inline-edit>
