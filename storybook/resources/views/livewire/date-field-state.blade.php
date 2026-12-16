<?php

/*
 * Backs the TEDI-Ready/Components/Form/DateField stories: the state upstream's
 * `tedi-date-field` keeps in signals — whether the picker is open, the value,
 * the calendar's month, grid and year page, the modal's draft — as Livewire
 * properties, fed by the component's DOM events (resources/js/src/
 * picker-events.js and tediFieldOverlay). The handlers are upstream's:
 * togglePicker(), handleCalendarSelect() with `closeOnSelect` (single mode
 * closes), reset(), handleTagRemove(), handleSingleParseInput(), and the
 * modal's Confirm / Cancel. The input text and the tags are derived from the
 * value as upstream's default `formatDate` derives them (App\Support\StoryDates).
 *
 * `field` holds the `tedi:date-field` props, camelCased; `formField` the
 * wrapping `tedi:form-field`'s (null: no wrapper), `labelProps` /
 * `feedback` the label's and the feedback text's. `shortcuts` adds the
 * Field Options story's Today / Tomorrow buttons, `displayFormat` stands in
 * for a story's custom `formatDate` (a PHP date() pattern), and `footer` is
 * the calendar footer's HTML.
 */

use App\Support\StoryDates;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Component;

new class extends Component
{
    public array $field = [];

    public ?array $formField = [];

    public ?string $label = null;

    public array $labelProps = [];

    public ?array $feedback = null;

    public bool $shortcuts = false;

    public string $displayFormat = 'd.m.Y';

    public ?string $footer = null;

    public bool $open = false;

    public mixed $value = null;

    public ?string $currentMonth = null;

    public ?string $view = null;

    public ?int $yearPageStart = null;

    public mixed $draft = null;

    public function mount(array $field = []): void
    {
        $mode = $field['mode'] ?? 'single';

        $this->open = (bool) ($field['open'] ?? false);
        $this->value = $field['value'] ?? null;
        // A story that only writes the text (the Default story's `display` control).
        if ($this->value === null && $mode === 'single' && filled($field['display'] ?? null)) {
            $this->value = StoryDates::parse((string) $field['display']);
        }
        $this->currentMonth = $field['currentMonth'] ?? StoryDates::anchor($this->value);
        $this->view = $field['view'] ?? null;
        $this->yearPageStart = $field['yearPageStart'] ?? null;
        $this->draft = $field['draft'] ?? null;

        unset($field['open'], $field['value'], $field['display'], $field['tags'], $field['currentMonth'], $field['view'], $field['yearPageStart'], $field['draft']);
        $this->field = $field;
    }

    private function mode(): string
    {
        return $this->field['mode'] ?? 'single';
    }

    /** togglePicker(): a fresh calendar each time, on the value's month. */
    public function openPicker(): void
    {
        $this->open = true;
        $this->view = null;
        $this->yearPageStart = null;
        $this->draft = null;
        $this->currentMonth = StoryDates::anchor($this->value) ?? $this->currentMonth;
    }

    public function closePicker(): void
    {
        $this->open = false;
        $this->draft = null;
    }

    /** handleCalendarSelect(); in the modal the pick is the draft, and single mode confirms at once. */
    public function select(array $detail, bool $inModal = false): void
    {
        $date = $detail['date'] ?? null;

        if ($inModal && $this->mode() !== 'single') {
            $this->draft = $date;

            return;
        }

        $this->value = $date;

        if ($this->mode() === 'single') {
            $this->closePicker();
        }
    }

    public function confirm(): void
    {
        $this->value = $this->draft ?? $this->value;
        $this->closePicker();
    }

    /** handleCurrentMonthChange(), and the calendar's own view / year page. */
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

    public function removeTag(string $id): void
    {
        $this->value = array_values(array_filter((array) $this->value, fn ($day) => $day !== $id));
    }

    /** handleInputChange() → handleSingleParseInput(); other modes need a custom parseDate. */
    public function typed(string $text): void
    {
        if ($this->mode() !== 'single') {
            return;
        }

        if (trim($text) === '') {
            $this->value = null;

            return;
        }

        $day = StoryDates::parse($text);
        if ($day !== null && ! StoryDates::isDisabled($day, $this->field)) {
            $this->value = $day;
            $this->currentMonth = StoryDates::anchor($day);
        }
    }

    public function shortcut(int $offset): void
    {
        $this->value = date('Y-m-d', strtotime("+{$offset} days", strtotime('today')));
        $this->currentMonth = StoryDates::anchor($this->value);
    }

    /** The `tedi:date-field` props: the story's, then the state. */
    public function fieldBag(): ComponentAttributeBag
    {
        return new ComponentAttributeBag($this->field + [
            'open' => $this->open,
            'value' => $this->value,
            'display' => StoryDates::display($this->value, $this->mode(), $this->displayFormat),
            'tags' => StoryDates::tags($this->value, $this->mode(), $this->displayFormat),
            'currentMonth' => $this->currentMonth,
            'view' => $this->view,
            'yearPageStart' => $this->yearPageStart,
            'draft' => $this->draft,
        ]);
    }
};
?>

<div
    wire:tedi-date-field-open="openPicker"
    wire:tedi-date-field-close="closePicker"
    wire:tedi-modal-close="closePicker"
    wire:tedi-date-field-confirm="confirm"
    wire:tedi-calendar-select="select($event.detail, $event.target.closest('.tedi-modal') !== null)"
    wire:tedi-calendar-prev="navigate($event.detail)"
    wire:tedi-calendar-next="navigate($event.detail)"
    wire:tedi-calendar-view-change="navigate($event.detail)"
    wire:tedi-calendar-month-change="navigate($event.detail)"
    wire:tedi-calendar-year-change="navigate($event.detail)"
    wire:tedi-date-field-clear="clear"
    wire:tedi-date-field-tag-remove="removeTag($event.detail.id)"
    wire:tedi-date-field-input="typed($event.detail.value)"
>
    @if ($formField === null)
        <tedi:date-field :attributes="$this->fieldBag()">
                @if ($footer !== null)
                    <x-slot:footer>{!! $footer !!}</x-slot:footer>
                @endif
            </tedi:date-field>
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

            <tedi:date-field :attributes="$this->fieldBag()">
                @if ($footer !== null)
                    <x-slot:footer>{!! $footer !!}</x-slot:footer>
                @endif
            </tedi:date-field>

            @if ($shortcuts)
                {{-- Upstream's quick-select buttons write the value. --}}
                <tedi:row :cols="2" :gap-x="2" style="max-width: 12rem;">
                    <tedi:col>
                        <tedi:button variant="neutral" size="small" wire:click="shortcut(0)">Täna</tedi:button>
                    </tedi:col>
                    <tedi:col>
                        <tedi:button variant="neutral" size="small" wire:click="shortcut(1)">Homme</tedi:button>
                    </tedi:col>
                </tedi:row>
            @endif

            @if ($feedback !== null)
                <x-slot:feedback>
                    <tedi:feedback-text :attributes="new \Illuminate\View\ComponentAttributeBag($feedback)" />
                </x-slot:feedback>
            @endif
        </tedi:form-field>
    @endif
</div>
