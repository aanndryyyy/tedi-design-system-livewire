<?php

namespace Tedi\Livewire\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Illuminate\View\Factory;
use Tedi\Livewire\View\FieldContext;

/**
 * `tedi:inline-edit` — the second class component (CONVENTIONS.md §5,
 * "Exception: class components"). Its view, the markup and the Angular port
 * notes, is resources/views/components/inline-edit.blade.php.
 *
 * It is a class for the form field's reason: Angular provides the editor's
 * `TEDI_FIELD_CONTEXT` (`childContext`: small, its own surface, no clear
 * button, the row's invalid and disabled), and only a constructor runs before
 * the `control` slot renders. The context travels in this component's data
 * frame under `fieldContext`, where `tedi:text-field` / `tedi:textarea` in the
 * slot find it with Tedi::fieldContext().
 *
 * data() puts only `fieldContext` and the WRITTEN `disabled` / `invalid` in
 * the frame (Angular's context carries those two to the editor), so a
 * descendant's `@aware(['disabled' => …])` sees the row's state and nothing
 * else — never this component's `size`, which would override the editor's
 * small default. The other props reach the view through render() only.
 */
class InlineEdit extends Component
{
    /** Read by the editor; see FieldContext::inlineEdit(). */
    public FieldContext $fieldContext;

    /** The resolved props, handed to the view in render(). */
    private array $props;

    /** The `disabled` / `invalid` the consumer wrote, for descendants' `@aware`. */
    private array $written;

    /** Private, so it never becomes view data. */
    private Factory $viewFactory;

    public function __construct(
        Factory $viewFactory,
        /** Accessible name of the read trigger, announced with the value and the Edit action. Required; trimmed. */
        mixed $label = '',
        /** Read-mode text. Bind it to the editor's value, formatted for display. */
        mixed $displayValue = '',
        /** Text shown when `displayValue` is empty or whitespace-only. */
        mixed $placeholder = '',
        /** default|small — text size and row spacing; the editor defaults to small unless it sets its own. */
        mixed $size = 'default',
        /** Renders the value as plain text with no edit affordance, lined up with editable rows. */
        mixed $readOnly = false,
        /** end|inline — the edit icon at the row's trailing edge, or straight after the value. Hidden while invalid. */
        mixed $editIconPosition = 'end',
        /** Sizes the row to its value instead of filling its container. */
        mixed $fitContent = false,
        /** Renders with the editor open. Initial state only; an editor that starts open does not take focus. */
        mixed $editing = false,
        /** Prevents entry into edit mode and mutes the value. Also applies when a wrapping field is disabled. */
        mixed $disabled = null,
        /** Marks the row invalid. Inherits a wrapping field's invalid state and passes it to the editor. */
        mixed $invalid = null,
        /** Commits on Enter, except in a textarea or combobox, on a button or link, or with Shift held. */
        mixed $closeOnEnter = true,
        /** Exits on Escape. */
        mixed $closeOnEscape = true,
        /** Commits when focus leaves the editor or the overlays it links through aria-controls / aria-owns. */
        mixed $closeOnBlur = true,
        /** Port-only: Escape restores the editor's controls to their values on entry (React's draft semantics). */
        mixed $revertOnCancel = true,
        /** Port-only: on commit, write the first control's value into the read view client-side, before any server render. */
        mixed $syncDisplay = false,
    ) {
        $this->viewFactory = $viewFactory;

        $this->written = array_filter(compact('disabled', 'invalid'), fn ($value) => $value !== null);

        // Angular injects the parent TEDI_FIELD_CONTEXT with skipSelf: a
        // wrapping form field's disabled / invalid apply to the row. This
        // frame is not on the stack yet, so the lookup starts at the parent.
        $parent = $viewFactory->getConsumableComponentData('fieldContext');
        $parent = $parent instanceof FieldContext ? $parent->toArray() : [];

        $disabled = (bool) $disabled || ($parent['disabled'] ?? false);
        $invalid = (bool) $invalid || ($parent['invalid'] ?? false);

        $this->fieldContext = FieldContext::inlineEdit(invalid: $invalid, disabled: $disabled);

        $this->props = [
            'label' => is_string($label) ? trim($label) : '',
            'displayValue' => (string) $displayValue,
            'placeholder' => (string) $placeholder,
            'size' => $size,
            'readOnly' => (bool) $readOnly,
            'editIconPosition' => $editIconPosition,
            'fitContent' => (bool) $fitContent,
            'editing' => (bool) $editing,
            // Not `disabled` / `invalid`: data() carries the WRITTEN values
            // under those names, and the frame's data is merged over these.
            'isDisabled' => $disabled,
            'isInvalid' => $invalid,
            'closeOnEnter' => (bool) $closeOnEnter,
            'closeOnEscape' => (bool) $closeOnEscape,
            'closeOnBlur' => (bool) $closeOnBlur,
            'revertOnCancel' => (bool) $revertOnCancel,
            'syncDisplay' => (bool) $syncDisplay,
        ];
    }

    /**
     * `fieldContext` and `attributes` (parent::data()), plus the written
     * `disabled` / `invalid`. See the class comment.
     */
    public function data()
    {
        return array_merge(parent::data(), $this->written);
    }

    public function render(): View
    {
        return $this->viewFactory->make('tedi::components.inline-edit', $this->props);
    }
}
