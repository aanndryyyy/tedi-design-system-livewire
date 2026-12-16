<?php

/*
 * Backs the TEDI-Ready/Content/Calendar stories: the state upstream's
 * `tedi-calendar` keeps in signals — the value, `currentMonth`, `view` and the
 * year page — as Livewire properties, fed by the calendar's DOM events
 * (resources/js/src/picker-events.js): `tedi-calendar-select` (upstream's
 * `select`, carrying the next value for the mode), `-prev` / `-next`,
 * `-view-change` and the header dropdowns' `-month-change` / `-year-change`.
 *
 * `calendar` holds the `tedi:calendar` props, camelCased; `footer` is the
 * footer slot's HTML; `showValue` renders the value as JSON below, as the
 * Multiple Selected Dates story does.
 */

use Illuminate\View\ComponentAttributeBag;
use Livewire\Component;

new class extends Component
{
    public array $calendar = [];

    public ?string $footer = null;

    public bool $showValue = false;

    public mixed $value = null;

    public ?string $currentMonth = null;

    public ?string $view = null;

    public ?int $yearPageStart = null;

    public function mount(array $calendar = []): void
    {
        $this->value = $calendar['value'] ?? null;
        $this->currentMonth = $calendar['currentMonth'] ?? null;
        $this->view = $calendar['view'] ?? null;
        $this->yearPageStart = $calendar['yearPageStart'] ?? null;

        unset($calendar['value'], $calendar['currentMonth'], $calendar['view'], $calendar['yearPageStart']);
        $this->calendar = $calendar;
    }

    public function select(array $detail): void
    {
        $this->value = $detail['date'] ?? null;
    }

    public function navigate(array $detail): void
    {
        $this->currentMonth = $detail['currentMonth'] ?? $this->currentMonth;
        if (array_key_exists('view', $detail)) {
            $this->view = $detail['view'];
        }
        if (array_key_exists('yearPageStart', $detail)) {
            $this->yearPageStart = $detail['yearPageStart'];
        }
    }

    public function calendarBag(): ComponentAttributeBag
    {
        return new ComponentAttributeBag($this->calendar + [
            'value' => $this->value,
            'currentMonth' => $this->currentMonth,
            'view' => $this->view,
            'yearPageStart' => $this->yearPageStart,
        ]);
    }
};
?>

<div
    wire:tedi-calendar-select="select($event.detail)"
    wire:tedi-calendar-prev="navigate($event.detail)"
    wire:tedi-calendar-next="navigate($event.detail)"
    wire:tedi-calendar-view-change="navigate($event.detail)"
    wire:tedi-calendar-month-change="navigate($event.detail)"
    wire:tedi-calendar-year-change="navigate($event.detail)"
>
    <tedi:calendar :attributes="$this->calendarBag()">
        @if ($footer !== null)
            <x-slot:footer>{!! $footer !!}</x-slot:footer>
        @endif
    </tedi:calendar>

    @if ($showValue)
        <tedi:alert type="info" :show-close="false" style="margin-top: 16px;">
            <tedi:text as="pre" modifiers="small" style="margin: 0;">{{ json_encode($value) }}</tedi:text>
        </tedi:alert>
    @endif
</div>
