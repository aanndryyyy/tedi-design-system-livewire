// =========================================================================
// Picker events — the user's intent, as DOM events, for the server-rendered
// calendar, date field, time picker and time field
// =========================================================================
//
// These four components are controlled: the server renders the month, the
// view, the selection and whether the panel is open (CONVENTIONS.md §5), and
// upstream's outputs are not re-emitted as such (§7 item 2). That left their
// buttons with nothing to bind to — a `wire:click` on `tedi:date-field` lands
// on the wrapper, not on the calendar icon or a day. This module gives every
// one of those controls a bubbling DOM event that carries what upstream would
// have done with the click, so the owner (a Livewire component, an Alpine
// scope) only has to store it and re-render:
//
//   tedi-calendar-select       a day, or a month / year at `selectionLevel`.
//                              detail { date, day }: `date` is the calendar's
//                              next value for its `mode` (upstream's
//                              `applyModeSelection()`: single → 'Y-m-d',
//                              multiple → the toggled list, range →
//                              { from, to }), `day` the 'Y-m-d' clicked —
//                              upstream's `select` output, `{ date, day }`.
//   tedi-calendar-prev /       the chevrons. detail { currentMonth, view,
//   tedi-calendar-next         yearPageStart }: the state upstream's
//                              handlePrev() / handleNext() move to.
//   tedi-calendar-view-change  a grid-mode header label, or a month / year
//                              cell below `selectionLevel` (drill down).
//                              detail { view, currentMonth, yearPageStart }.
//
//   tedi-date-field-open       the calendar icon, or a click on the input with
//                              `calendar-trigger="input"`, while closed.
//                              detail { trigger: 'button' | 'input' }.
//   tedi-date-field-close      the same controls while open (reason
//                              'button' / 'input'); Escape and an outside
//                              press come from tediFieldOverlay.
//   tedi-date-field-clear      the clear button (upstream's `reset()`).
//   tedi-date-field-tag-remove a `multiple`-mode tag's close button.
//                              detail { id } — the tag's `id`.
//   tedi-date-field-input      the typed text, on `change`. detail { value }.
//
//   tedi-time-picker-select    an hour, a minute, a slot or a list item.
//                              detail { value: 'HH:mm', committed, byPointer,
//                              confirmed }: upstream's selectHour() /
//                              selectMinute() / selectSlot(); `committed` is
//                              its `selectionCommitted` (a minute, slot or
//                              item). For a slot, `byPointer` says the pick
//                              was a pointer press (a press on the slot that
//                              is already selected picks it again), and
//                              `confirmed` that it was Enter / Space on the
//                              slot — the date-time field's SlotPickSource /
//                              reclickedSlot() / confirmedSlot().
//   tedi-time-field-open /     the clock icon, or the input with
//   tedi-time-field-close      `picker-trigger="input"`, as the date field's.
//   tedi-time-field-clear      the clear button.
//
//   tedi-date-time-field-open / the calendar icon of tedi:date-time-field,
//   -close / -clear            and its clear button (Escape and an outside
//                              press close through tediFieldOverlay).
//   tedi-date-time-field-step  the multi-step "Select time" / Next and Back
//                              buttons. detail { step: 'time' | 'date',
//                              width }: `width` is the panel's width in px
//                              when moving to the time step (dateStepWidth).
//   tedi-date-time-field-range-end  a range switch tab. detail { end }.
//   tedi-date-time-field-input the typed text, on `change`.
//
//   tedi-date-picker-open /    the deprecated tedi:date-picker's toggle (and
//   -close / -clear            its input when typing is off), clear button.
//   tedi-date-picker-select    a day. detail { date }.
//   tedi-date-picker-navigate  a chevron, grid label, year-page button or
//                              month / year cell, and Escape in the month /
//                              year grid. detail { month, view,
//                              yearPageIndex }, computed by the server.
//   tedi-date-picker-input     the typed text, on `change`.
//
// It also keeps a date / time field's typed-into input showing its `value`
// attribute after a re-render (see followValueAttribute()).
//
// Every event is dispatched from the clicked control and bubbles, so it
// reaches the component's root, where `$attributes` put `wire:` / `x-on:`
// listeners (`tedi:time-field` and `tedi:date-picker` put them on their
// <input>: listen on an element around them).
// The state each one needs is read from the server markup at click time
// (`data-calendar` on the calendar root, `data-value` on the time picker,
// `data-date` on each cell), so a Livewire morph needs no re-wiring and no
// Alpine scope is involved.
//
// One document listener per event type, registered once even when the bundle
// is loaded twice (the toast container's guard, toast-container.js).

