<?php

/*
 * Backs the TEDI-Ready/Components/Form/TimePicker stories: upstream's two-way
 * `value`, as a Livewire property fed by the picker's
 * `tedi-time-picker-select` (resources/js/src/picker-events.js), which
 * carries the value upstream's selectHour() / selectMinute() / selectSlot()
 * build. `picker` holds the `tedi:time-picker` props, camelCased; `width` the
 * story's wrapper width.
 */

use Illuminate\View\ComponentAttributeBag;
use Livewire\Component;

new class extends Component
{
    public array $picker = [];

    public ?string $value = null;

    public function mount(array $picker = []): void
    {
        $this->value = $picker['value'] ?? null;

        unset($picker['value']);
        $this->picker = $picker;
    }

    public function pick(array $detail): void
    {
        $this->value = $detail['value'] ?? null;
    }

    public function pickerBag(): ComponentAttributeBag
    {
        return new ComponentAttributeBag($this->picker + ['value' => $this->value]);
    }
};
?>

<div wire:tedi-time-picker-select="pick($event.detail)">
    <tedi:time-picker :attributes="$this->pickerBag()" />
</div>
