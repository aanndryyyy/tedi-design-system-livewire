{{--
    TEDI Time Picker.
    Port of angular/src/tedi/components/form/time-picker/{time-picker.component.ts,html}

    Angular's selector `tedi-time-picker` is an element selector, but the
    vendored SCSS contains NO `tedi-time-picker { … }` element rule — it styles
    `.tedi-time-picker` only. Per the batch ruling this maps to a <div> carrying
    the host class (precedent: radio-card-group.blade.php). `.tedi-time-picker`
    sets `display: block`, so the swap is exact.

    VARIANT CLASSES. Angular's host block emits `tedi-time-picker--scroll`,
    `--slots` and `--dropdown`. Since Angular 11 (#522) the date-time-field
    stylesheet styles `--scroll` and `--slots`, and the time picker's own sheet
    styles `tedi-time-picker__slot`, so those three are emitted. `--dropdown`
    still has no rule anywhere and stays dropped (CONVENTIONS.md §4).

    `minTime` / `maxTime` and `--empty` (Angular 11, #522): times outside the
    bounds are disabled (`__item--disabled` + `aria-disabled` on the wheel,
    `__dropdown-item--disabled`, a disabled radio in the grid), and with no
    value the wheel parks on 12:00 or the allowed time nearest to it
    (`parkedTime()`). Upstream's clamping of a wheel pick back into the bounds
    (`commitWheelValue()`) is the owner's: picker-events.js skips a click on a
    disabled item.

    ⚠ `__item--selected` binds to the SCROLL INDEX, not to the value.
    Angular binds `[class.tedi-time-picker__item--selected]="highlightedHourIndex() === i"`,
    and `alignScroll()` seeds that index from `selectedHourIndex()`, which is
    `selectedHour() ?? 12`. So with no value Angular highlights hour `12` and
    minute index `0` — the wheel "parks" there. The formula is reproduced
    verbatim below; binding `--selected` to `selectedHour === i` instead would
    render nothing selected on a bare component, which is NOT what Angular does.

    Divergences beyond the dropped classes:
    - `trapFocus` is dropped: pure JS focus behaviour with no markup effect
      (CONVENTIONS.md §7 item 2 / §8 — no Alpine is added for this batch).
    - `output()`s (`valueChange`, `closeRequested`) are not re-emitted as
      such (CONVENTIONS.md §7 item 2). A click on an hour, a minute or a list
      item, and a slot's `change`, dispatch a bubbling `tedi-time-picker-select`
      (`detail: { value: 'HH:mm', committed }`) built the way upstream's
      selectHour() / selectMinute() / selectSlot() build it, from the root's
      `data-value` (resources/js/src/picker-events.js); the owner stores it
      and re-renders. Scroll-wheel snapping, keyboard roving and
      the ResizeObserver item-height measurement are likewise not ported — the
      rendered markup, ids and ARIA wiring are. That includes 9.0's item-height
      re-sync and the gesture / scroll-settle guards (`syncItemHeight`,
      `handleUserGesture`, `restoreColumnPosition`): all runtime scroll
      handling, nothing in the markup. The one exception is the initial
      `alignScroll("instant")`: an inline Alpine `x-init` parks each wheel on its
      selected row, because without it the highlight band sits over row 0 while a
      different row is selected.
    - The `slots` grid's inline style carries `display: grid` itself, as
      Angular's `gridStyle()` does since 8.1 (#609): the vendored
      `.tedi-time-picker__grid` rule no longer sets it. Since Angular 11 the
      column count is the `--tedi-time-picker-grid-columns` custom property,
      which the vendored grid rule (and the date-time-field's slot grid) reads.
    - The inline `--tedi-time-picker-dropdown-min-width` custom property that
      Angular's time-field feeds from a JS width measurement is dropped; the
      vendored SCSS already falls back (`min-width: var(…, auto)`).
    - `aria-disabled` on the scroll columns and `aria-selected` on the scroll
      items are RAW boolean bindings in Angular, so they render as the literal
      strings `"true"`/`"false"` and are always present — they are emitted as
      strings here, never as PHP booleans (which `array_filter` would eat).
      The dropdown list/items use `? true : null` instead, so those omit the
      attribute entirely when enabled. Both forms are reproduced exactly.

    `$attributes` sits on the root <div>: this is a single-root component with
    no native form control of its own (CONVENTIONS.md §6).
--}}
@props([
    /** Selected time in `HH:mm` format. Invalid strings collapse to "no selection". */
    'value' => null,
    /** scroll|slots|dropdown — selects the markup branch. Emits no class (see above). */
    'variant' => 'scroll',
    /** Predefined `HH:mm` strings for the `slots` and `dropdown` variants. */
    'timeSlots' => [],
    /** Number of columns for the `slots` grid. */
    'columns' => 3,
    /** Show the radio indicator dot on each card in the `slots` variant. */
    'showSlotIndicator' => false,
    /** Minute step for the `scroll` variant — e.g. `5` renders `00, 05, 10…`. */
    'minuteStep' => 1,
    /** Earliest selectable time (`HH:mm`); earlier times are disabled. */
    'minTime' => null,
    /** Latest selectable time (`HH:mm`); later times are disabled. */
    'maxTime' => null,
    /** Disables interaction. */
    'disabled' => false,
    /** Render the picker with a surrounding border. */
    'border' => false,
    /** Shared `name` for the `slots` radios. Auto-generated (Tedi::id()) when omitted. */
    'name' => null,
])

@php
    // Unconditional: the ids are referenced by every branch's ARIA wiring, so
    // they must never depend on a branch being taken (precedent:
    // select.blade.php's $inputId).
    $uid = \Tedi\Livewire\Tedi::id('tedi-time-picker-');
    $name = $name ?? $uid.'slot-group';

    $minuteStep = max(1, (int) $minuteStep);
    $columns = max(1, (int) $columns);
    $timeSlots = array_values((array) $timeSlots);

    // safeValue(): anything not matching HH:mm collapses to null.
    $trimmed = $value === null ? '' : trim((string) $value);
    $safe = preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $trimmed) ? $trimmed : null;

    $selHour = $safe !== null ? (int) substr($safe, 0, 2) : null;
    $selMinute = $safe !== null ? (int) substr($safe, 3, 2) : null;

    // bounds(): minTime / maxTime in minutes, open ends when unset or invalid.
    $toMinutes = fn (string $time): int => ((int) substr($time, 0, 2)) * 60 + (int) substr($time, 3, 2);
    $validTime = fn ($time): bool => is_string($time) && preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', trim($time)) === 1;
    $boundMin = $validTime($minTime) ? $toMinutes(trim($minTime)) : 0;
    $boundMax = $validTime($maxTime) ? $toMinutes(trim($maxTime)) : 24 * 60 - 1;
    $isTimeDisabled = fn (string $time): bool => ! $validTime($time)
        ? false
        : ($toMinutes(trim($time)) < $boundMin || $toMinutes(trim($time)) > $boundMax);

    // clampToWheel(12:00) → parkedTime(): where the wheel parks without a value.
    $parked = 12 * 60;
    if ($parked < $boundMin) {
        $h = intdiv($boundMin, 60);
        $m = (int) ceil(($boundMin % 60) / $minuteStep) * $minuteStep;
        if ($m >= 60) {
            $h++;
            $m = 0;
        }
        $parked = ($h < 24 && $h * 60 + $m <= $boundMax) ? $h * 60 + $m : 12 * 60;
    } elseif ($parked > $boundMax) {
        $t = intdiv($boundMax, 60) * 60 + intdiv($boundMax % 60, $minuteStep) * $minuteStep;
        $parked = $t >= $boundMin ? $t : 12 * 60;
    }

    // selectedHourIndex() / selectedMinuteIndex(): where the wheel parks.
    $hiHour = $selHour ?? intdiv($parked, 60);
    $hiMinute = intdiv($selMinute ?? $parked % 60, $minuteStep);

    $hours = [];
    for ($i = 0; $i < 24; $i++) {
        $hours[] = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
    }

    $minutes = [];
    for ($i = 0, $count = (int) ceil(60 / $minuteStep); $i < $count; $i++) {
        $minutes[] = str_pad((string) ($i * $minuteStep), 2, '0', STR_PAD_LEFT);
    }

    // isHourDisabled() / isMinuteDisabled() (the minute in the parked hour).
    $isHourDisabled = function (string $hour) use ($minutes, $boundMin, $boundMax): bool {
        foreach ($minutes as $minute) {
            $t = (int) $hour * 60 + (int) $minute;
            if ($t >= $boundMin && $t <= $boundMax) {
                return false;
            }
        }

        return true;
    };
    $isMinuteDisabled = fn (string $minute): bool => $hiHour * 60 + (int) $minute < $boundMin || $hiHour * 60 + (int) $minute > $boundMax;

    // getDropdownTabIndex(): roving tabindex — the selected slot when it is
    // enabled, else the first enabled slot, is the only one in the tab sequence.
    $selectedSlotIndex = array_search((string) ($value ?? ''), $timeSlots, true);
    $rovingIndex = $selectedSlotIndex !== false && ! $isTimeDisabled($timeSlots[$selectedSlotIndex])
        ? $selectedSlotIndex
        : array_key_first(array_filter($timeSlots, fn ($slot) => ! $isTimeDisabled((string) $slot)));
@endphp

<div {{ $attributes->class([
    'tedi-time-picker',
    'tedi-time-picker--scroll' => $variant === 'scroll',
    'tedi-time-picker--slots' => $variant === 'slots',
    'tedi-time-picker--disabled' => (bool) $disabled,
    'tedi-time-picker--bordered' => (bool) $border,
    'tedi-time-picker--empty' => $safe === null,
])->merge([
    // The selection picker-events.js builds the next value from.
    'data-value' => $safe ?? '',
]) }}>
    @if ($variant === 'scroll')
        <div class="tedi-time-picker__columns" role="group">
            <div
                class="tedi-time-picker__column"
                {{-- alignScroll("instant"): park the wheel on the selected row.
                     The column's snap padding centres row i at scrollTop = i × item height. --}}
                x-data
                x-init="$nextTick(() => { const i = [...$el.children].findIndex((c) => c.classList.contains('tedi-time-picker__item--selected')); if (i >= 0) $el.scrollTop = i * $el.children[i].offsetHeight; })"
                role="listbox"
                tabindex="{{ $disabled ? '-1' : '0' }}"
                aria-label="{{ __('tedi::tedi.time-picker.hours') }}"
                data-unit="hour"
                aria-activedescendant="{{ $uid }}hour-{{ $hiHour }}"
                aria-disabled="{{ $disabled ? 'true' : 'false' }}"
            >
                @foreach ($hours as $i => $hour)
                    <button
                        type="button"
                        @class([
                            'tedi-time-picker__item',
                            'tedi-time-picker__item--selected' => $hiHour === $i,
                            'tedi-time-picker__item--disabled' => $isHourDisabled($hour),
                        ])
                        role="option"
                        id="{{ $uid }}hour-{{ $i }}"
                        aria-selected="{{ $selHour === (int) $hour ? 'true' : 'false' }}"
                        @if ($isHourDisabled($hour)) aria-disabled="true" @endif
                        tabindex="-1"
                        @disabled($disabled)
                    >{{ $hour }}</button>
                @endforeach
            </div>
            <div class="tedi-time-picker__separator"></div>
            <div
                class="tedi-time-picker__column"
                {{-- alignScroll("instant"): park the wheel on the selected row.
                     The column's snap padding centres row i at scrollTop = i × item height. --}}
                x-data
                x-init="$nextTick(() => { const i = [...$el.children].findIndex((c) => c.classList.contains('tedi-time-picker__item--selected')); if (i >= 0) $el.scrollTop = i * $el.children[i].offsetHeight; })"
                role="listbox"
                tabindex="{{ $disabled ? '-1' : '0' }}"
                aria-label="{{ __('tedi::tedi.time-picker.minutes') }}"
                data-unit="minute"
                aria-activedescendant="{{ $uid }}minute-{{ $hiMinute }}"
                aria-disabled="{{ $disabled ? 'true' : 'false' }}"
            >
                @foreach ($minutes as $i => $minute)
                    <button
                        type="button"
                        @class([
                            'tedi-time-picker__item',
                            'tedi-time-picker__item--selected' => $hiMinute === $i,
                            'tedi-time-picker__item--disabled' => $isMinuteDisabled($minute),
                        ])
                        role="option"
                        id="{{ $uid }}minute-{{ $i }}"
                        aria-selected="{{ $selMinute === (int) $minute ? 'true' : 'false' }}"
                        @if ($isMinuteDisabled($minute)) aria-disabled="true" @endif
                        tabindex="-1"
                        @disabled($disabled)
                    >{{ $minute }}</button>
                @endforeach
            </div>
        </div>
    @elseif ($variant === 'dropdown')
        @if (count($timeSlots) === 0)
            <p class="tedi-time-picker__empty">{{ __('tedi::tedi.time-picker.no-slots') }}</p>
        @else
            <div
                class="tedi-time-picker__dropdown"
                role="listbox"
                aria-label="{{ __('tedi::tedi.time-picker.times') }}"
                @if ($disabled) aria-disabled="true" @endif
            >
                @foreach ($timeSlots as $i => $slot)
                    <div
                        @class([
                            'tedi-time-picker__dropdown-item',
                            'tedi-time-picker__dropdown-item--selected' => $value === $slot,
                            'tedi-time-picker__dropdown-item--disabled' => $isTimeDisabled((string) $slot),
                        ])
                        role="option"
                        aria-selected="{{ $value === $slot ? 'true' : 'false' }}"
                        @if ($disabled || $isTimeDisabled((string) $slot)) aria-disabled="true" @endif
                        tabindex="{{ $disabled ? '-1' : ($rovingIndex === $i ? '0' : '-1') }}"
                    >{{ $slot }}</div>
                @endforeach
            </div>
        @endif
    @elseif ($variant === 'slots')
        @if (count($timeSlots) === 0)
            <p class="tedi-time-picker__empty">{{ __('tedi::tedi.time-picker.no-slots') }}</p>
        @else
            <tedi:radio-card-group
                class="tedi-time-picker__grid"
                role="radiogroup"
                style="display: grid; --tedi-time-picker-grid-columns: {{ $columns }}"
            >
                @foreach ($timeSlots as $i => $slot)
                    <tedi:radio-card
                        class="tedi-time-picker__slot"
                        variant="secondary"
                        :show-indicator="(bool) $showSlotIndicator"
                        :for="$uid.'slot-'.$i"
                    >
                        <tedi:radio
                            :id="$uid.'slot-'.$i"
                            :name="$name"
                            :value="$slot"
                            :checked="$value === $slot"
                            :disabled="(bool) $disabled || $isTimeDisabled((string) $slot)"
                        />
                        {{ $slot }}
                    </tedi:radio-card>
                @endforeach
            </tedi:radio-card-group>
        @endif
    @endif
</div>