var CALENDAR = '.tedi-calendar';
var YEAR_PAGE_SIZE = 12;

function dispatch(target, name, detail) {
    target.dispatchEvent(new CustomEvent(name, { bubbles: true, detail: detail }));
}

function inactive(el) {
    return !el || el.disabled || el.getAttribute('aria-disabled') === 'true';
}

function pad(n) {
    return String(n).padStart(2, '0');
}

function ymd(year, monthIndex, day) {
    // Normalised through Date, so month -1 / 12 roll the year.
    var d = new Date(year, monthIndex, day || 1);

    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
}

function parseYmd(value) {
    var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(value || '');

    return m ? { y: +m[1], m: +m[2] - 1, d: +m[3] } : null;
}

function readJson(el, attr) {
    try {
        return JSON.parse(el.getAttribute(attr) || '{}') || {};
    } catch (e) {
        return {};
    }
}

// ---- Calendar ---------------------------------------------------------------

/** calendar.component.ts applyModeSelection(); undefined = no change. */
function applyModeSelection(state, day) {
    var value = state.value;

    if (state.mode === 'multiple') {
        var list = Array.isArray(value) ? value.slice() : [];
        var at = list.indexOf(day);
        if (at >= 0) list.splice(at, 1); else list.push(day);
        if (list.length === 0 && state.required) return undefined;

        return list;
    }

    if (state.mode === 'range') {
        var partial = value && typeof value === 'object' && !Array.isArray(value)
            && value.from && !value.to ? value.from : null;

        if (partial) {
            return day < partial ? { from: day, to: partial } : { from: partial, to: day };
        }

        return { from: day, to: null };
    }

    return day;
}

function calendarState(root) {
    var state = readJson(root, 'data-calendar');
    var month = parseYmd(state.currentMonth) || { y: new Date().getFullYear(), m: new Date().getMonth() };

    state.year = month.y;
    state.month = month.m;
    state.yearPageStart = state.yearPageStart == null ? month.y - 5 : +state.yearPageStart;

    return state;
}

// Ids the server generates afresh on every render (the header dropdowns'
// container ids, the time picker's option ids) make the re-render a pick
// causes replace those elements, and focus — which upstream keeps on the
// control — falls to <body>. Put it on `find()`'s element once the owner has
// re-rendered, unless the user has moved on; give up after 2s.
function refocusAfterRender(container, find) {
    var started = Date.now();
    var tick = function () {
        var active = document.activeElement;
        var lost = !active || active === document.body;
        if (!lost && !container.contains(active)) return;
        var target = container.isConnected ? find() : null;
        if (lost && target) target.focus({ preventScroll: true });
        if (Date.now() - started < 2000) setTimeout(tick, 50);
    };
    setTimeout(tick, 50);
}

function refocusHeaderTrigger(root, option, headerSelector, triggerSelector) {
    var nth = function (list, el) { return Array.prototype.indexOf.call(list, el); };
    var header = option.closest(headerSelector);
    var dropdown = option.closest('tedi-dropdown, .tedi-dropdown');
    var headerIndex = nth(root.querySelectorAll(headerSelector), header);
    var triggerIndex = dropdown
        ? nth(header.querySelectorAll(triggerSelector), dropdown.querySelector(triggerSelector))
        : -1;
    if (headerIndex < 0 || triggerIndex < 0) return;

    refocusAfterRender(root, function () {
        var h = root.querySelectorAll(headerSelector)[headerIndex];

        return h ? h.querySelectorAll(triggerSelector)[triggerIndex] : null;
    });
}

