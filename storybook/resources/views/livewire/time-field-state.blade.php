<?php

/*
 * Backs the TEDI-Ready/Components/Form/TimeField stories: the state upstream's
 * `tedi-time-field` keeps in signals — whether the picker is open, the value,
 * the modal's draft — as Livewire properties, fed by the component's DOM
 * events (resources/js/src/picker-events.js and tediFieldOverlay): the icon
 * (or the input, with `picker-trigger="input"`) opens and closes it, Escape
 * and an outside press close it, the picker writes the value at once
 * (onPickerValueChange(); `closeOnSelect` closes on a committed pick), the
 * clear button empties it, and the modal's Confirm commits the draft. Typed
 * text is committed on `change` (not `wire:model`, which leaves a focused
 * input alone when the server changes the value — Confirm focuses it).
 *
 * `field` holds the `tedi:time-field` props, camelCased; `formField` the
 * wrapping `tedi:form-field`'s (null: no wrapper); `labelProps` / `feedback`
 * the label's and the feedback text's; `closeOnSelect` is upstream's input.
 */

use Illuminate\View\ComponentAttributeBag;
use Livewire\Component;

new class extends Component
{
    public array $field = [];

    public ?array $formField = [];

    public ?string $label = null;

    public array $labelProps = [];

    public ?array $feedback = null;

    public bool $closeOnSelect = false;

    public bool $open = false;

    public ?string $value = null;

    public ?string $draft = null;

    public function mount(array $field = []): void
    {
        $this->open = (bool) ($field['open'] ?? false);
        $this->value = $field['value'] ?? null;
        $this->draft = $field['draft'] ?? null;

        unset($field['open'], $field['value'], $field['draft']);
        $this->field = $field;
    }

    public function openPicker(): void
    {
        $this->open = true;
        $this->draft = null;
    }

    public function closePicker(): void
    {
        $this->open = false;
        $this->draft = null;
    }

    /** onPickerValueChange() / onPickerSelectionCommitted(); in the modal the pick is the draft. */
    public function pick(array $detail, bool $inModal = false): void
    {
        if ($inModal) {
            $this->draft = $detail['value'] ?? null;

            return;
        }

        $this->value = $detail['value'] ?? null;

        if ($this->closeOnSelect && ($detail['committed'] ?? false)) {
            $this->closePicker();
        }
    }

    public function confirm(): void
    {
        $this->value = $this->draft ?? $this->value;
        $this->closePicker();
    }

    public function clear(): void
    {
        $this->value = null;
    }

    public function typed(string $text): void
    {
        $this->value = trim($text) === '' ? null : $text;
    }

    public function fieldBag(): ComponentAttributeBag
    {
        return new ComponentAttributeBag($this->field + [
            'open' => $this->open,
            'value' => $this->value,
            'draft' => $this->draft,
        ]);
    }
};
?>

<div
    wire:tedi-time-field-open="openPicker"
    wire:tedi-time-field-close="closePicker"
    wire:tedi-modal-close="closePicker"
    wire:tedi-time-field-confirm="confirm"
    wire:tedi-time-picker-select="pick($event.detail, $event.target.closest('.tedi-modal') !== null)"
    wire:tedi-time-field-clear="clear"
    x-on:change="$event.target.matches('.tedi-time-field__input') && $wire.typed($event.target.value)"
>
    @if ($formField === null)
        <tedi:time-field :attributes="$this->fieldBag()" />
    @else
        {{-- form-field is a class component: its props are constructor arguments, which an attribute bag does not reach. --}}
        <tedi:form-field
            :size="$formField['size'] ?? null"
            :icon="$formField['icon'] ?? null"
            :clearable="$formField['clearable'] ?? null"
            :disabled="$formField['disabled'] ?? null"
            :invalid="$formField['invalid'] ?? null"
            :valid="$formField['valid'] ?? null"
        >
            @if ($label !== null)
                <x-slot:label>
                    <tedi:form.label :attributes="new \Illuminate\View\ComponentAttributeBag(['for' => $field['inputId'] ?? null] + $labelProps)">{{ $label }}</tedi:form.label>
                </x-slot:label>
            @endif

            <tedi:time-field :attributes="$this->fieldBag()" />

            @if ($feedback !== null)
                <x-slot:feedback>
                    <tedi:feedback-text :attributes="new \Illuminate\View\ComponentAttributeBag($feedback)" />
                </x-slot:feedback>
            @endif
        </tedi:form-field>
    @endif
</div>
