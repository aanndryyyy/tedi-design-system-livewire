<?php

/*
 * Backs the TEDI-Ready/Components/Form/DatePicker stories: the state the
 * deprecated Angular `tedi-date-picker` keeps in signals — whether the
 * popover is open, `selected`, `month`, `currentView` and `yearPageIndex` —
 * as Livewire properties, fed by the component's DOM events
 * (resources/js/src/picker-events.js, tediFieldOverlay). The handlers are
 * upstream's: selectDay() with `closeOnSelect` (true by default),
 * clearInput(), onInputBlur()'s parse, and the navigation state the server
 * already computed into each control (`tedi-date-picker-navigate`).
 *
 * `picker` holds the `tedi:date-picker` props, camelCased.
 */

use App\Support\StoryDates;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Component;

new class extends Component
{
    public array $picker = [];

    public bool $open = false;

    public ?string $selected = null;

    public ?string $month = null;

    public string $currentView = 'calendar-grid';

    public int $yearPageIndex = 0;

    public function mount(array $picker = []): void
    {
        $this->open = (bool) ($picker['open'] ?? false);
        $this->selected = $picker['selected'] ?? null;
        $this->month = $picker['month'] ?? StoryDates::anchor($this->selected);
        $this->currentView = $picker['currentView'] ?? 'calendar-grid';
        $this->yearPageIndex = (int) ($picker['yearPageIndex'] ?? 0);

        unset($picker['open'], $picker['selected'], $picker['month'], $picker['currentView'], $picker['yearPageIndex']);
        $this->picker = $picker;
    }

    public function openCalendar(): void
    {
        $this->open = true;
    }

    public function closeCalendar(): void
    {
        $this->open = false;
    }

    /** selectDay(), then closeCalendar() (closeOnSelect). */
    public function select(string $date): void
    {
        $this->selected = $date;
        $this->month = StoryDates::anchor($date);
        $this->closeCalendar();
    }

    public function navigate(?array $detail): void
    {
        if ($detail === null) {
            return;
        }

        $this->month = $detail['month'] ?? $this->month;
        $this->currentView = $detail['view'] ?? $this->currentView;
        $this->yearPageIndex = (int) ($detail['yearPageIndex'] ?? $this->yearPageIndex);
    }

    public function clear(): void
    {
        $this->selected = null;
    }

    /** onInputBlur(): a valid, enabled d.m.Y date is selected; anything else keeps the selection. */
    public function typed(string $text): void
    {
        if (trim($text) === '') {
            $this->selected = null;

            return;
        }

        $day = StoryDates::parse($text);
        if ($day !== null && ! in_array($day, $this->picker['disabledDays'] ?? [], true)) {
            $this->selected = $day;
            $this->month = StoryDates::anchor($day);
        }
    }

    public function pickerBag(): ComponentAttributeBag
    {
        return new ComponentAttributeBag($this->picker + [
            'open' => $this->open,
            'selected' => $this->selected,
            'month' => $this->month,
            'currentView' => $this->currentView,
            'yearPageIndex' => $this->yearPageIndex,
        ]);
    }
};
?>

<div
    wire:tedi-date-picker-open="openCalendar"
    wire:tedi-date-picker-close="closeCalendar"
    wire:tedi-date-picker-select="select($event.detail.date)"
    wire:tedi-date-picker-clear="clear"
    wire:tedi-date-picker-navigate="navigate($event.detail)"
    wire:tedi-date-picker-month-select="navigate($event.detail.navigate)"
    wire:tedi-date-picker-year-select="navigate($event.detail.navigate)"
    wire:tedi-date-picker-input="typed($event.detail.value)"
>
    <tedi:date-picker :attributes="$this->pickerBag()" />
</div>