function onCalendarClick(event) {
    var root = event.target.closest(CALENDAR + '[data-calendar]');
    if (!root) return;

    var option = event.target.closest('.tedi-calendar-header [role="option"]');
    if (option) {
        refocusHeaderTrigger(root, option, '.tedi-calendar-header', '.tedi-calendar-header__select');
        return;
    }

    var state = calendarState(root);
    if (state.disabled) return;

    var nav = event.target.closest('[data-calendar-nav]');
    if (nav && root.contains(nav)) {
        if (inactive(nav)) return;
        // handlePrev() / handleNext()
        var step = nav.getAttribute('data-calendar-nav') === 'prev' ? -1 : 1;
        var next = { view: state.view, currentMonth: ymd(state.year, state.month), yearPageStart: state.yearPageStart };

        if (state.view === 'days') next.currentMonth = ymd(state.year, state.month + step);
        else if (state.view === 'months') next.currentMonth = ymd(state.year + step, state.month);
        else next.yearPageStart = state.yearPageStart + step * YEAR_PAGE_SIZE;

        dispatch(nav, step < 0 ? 'tedi-calendar-prev' : 'tedi-calendar-next', next);
        return;
    }

    var label = event.target.closest('[data-calendar-view]');
    if (label && root.contains(label)) {
        if (inactive(label)) return;
        // handleHeaderViewChange(): the years view starts its page 5 back.
        var view = label.getAttribute('data-calendar-view');
        dispatch(label, 'tedi-calendar-view-change', {
            view: view,
            currentMonth: ymd(state.year, state.month),
            yearPageStart: view === 'years' ? state.year - 5 : state.yearPageStart,
        });
        return;
    }

    var cell = event.target.closest('[data-date]');
    if (!cell || !root.contains(cell) || inactive(cell)) return;

    var date = cell.getAttribute('data-date');
    var picked = parseYmd(date);
    if (!picked) return;

    var grid = cell.closest('.tedi-calendar-month-grid') ? 'months'
        : cell.closest('.tedi-calendar-year-grid') ? 'years' : 'days';

    // handleMonthSelect() / handleYearSelect() below the selection level drill down.
    if (grid === 'months' && state.selectionLevel !== 'months') {
        dispatch(cell, 'tedi-calendar-view-change', {
            view: 'days',
            currentMonth: ymd(picked.y, picked.m),
            yearPageStart: state.yearPageStart,
        });
        return;
    }

    if (grid === 'years' && state.selectionLevel !== 'years') {
        dispatch(cell, 'tedi-calendar-view-change', {
            view: state.selectionLevel === 'months' ? 'months' : 'days',
            currentMonth: ymd(picked.y, state.month),
            yearPageStart: state.yearPageStart,
        });
        return;
    }

    var value = applyModeSelection(state, date);
    if (value === undefined) return;

    dispatch(cell, 'tedi-calendar-select', { date: value, day: date });
}

// ---- Date field -------------------------------------------------------------

function panelShown(root, selector) {
    var panel = root.querySelector(selector);

    return !!(panel && panel.getClientRects().length);
}

function onDateFieldClick(event) {
    var root = event.target.closest('.tedi-date-field');
    if (!root) return;

    var icon = event.target.closest('.tedi-date-input__icon');
    var input = event.target.closest('.tedi-date-input__input');
    var trigger = icon ? 'button'
        : input && root.getAttribute('data-calendar-trigger') === 'input' ? 'input' : null;

    if (trigger) {
        if (inactive(icon || input)) return;
        // togglePicker(): the modal only ever opens from here.
        if (panelShown(root, '.tedi-date-field__overlay')) {
            dispatch(icon || input, 'tedi-date-field-close', { reason: trigger });
        } else {
            dispatch(icon || input, 'tedi-date-field-open', { trigger: trigger });
        }
        return;
    }

    var clear = event.target.closest('.tedi-date-input__clear');
    if (clear) {
        dispatch(clear, 'tedi-date-field-clear', {});
        return;
    }

    var tagClose = event.target.closest('[data-tag-id]');
    if (tagClose && root.contains(tagClose)) {
        dispatch(tagClose, 'tedi-date-field-tag-remove', { id: tagClose.getAttribute('data-tag-id') });
    }
}

function onDateFieldChange(event) {
    var input = event.target.closest && event.target.closest('.tedi-date-input__input');
    var root = input && input.closest('.tedi-date-field');
    if (!root) return;

    dispatch(input, 'tedi-date-field-input', { value: input.value });
}

// ---- Date time field --------------------------------------------------------

