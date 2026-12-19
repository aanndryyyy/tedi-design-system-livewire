<?php

/*
 * Backs the TEDI-Ready/Components/Form/DateTimeField stories: the state
 * Angular's `DateTimeFieldComponent` keeps in signals — the committed value,
 * the draft the picker shows (an end with a date and no time is one whose
 * time is still to be picked: upstream's `pendingTimes`), the borrowed dates,
 * `open`, `step`, the range switch's active end, the calendar's month / view /
 * year page — as Livewire properties, fed by the component's DOM events
 * (resources/js/src/picker-events.js, tediFieldOverlay, the modal's
 * `tedi-modal-close`), its calendar's and its time pickers'.
 *
 * The handlers are upstream's (date-time-field.component.ts and
 * date-time-field.util.ts), in PHP: handleIconClick(), closeOverlay(),
 * handleCalendarSelect() → combineCalendarSelection() (each picked day keeps
 * its end's time when the day offers it, else waits for one),
 * handleTimeSelect() / handleRangeTimeSelect() → applyRangeTime() (a time
 * picked before any date lands on today; an end time before the start is
 * dropped), updateDraft() → emittableValue() (the value follows the draft as
 * soon as it has a date and a time), a pointer or Enter / Space slot pick
 * closing the multi-step picker or switching the range to its end time,
 * autoAdvanceToTime, the modal's Confirm, reset() and handleInputChange()'s
 * parse.
 *
 * `field` holds the `tedi:date-time-field` props, camelCased.
 * `availableTimesByWeekday` ([weekday => slots, 'default' => slots]) stands
 * in for a per-day `availableTimes` function, which a Livewire property
 * cannot hold: the owner hands the component a closure built from it.
 * `formField`, `label` and `feedback` wrap the field in a `tedi:form-field`.
 */

use App\Support\StoryDates;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Component;

