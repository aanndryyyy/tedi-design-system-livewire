<?php

/*
 * Backs the TEDI-Ready/Components/Form/DateTimeField stories: the state
 * React's `DateTimeField` keeps in `useState` — `open`, the value, `step`,
 * the calendar's month / view / year page — as Livewire properties, fed by
 * the component's DOM events (resources/js/src/picker-events.js,
 * tediFieldOverlay) and its calendar's and time pickers'. The handlers are
 * upstream's: handleIconClick(), handleCalendarSelect() (the picked day keeps
 * the current time, or the first available slot — pickTimeForDate()),
 * handleTimeSelect() / handleRangeTimeSelect() (a slot pick closes the
 * multi-step popup), setStep(), the clear button and handleInputChange()'s
 * parse. The input text is formatValue(): `dd.mm.yyyy HH:mm`, a range joined
 * with " – ".
 *
 * `field` holds the `tedi:date-time-field` props, camelCased.
 */

use App\Support\StoryDates;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Component;

new class extends Component
{
    public array $field = [];

    public bool $open = false;

    public mixed $value = null;

    public string $step = 'date';

    public ?string $currentMonth = null;

    public ?string $view = null;

    public ?int $yearPageStart = null;

    public function mount(array $field = []): void
    {
        $this->open = (bool) ($field['open'] ?? false);
        $this->value = $field['value'] ?? null;
        if ($this->value === null && ($field['mode'] ?? 'single') === 'single' && filled($field['display'] ?? null)) {
            $this->value = $this->parse((string) $field['display']);
        }
        $this->step = $field['step'] ?? 'date';
        $this->currentMonth = $field['currentMonth'] ?? StoryDates::anchor($this->dateOf($this->anchorValue()));

        unset($field['open'], $field['value'], $field['display'], $field['step'], $field['currentMonth'], $field['view'], $field['yearPageStart']);
        $this->field = $field;
    }

    private function isRange(): bool
    {
        return ($this->field['mode'] ?? 'single') === 'range';
    }

    private function anchorValue(): ?string
    {
        return is_array($this->value) ? ($this->value['from'] ?? null) : $this->value;
    }

    private function dateOf(?string $value): ?string
    {
        return $value ? substr($value, 0, 10) : null;
    }

    private function timeOf(?string $value): string
    {
        return $value && preg_match('/(\d{2}:\d{2})$/', $value, $m) ? $m[1] : '00:00';
    }

    /** pickTimeForDate(): keep the time if it is a slot, else the first slot. */
    private function pickTime(string $previous): string
    {
        $slots = $this->field['availableTimes'] ?? [];

        return $slots === [] || in_array($previous, $slots, true) ? $previous : $slots[0];
    }

    /** parseDateTimeText(): `d.m.yyyy HH:mm`. */
    private function parse(string $text): ?string
    {
        if (! preg_match('/^\s*(\S+)\s+(\d{2}):(\d{2})\s*$/', $text, $m) || (int) $m[2] > 23 || (int) $m[3] > 59) {
            return null;
        }
        $day = StoryDates::parse($m[1]);

        return $day ? $day.' '.$m[2].':'.$m[3] : null;
    }

    private function format(?string $value): string
    {
        return $value ? StoryDates::format($this->dateOf($value)).' '.$this->timeOf($value) : '';
    }

    /** formatValue() */
    public function display(): string
    {
        if (! is_array($this->value)) {
            return $this->format($this->value);
        }
        $from = $this->format($this->value['from'] ?? null);
        $to = $this->format($this->value['to'] ?? null);

        return $from !== '' && $to !== '' ? $from.' – '.$to : ($from !== '' ? $from : $to);
    }

    /** The popup's state resets on every open (upstream's effect on `open`). */
    public function openPopup(): void
    {
        $this->open = true;
        $this->step = 'date';
        $this->view = null;
        $this->yearPageStart = null;
        $this->currentMonth = StoryDates::anchor($this->dateOf($this->anchorValue())) ?? $this->currentMonth;
    }

    public function closePopup(): void
    {
        $this->open = false;
    }

    /** handleCalendarSelect() */
    public function selectDate(mixed $date): void
    {
        if ($this->isRange()) {
            $range = is_array($date) ? $date : [];
            $next = [];
            foreach (['from', 'to'] as $kind) {
                if (! empty($range[$kind])) {
                    $next[$kind] = $range[$kind].' '.$this->pickTime($this->timeOf($this->value[$kind] ?? null));
                }
            }
            $this->value = $next === [] ? null : $next + ['from' => null, 'to' => null];

            return;
        }

        $this->value = is_string($date) ? $date.' '.$this->pickTime($this->timeOf($this->value)) : null;
    }

    /** handleTimeSelect() / handleRangeTimeSelect(kind) */
    public function selectTime(string $time, ?string $kind = null): void
    {
        if ($this->isRange()) {
            $kind = $kind === 'to' ? 'to' : 'from';
            $base = $this->dateOf($this->value[$kind] ?? null) ?? $this->dateOf($this->value['from'] ?? null) ?? date('Y-m-d');
            $this->value = array_merge(['from' => null, 'to' => null], (array) $this->value, [$kind => $base.' '.$time]);

            return;
        }

        $this->value = ($this->dateOf($this->value) ?? date('Y-m-d')).' '.$time;

        if (($this->field['layout'] ?? 'side-by-side') === 'multi-step' && ! empty($this->field['availableTimes'])) {
            $this->closePopup();
        }
    }

    public function setStep(string $step): void
    {
        $this->step = $step === 'time' ? 'time' : 'date';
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

    public function clear(): void
    {
        $this->value = null;
    }

    /** handleInputChange(): single mode parses; a disabled day is rejected. */
    public function typed(string $text): void
    {
        if (trim($text) === '') {
            $this->value = null;

            return;
        }
        if ($this->isRange()) {
            return;
        }

        $value = $this->parse($text);
        if ($value !== null && ! in_array($this->dateOf($value), $this->field['disabledDays'] ?? [], true)) {
            $this->value = $value;
            $this->currentMonth = StoryDates::anchor($this->dateOf($value));
        }
    }

    public function fieldBag(): ComponentAttributeBag
    {
        return new ComponentAttributeBag($this->field + [
            'open' => $this->open,
            'value' => $this->value,
            'display' => $this->display(),
            'step' => $this->step,
            'currentMonth' => $this->currentMonth,
            'view' => $this->view,
            'yearPageStart' => $this->yearPageStart,
        ]);
    }
};
?>

<div
    wire:tedi-date-time-field-open="openPopup"
    wire:tedi-date-time-field-close="closePopup"
    wire:tedi-date-time-field-clear="clear"
    wire:tedi-date-time-field-step="setStep($event.detail.step)"
    wire:tedi-date-time-field-input="typed($event.detail.value)"
    wire:tedi-calendar-select="selectDate($event.detail.date)"
    wire:tedi-calendar-prev="navigate($event.detail)"
    wire:tedi-calendar-next="navigate($event.detail)"
    wire:tedi-calendar-view-change="navigate($event.detail)"
    wire:tedi-calendar-month-change="navigate($event.detail)"
    wire:tedi-calendar-year-change="navigate($event.detail)"
    wire:tedi-time-picker-select="selectTime($event.detail.value, $event.target.closest('[data-time-kind]')?.dataset.timeKind ?? null)"
>
    <tedi:date-time-field :attributes="$this->fieldBag()" />
</div>