function onDateTimeFieldClick(event) {
    var root = event.target.closest('tedi-date-time-field');
    if (!root) return;

    // handleIconClick(): toggles the popover; the modal only opens from here.
    var icon = event.target.closest('.tedi-date-input__icon');
    if (icon) {
        if (inactive(icon)) return;
        if (panelShown(root, '.tedi-date-time-field__overlay')) {
            dispatch(icon, 'tedi-date-time-field-close', { reason: 'button' });
        } else {
            dispatch(icon, 'tedi-date-time-field-open', { trigger: 'button' });
        }
        return;
    }

    var clear = event.target.closest('.tedi-date-input__clear');
    if (clear) {
        dispatch(clear, 'tedi-date-time-field-clear', {});
        return;
    }

    // goToTimeStep() / goToDateStep(): the step's trigger is gone after the
    // swap, so focus moves into the new step — the time picker (else the
    // range tab, a slot, the Back button), or the calendar's active day.
    var step = event.target.closest('[data-date-time-field-step]');
    if (step && root.contains(step)) {
        if (inactive(step)) return;
        var next = step.getAttribute('data-date-time-field-step');
        var panel = step.closest('.tedi-date-time-field__overlay, .tedi-modal-content, .tedi-date-time-field-modal');
        var content = panel && panel.classList.contains('tedi-date-time-field__overlay')
            ? panel
            : root.querySelector('.tedi-date-time-field-modal__content');
        dispatch(step, 'tedi-date-time-field-step', {
            step: next,
            width: next === 'time' && content ? content.offsetWidth + 'px' : null,
        });
        refocusAfterRender(root, function () {
            var scope = root.querySelector('.tedi-date-time-field__overlay:not([style*="display: none"])')
                || root.querySelector('.tedi-date-time-field-modal');
            if (!scope) return null;

            // focusTimeStep(): the picker's active item first, then
            // focusTimeStepFallback()'s order — first match wins, in order.
            var order = next === 'time'
                ? ['.tedi-time-picker input:checked', '.tedi-time-picker input:not([disabled])', '.tedi-time-picker [data-unit="hour"]', '[role="tab"][aria-selected="true"]', '.tedi-date-time-field__time-back', '.tedi-date-time-field-modal__back']
                : ['[role="grid"] [tabindex="0"]', '[role="grid"] button:not([disabled])'];
            for (var i = 0; i < order.length; i++) {
                var found = scope.querySelector(order[i]);
                if (found) return found;
            }

            return null;
        });
        return;
    }

    // The range switch's tabs: [(active)]="activeRangeEnd".
    var tab = event.target.closest('[data-date-time-field-range-end]');
    if (tab && root.contains(tab)) {
        var end = tab.getAttribute('data-date-time-field-range-end');
        dispatch(tab, 'tedi-date-time-field-range-end', { end: end });
        refocusAfterRender(root, function () {
            return root.querySelector('[data-date-time-field-range-end="' + end + '"]');
        });
    }
}

function onDateTimeFieldChange(event) {
    var input = event.target.closest && event.target.closest('.tedi-date-input__input');
    var root = input && input.closest('tedi-date-time-field');
    if (!root) return;

    dispatch(input, 'tedi-date-time-field-input', { value: input.value });
}

// ---- Date picker (deprecated upstream) --------------------------------------

function onDatePickerClick(event) {
    var root = event.target.closest('tedi-date-picker');
    if (!root) return;

    var option = event.target.closest('.tedi-date-picker__header [role="option"]');
    if (option) {
        refocusHeaderTrigger(root, option, '.tedi-date-picker__header', '.tedi-date-picker__dropdown-trigger');
        return;
    }

    // openCalendar() from the toggle; onInputClick() when typing is off.
    var toggle = event.target.closest('.tedi-date-picker__toggle');
    var input = event.target.closest('.tedi-date-picker__input');
    var trigger = toggle ? 'button' : input && root.hasAttribute('data-input-trigger') ? 'input' : null;
    if (trigger) {
        if (inactive(toggle || input)) return;
        if (panelShown(root, '.tedi-date-picker__calendar')) {
            dispatch(toggle || input, 'tedi-date-picker-close', { reason: trigger });
        } else {
            dispatch(toggle || input, 'tedi-date-picker-open', { trigger: trigger });
        }
        return;
    }

    var clear = event.target.closest('.tedi-date-picker__clear');
    if (clear) {
        if (!inactive(clear)) dispatch(clear, 'tedi-date-picker-clear', {});
        return;
    }

    // The chevrons, grid labels, year pages and month / year cells carry the
    // state they lead to.
    var nav = event.target.closest('[data-navigate]');
    if (nav && root.contains(nav)) {
        if (!inactive(nav)) dispatch(nav, 'tedi-date-picker-navigate', readJson(nav, 'data-navigate'));
        return;
    }

    // selectDay()
    var day = event.target.closest('.tedi-date-picker__day[data-date]');
    if (day && !inactive(day)) {
        dispatch(day, 'tedi-date-picker-select', { date: day.getAttribute('data-date') });
    }
}