new class extends Component
{
    public array $field = [];

    public ?array $formField = null;

    public ?string $label = null;

    public ?array $feedback = null;

    public bool $open = false;

    public mixed $value = null;

    public mixed $draft = null;

    public array $borrowed = [];

    public string $step = 'date';

    public string $activeRangeEnd = 'from';

    public ?string $stepWidth = null;

    public ?string $currentMonth = null;

    public ?string $view = null;

    public ?int $yearPageStart = null;

    public function mount(array $field = [], ?array $formField = null, ?string $label = null, ?array $feedback = null): void
    {
        $this->formField = $formField;
        $this->label = $label;
        $this->feedback = $feedback;
        $this->open = (bool) ($field['open'] ?? false);
        $this->value = $field['value'] ?? null;
        if ($this->value === null && ($field['mode'] ?? 'single') === 'single' && filled($field['display'] ?? null)) {
            $this->value = $this->parse((string) $field['display'])['value'] ?? null;
        }
        $this->draft = $field['draft'] ?? $this->value;
        $this->step = $field['step'] ?? 'date';
        $this->activeRangeEnd = $field['activeRangeEnd'] ?? 'from';
        $this->currentMonth = $field['currentMonth'] ?? StoryDates::anchor($this->anchor());

        unset($field['open'], $field['value'], $field['draft'], $field['display'], $field['step'], $field['activeRangeEnd'], $field['currentMonth'], $field['view'], $field['yearPageStart']);
        $this->field = $field;
    }

    // ---- date-time-field.util.ts -------------------------------------------

    private function isRange(): bool
    {
        return ($this->field['mode'] ?? 'single') === 'range';
    }

    private function multiStep(): bool
    {
        return ($this->field['layout'] ?? 'side-by-side') === 'multi-step';
    }

    private static function dateOf(?string $value): ?string
    {
        return $value ? substr($value, 0, 10) : null;
    }

    /** timeOf(): null while there is no date or its time is still to be picked. */
    private static function timeOf(?string $value): ?string
    {
        return $value && preg_match('/(\d{2}:\d{2})$/', $value, $m) ? $m[1] : null;
    }

    private static function combine(string $day, ?string $time): string
    {
        return $time === null ? $day : $day.' '.$time;
    }

    private function anchor(): ?string
    {
        $draft = $this->draft ?? $this->value;

        return is_array($draft) ? ($draft['from'] ?? null) : $draft;
    }

    /** resolveAvailableTimes(): null → the wheel. */
    private function slotsFor(?string $day): ?array
    {
        if (isset($this->field['availableTimesByWeekday'])) {
            $map = $this->field['availableTimesByWeekday'];
            $weekday = (int) date('w', strtotime($day ?? date('Y-m-d')));

            return $map[$weekday] ?? $map['default'] ?? [];
        }

        return $this->field['availableTimes'] ?? null;
    }

    /** isDaySelectable() */
    private function isSelectable(string $day): bool
    {
        $f = $this->field;
        $today = date('Y-m-d');

        return ! StoryDates::isDisabled($day, $f)
            && (empty($f['disablePast']) || $day >= $today)
            && (empty($f['disableFuture']) || $day <= $today)
            && (empty($f['availableDays']) || in_array($day, $f['availableDays'], true))
            && ! in_array($day, $f['unavailableDays'] ?? [], true);
    }

    /** isHeld(): a borrowed date the constraints rule out. */
    private function held(?string $end, string $key): bool
    {
        return $end !== null && ! empty($this->borrowed[$key]) && ! $this->isSelectable(self::dateOf($end));
    }

    /** emittableValue(): the value for the draft, or false while there is nothing to emit. */
    private function emittable(mixed $draft): mixed
    {
        if ($draft === null || $draft === [] || (is_array($draft) && empty($draft['from']) && empty($draft['to']))) {
            return null;
        }
        if (! is_array($draft)) {
            return self::timeOf($draft) === null || $this->held($draft, 'single') ? false : $draft;
        }
        $from = $draft['from'] ?? null;
        if (! $from || self::timeOf($from) === null || $this->held($from, 'from')) {
            return false;
        }
        $to = $draft['to'] ?? null;

        return ['from' => $from, 'to' => $to && self::timeOf($to) !== null && $to >= $from ? $to : null];
    }

    /** withEndCheck(): an end time before the start waits to be picked again. */
    private static function endCheck(array $range): array
    {
        $from = $range['from'] ?? null;
        $to = $range['to'] ?? null;
        if ($from && $to && self::timeOf($from) !== null && self::timeOf($to) !== null && $to < $from) {
            $range['to'] = self::dateOf($to);
        }

        return $range;
    }

    /** carryTime(): the end's previous time, when the new day offers it. */
    private function carry(string $day, ?string $previous): string
    {
        $time = self::timeOf($previous);
        $slots = $this->slotsFor($day);

        return self::combine($day, $time === null || ($slots !== null && ! in_array($time, $slots, true)) ? null : $time);
    }

    /** updateDraft(): show `next`, and commit what of it has a date and a time (not in the modal). */
    private function updateDraft(mixed $next, array $borrowed = [], bool $inModal = false): void
    {
        $this->draft = $next;
        $this->borrowed = $borrowed;
        if ($inModal) {
            return;
        }
        $emitted = $this->emittable($next);
        if ($emitted !== false) {
            $this->value = $emitted;
        }
    }

    private function discardDraft(): void
    {
        $this->draft = $this->value;
        $this->borrowed = [];
    }

    private function datesPicked(): bool
    {
        if (! $this->isRange()) {
            return $this->draft !== null && ! $this->held($this->draft, 'single');
        }

        return ! empty($this->draft['from']) && ! empty($this->draft['to']) && empty($this->borrowed['to']);
    }

    // ---- date-time-field.component.ts --------------------------------------

    /** handleIconClick(), closed: a fresh picker on the draft's month. */
    public function openPopup(): void
    {
        $this->open = true;
        $this->step = 'date';
        $this->activeRangeEnd = 'from';
        $this->view = null;
        $this->yearPageStart = null;
        $this->discardDraft();
        $this->currentMonth = StoryDates::anchor($this->anchor()) ?? $this->currentMonth;
    }

    /** closeOverlay() / handleOverlayOutsideClick() / the modal closing without Confirm. */
    public function closePopup(): void
    {
        $this->open = false;
        $this->step = 'date';
        $this->discardDraft();
    }

    /** handleCalendarSelect() → combineCalendarSelection() */
    public function selectDate(mixed $date, bool $inModal = false): void
    {
        if (! $this->isRange()) {
            $next = is_string($date) ? $this->carry($date, is_string($this->draft) ? $this->draft : null) : null;
            $this->updateDraft($next, [], $inModal);
        } else {
            $picked = is_array($date) ? $date : [];
            $current = is_array($this->draft) ? $this->draft : [];
            if (empty($picked['from']) && empty($picked['to'])) {
                $this->updateDraft(null, [], $inModal);
            } else {
                $next = ['from' => null, 'to' => null];
                $borrowed = [];
                if (! empty($picked['from'])) {
                    $next['from'] = $this->carry($picked['from'], $current['from'] ?? null);
                }
                if (! empty($picked['to'])) {
                    $next['to'] = $this->carry($picked['to'], $current['to'] ?? null);
                } elseif ($next['from'] && ! empty($current['to']) && ! empty($this->borrowed['to'])) {
                    // An end time picked before the end date keeps following the start.
                    $next['to'] = $this->carry(self::dateOf($next['from']), $current['to']);
                    $borrowed['to'] = true;
                }
                $this->updateDraft(self::endCheck($next), $borrowed, $inModal);
            }
            if (! $this->datesPicked()) {
                $this->activeRangeEnd = 'from';
            }
        }

        if ($this->datesPicked() && ! empty($this->field['autoAdvanceToTime']) && $this->multiStep()) {
            $this->step = 'time';
        }
    }

    /**
     * handleTimeSelect() / handleRangeTimeSelect() / handleRangeSlotSelect().
     * `byPointer` / `confirmed`: SlotPickSource and confirmedSlot().
     */
    public function selectTime(string $time, ?string $kind = null, bool $byPointer = false, bool $confirmed = false, bool $inModal = false): void
    {
        $decided = $byPointer || $confirmed;

        if (! $this->isRange()) {
            // applySingleTime(): before any date the time lands on today.
            $day = self::dateOf(is_string($this->draft) ? $this->draft : null);
            $this->updateDraft(self::combine($day ?? date('Y-m-d'), $time), $day ? $this->borrowed : ['single' => true], $inModal);

            // A slot pick closes the multi-step picker once it is committed.
            if ($decided && ! $inModal && $this->multiStep() && $this->slotsFor($day) !== null && $this->value === $this->draft) {
                $this->closePopup();
            }

            return;
        }

        // applyRangeTime()
        $kind = $kind === 'to' ? 'to' : 'from';
        $current = is_array($this->draft) ? $this->draft : ['from' => null, 'to' => null];
        $borrowed = $this->borrowed;
        $from = $current['from'] ?? null;
        $today = date('Y-m-d');
        if (! $from) {
            $borrowed['from'] = true;
            $next = $kind === 'from'
                ? ['from' => self::combine($today, $time), 'to' => null]
                : ['from' => $today, 'to' => self::combine($today, $time)];
            if ($kind === 'to') {
                $borrowed['to'] = true;
            }
        } elseif ($kind === 'from') {
            $next = ['from' => self::combine(self::dateOf($from), $time), 'to' => $current['to'] ?? null];
        } else {
            if (empty($current['to'])) {
                $borrowed['to'] = true;
            }
            $next = ['from' => $from, 'to' => self::combine(self::dateOf($current['to'] ?? $from), $time)];
        }
        $this->updateDraft(self::endCheck($next), $borrowed, $inModal);

        // handleRangeSlotSelect(): a start slot pick switches to the end time.
        if ($decided && $kind === 'from' && $this->slotsFor(null) !== null
            && ($this->field['rangeTimeLayout'] ?? 'stacked') === 'button-group'
            && ($this->field['rangeTimeAutoSwitch'] ?? true)
            && $this->datesPicked()) {
            $this->activeRangeEnd = 'to';
        }
    }

    /** goToTimeStep() / goToDateStep() */
    public function setStep(string $step, ?string $width = null): void
    {
        $this->step = $step === 'time' ? 'time' : 'date';
        if ($this->step === 'time') {
            $this->stepWidth = $width;
        }
    }

    public function setRangeEnd(string $end): void
    {
        $this->activeRangeEnd = $end === 'to' ? 'to' : 'from';
    }

    /** The modal's confirm(): commit what the draft emits. */
    public function confirm(): void
    {
        $emitted = $this->emittable($this->draft);
        if ($emitted === false) {
            return;
        }
        $this->value = $emitted;
        $this->closePopup();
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

    /** reset() */
    public function clear(): void
    {
        $this->value = null;
        $this->discardDraft();
    }

    /** parseDateTimeText(): `d.m.yyyy HH:mm`, or a date that keeps the current time. */
    private function parse(string $text): ?array
    {
        $text = trim($text);
        if (preg_match('/^(.*?)[\sT]+(\d{1,2}):(\d{2})$/', $text, $m)) {
            $day = StoryDates::parse($m[1]);
            if (! $day || (int) $m[2] > 23 || (int) $m[3] > 59) {
                return null;
            }
            $time = sprintf('%02d:%02d', $m[2], $m[3]);
            $slots = $this->slotsFor($day);

            return $slots === null || in_array($time, $slots, true) ? ['value' => $day.' '.$time] : null;
        }
        $day = StoryDates::parse($text);

        return $day ? ['value' => $this->carry($day, is_string($this->draft) ? $this->draft : null)] : null;
    }

    /** handleInputChange(): single mode parses; a disabled day is rejected. */
    public function typed(string $text): void
    {
        if (trim($text) === '') {
            $this->clear();

            return;
        }
        if ($this->isRange()) {
            return;
        }
        $parsed = $this->parse($text);
        if ($parsed !== null && $this->isSelectable(self::dateOf($parsed['value']))) {
            $this->updateDraft($parsed['value']);
            $this->currentMonth = StoryDates::anchor($parsed['value']);
        }
    }

    public function fieldBag(): ComponentAttributeBag
    {
        $field = $this->field;
        if (isset($field['availableTimesByWeekday'])) {
            $map = $field['availableTimesByWeekday'];
            $field['availableTimes'] = fn (string $day) => $map[(int) date('w', strtotime($day))] ?? $map['default'] ?? [];
            unset($field['availableTimesByWeekday']);
        }

        return new ComponentAttributeBag($field + [
            'open' => $this->open,
            'value' => $this->value,
            'draft' => $this->draft,
            'borrowedDates' => $this->borrowed,
            'step' => $this->step,
            'activeRangeEnd' => $this->activeRangeEnd,
            'stepWidth' => $this->stepWidth,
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
    wire:tedi-modal-close="closePopup"
    wire:tedi-date-time-field-confirm="confirm"
    wire:tedi-date-time-field-clear="clear"
    wire:tedi-date-time-field-step="setStep($event.detail.step, $event.detail.width)"
    wire:tedi-date-time-field-range-end="setRangeEnd($event.detail.end)"
    wire:tedi-date-time-field-input="typed($event.detail.value)"
    wire:tedi-calendar-select="selectDate($event.detail.date, $event.target.closest('.tedi-modal') !== null)"
    wire:tedi-calendar-prev="navigate($event.detail)"
    wire:tedi-calendar-next="navigate($event.detail)"
    wire:tedi-calendar-view-change="navigate($event.detail)"
    wire:tedi-calendar-month-change="navigate($event.detail)"
    wire:tedi-calendar-year-change="navigate($event.detail)"
    wire:tedi-time-picker-select="selectTime($event.detail.value, $event.target.closest('[data-time-kind]')?.dataset.timeKind ?? null, !! $event.detail.byPointer, !! $event.detail.confirmed, $event.target.closest('.tedi-modal') !== null)"
>
    @if ($formField === null && $label === null && $feedback === null)
        <tedi:date-time-field :attributes="$this->fieldBag()" />
    @else
        {{-- form-field is a class component: its props are constructor arguments, which an attribute bag does not reach. --}}
        <tedi:form-field
            :size="($formField ?? [])['size'] ?? null"
            :disabled="($formField ?? [])['disabled'] ?? null"
            :invalid="($formField ?? [])['invalid'] ?? null"
            :valid="($formField ?? [])['valid'] ?? null"
        >
            @if ($label !== null)
                <x-slot:label>
                    <tedi:form.label :for="$field['inputId'] ?? null">{{ $label }}</tedi:form.label>
                </x-slot:label>
            @endif

            <tedi:date-time-field :attributes="$this->fieldBag()" />

            @if ($feedback !== null)
                <x-slot:feedback>
                    <tedi:feedback-text :attributes="new \Illuminate\View\ComponentAttributeBag($feedback)" />
                </x-slot:feedback>
            @endif
        </tedi:form-field>
    @endif
</div>