function onDatePickerChange(event) {
    var input = event.target.closest && event.target.closest('.tedi-date-picker__input');
    if (!input || !input.closest('tedi-date-picker')) return;

    dispatch(input, 'tedi-date-picker-input', { value: input.value });
}

// onCalendarKeyDown(): Escape in the month / year grid goes back to the day
// grid rather than closing. preventDefault() keeps tediFieldOverlay (whose
// listener is registered later) from closing the panel on the same key.
function onDatePickerKeydown(event) {
    if (event.key !== 'Escape' || event.defaultPrevented || !(event.target instanceof Element)) return;

    var panel = event.target.closest('tedi-date-picker .tedi-date-picker__calendar[data-view]');
    if (!panel || panel.getAttribute('data-view') === 'calendar-grid') return;
    if (panel.querySelector('[aria-expanded="true"]')) return;

    event.preventDefault();
    dispatch(panel, 'tedi-date-picker-navigate', readJson(panel, 'data-back'));
}

// ---- Time picker ------------------------------------------------------------

function onTimePickerClick(event) {
    var item = event.target.closest('.tedi-time-picker__item, .tedi-time-picker__dropdown-item');
    var root = item && item.closest('.tedi-time-picker');
    if (!root || inactive(item) || root.classList.contains('tedi-time-picker--disabled')) return;

    var text = item.textContent.trim();

    if (item.classList.contains('tedi-time-picker__dropdown-item')) {
        dispatch(item, 'tedi-time-picker-select', { value: text, committed: true });
        refocusAfterRender(root, function () {
            return root.querySelector('.tedi-time-picker__dropdown-item[aria-selected="true"]');
        });
        return;
    }

    var column = item.closest('[data-unit]');
    if (!column) return;

    var current = /^(\d{2}):(\d{2})$/.exec(root.getAttribute('data-value') || '');

    // onHourClick() / onMinuteClick(): the wheel scrolls the picked row into
    // the highlight band (row i sits at i × the row height).
    var index = Array.prototype.indexOf.call(column.children, item);
    if (index >= 0 && column.scrollTo) {
        column.scrollTo({ top: index * item.offsetHeight, behavior: 'smooth' });
    }

    // Focus goes to a column, never to the row (whose id the re-render
    // replaces): the minute column after either pick, as upstream's
    // focusOtherColumn() / onMinuteClick() do.
    var minutes = root.querySelector('[data-unit="minute"]');

    if (column.getAttribute('data-unit') === 'hour') {
        // selectHour(): keep the minute, else :00.
        dispatch(item, 'tedi-time-picker-select', { value: text + ':' + (current ? current[2] : '00'), committed: false });
    } else {
        // selectMinute(): with no value, the hour the wheel is parked on
        // (12, or the allowed hour nearest to it with `min-time` / `max-time`).
        var parked = root.querySelector('[data-unit="hour"] .tedi-time-picker__item--selected');
        dispatch(item, 'tedi-time-picker-select', { value: (current ? current[1] : (parked ? parked.textContent.trim() : '12')) + ':' + text, committed: true });
    }

    if (minutes) minutes.focus({ preventScroll: true });
}

// SlotPickSource: radio arrow keys select as they move, so only a pointer
// press counts as a decision (WCAG 3.2.2). The press is remembered on
// `pointerdown` and read once by the `change` (or, for the slot that is
// already selected, which fires no `change`, by the `click`) after it.
var slotPointer = null;

function onSlotPointerdown(event) {
    var card = event.target instanceof Element && event.target.closest('.tedi-time-picker__grid label, .tedi-time-picker__grid input[type="radio"]');
    var radio = card && (card.matches('input') ? card : card.querySelector('input[type="radio"]'));
    slotPointer = radio ? { radio: radio, wasChecked: radio.checked } : null;
}

function takeSlotPointer(radio) {
    var byPointer = !!slotPointer && slotPointer.radio === radio;
    slotPointer = null;

    return byPointer;
}

// reclickedSlot(): a press on the selected slot fires no `change`.
function onSlotClick(event) {
    var radio = event.target;
    if (!(radio instanceof Element) || !radio.matches('.tedi-time-picker__grid input[type="radio"]')) return;
    if (!slotPointer || slotPointer.radio !== radio || !slotPointer.wasChecked) return;
    var root = radio.closest('.tedi-time-picker');
    if (!root || root.classList.contains('tedi-time-picker--disabled') || radio.disabled) return;
    slotPointer = null;
    dispatch(radio, 'tedi-time-picker-select', { value: radio.value, committed: true, byPointer: true, confirmed: false });
}

// confirmedSlot(): Enter or Space on a slot radio confirms it.
function onSlotKeydown(event) {
    slotPointer = null;
    if (event.key !== 'Enter' && event.key !== ' ') return;
    var radio = event.target;
    if (!(radio instanceof Element) || !radio.matches('.tedi-time-picker__grid input[type="radio"]') || radio.disabled) return;
    var root = radio.closest('.tedi-time-picker');
    if (!root || root.classList.contains('tedi-time-picker--disabled') || !radio.value) return;
    dispatch(radio, 'tedi-time-picker-select', { value: radio.value, committed: true, byPointer: false, confirmed: true });
}

function onTimePickerChange(event) {
    var radio = event.target;
    if (!radio.matches || !radio.matches('input[type="radio"]')) return;

    var root = radio.closest('.tedi-time-picker');
    if (!root || root.classList.contains('tedi-time-picker--disabled')) return;

    // selectSlot()
    var value = radio.value;
    dispatch(radio, 'tedi-time-picker-select', { value: value, committed: true, byPointer: takeSlotPointer(radio), confirmed: false });
    refocusAfterRender(root, function () {
        return Array.prototype.filter.call(root.querySelectorAll('input[type="radio"]'), function (r) {
            return r.value === value;
        })[0];
    });
}

// ---- Time field -------------------------------------------------------------

function onTimeFieldClick(event) {
    var root = event.target.closest('.tedi-time-field');
    if (!root) return;

    var icon = event.target.closest('button.tedi-time-field__icon');
    var input = event.target.closest('.tedi-time-field__input');
    var trigger = icon ? 'button'
        : input && root.getAttribute('data-picker-trigger') === 'input' ? 'input' : null;

    if (trigger) {
        if (inactive(icon || input)) return;
        if (panelShown(root, '.tedi-popover__container')) {
            dispatch(icon || input, 'tedi-time-field-close', { reason: trigger });
        } else {
            dispatch(icon || input, 'tedi-time-field-open', { trigger: trigger });
        }
        return;
    }

    var clear = event.target.closest('.tedi-time-field__clear');
    if (clear) dispatch(clear, 'tedi-time-field-clear', {});
}

// A re-render that changes the field's text (a pick, a clear) writes the
// input's `value` attribute, but once the user has typed into an input the
// attribute no longer drives what it shows, so a morph would leave the typed
// text on screen. Follow the attribute, as upstream's input follows its
// `inputText()` signal. Inputs bound with `wire:model` are Livewire's to sync.
var FIELD_INPUT = '.tedi-date-input__input, .tedi-time-field__input, .tedi-date-picker__input';

function followValueAttribute(mutations) {
    mutations.forEach(function (mutation) {
        var input = mutation.target;
        if (!input.matches || !input.matches(FIELD_INPUT)) return;
        for (var i = 0; i < input.attributes.length; i++) {
            if (input.attributes[i].name.indexOf('wire:model') === 0) return;
        }
        var value = input.getAttribute('value') || '';
        if (input.value !== value) input.value = value;
    });
}

export function installPickerEvents() {
    if (typeof window === 'undefined' || window.__tediPickerEvents) return;
    window.__tediPickerEvents = true;

    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) return;
        onCalendarClick(event);
        onDateFieldClick(event);
        onTimePickerClick(event);
        onTimeFieldClick(event);
        onDateTimeFieldClick(event);
        onDatePickerClick(event);
        onSlotClick(event);
    });

    document.addEventListener('keydown', onDatePickerKeydown);
    document.addEventListener('keydown', onSlotKeydown, true);
    document.addEventListener('pointerdown', onSlotPointerdown, true);

    document.addEventListener('change', function (event) {
        if (!(event.target instanceof Element)) return;
        onDateFieldChange(event);
        onTimePickerChange(event);
        onDateTimeFieldChange(event);
        onDatePickerChange(event);
    });

    var observe = function () {
        new MutationObserver(followValueAttribute).observe(document.documentElement, {
            subtree: true,
            attributes: true,
            attributeFilter: ['value'],
        });
    };
    if (document.documentElement) observe();
    else document.addEventListener('DOMContentLoaded', observe);
}
