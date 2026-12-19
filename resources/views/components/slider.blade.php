{{--
    TEDI Slider.
    Port of angular/src/tedi/components/form/slider/{slider.component.ts,slider.component.html}

    Root element: Angular's selector is the ELEMENT `tedi-slider`, but the
    vendored SCSS contains no `tedi-slider { … }` element rule — every rule keys
    on `.tedi-slider`/`.tedi-slider__*`. Per the batch ruling (CONVENTIONS.md §4,
    "element selectors in the vendored SCSS"), that renders as a plain <div>
    carrying the host class, like radio-card-group.blade.php.

    `{{ $attributes }}` sits on the <input type="range">, not on the wrapper, so
    a consumer's `wire:model` binds to the real form control — the native-control
    carve-out select.blade.php takes (CONVENTIONS.md §6 overriding §4). A
    consumer-supplied `class` therefore merges onto the <input>, not the root
    <div>. Host classes are built with @class([...]); nothing is concatenated.

    CLIENT STATE (`Alpine.data('tediSlider')`, resources/js/src/slider.js):
    the value follows the native input, so the progress fill, the
    `showCurrentValue` label and the thumb tooltip's text move with dragging
    and the keyboard; `isHovered` / `isFocused` / `isDragging` drive the
    tooltip and `tedi-slider--dragging`. Without the bundle the server render
    stays as it was: static fill and labels, no tooltip opening.

    THUMB TOOLTIP: Angular's `<tedi-tooltip openWith="none" position="top"
    [offset]="0" [open]="tooltipOpen()" [trackPosition]="isDragging() ||
    isFocused()">` with a non-interactive `.tedi-slider__thumb-anchor` trigger.
    Here the same `<tedi:tooltip>`; the two live inputs reach its `tediOverlay`
    scope through an `x-effect`, and its content's text through `x-text`.
    Rendered only when `tooltip` is on and the slider is not disabled
    (`canShowTooltip()`). The anchor is `pointer-events: none` and is placed by
    the track's `--tedi-slider-progress-ratio`, so it sits over the thumb.

    The `x-data` expression carries nothing that changes with the value — the
    value and range are read off the input — because Livewire re-initialises
    an Alpine component whose `x-data` changed in a morph, which would drop
    the focus / hover state (and with it the tooltip) on every
    `wire:model.live` round trip.

    `valueFormatter` is a PHP callable the browser cannot run, so the server
    formats every reachable value (one per step, at most 1001) and hands the
    list to `tediSlider`. A range of more steps falls back to the bare number
    in the browser; the server-rendered value is still formatted.

    CLASSES (CONVENTIONS.md §4):

      * `tedi-slider--invalid` — DROPPED. Angular's classes() pushes it when
        isInvalid(), but dist/tedi.css ships NO rule for it (verified: 0
        matches). `isInvalid()` still drives `aria-invalid` on the input, which
        is the part that carries meaning. Restore the class here if TEDI ever
        ships the rule.
      * `tedi-slider--dragging` — styled, and pure client-side pointer state:
        never in the server render, bound by Alpine while a drag is in
        progress (after the real `class` attribute, §4).

    NOT PORTED: ControlValueAccessor — `wire:model` on the native input
    replaces it.

    DIVERGENCE from the batch's "don't unconditionally emit value=''" rule:
    `value` IS emitted unconditionally here. A `type="range"` input has no empty
    state — omit `value` and the browser parks the thumb at `min + (max-min)/2`,
    which would then disagree with the `--tedi-slider-progress` custom properties
    computed from `$value`. Emitting is strictly better, and Angular does the
    same (`[value]="clampedValue()"`). Consumers binding `wire:model` should also
    pass `:value` so the first paint matches the bound state.

    Angular's writeValue() maps a null/NaN value to `min()`; `$value ?? $min` in
    the clamp reproduces that.

    `hideLabel` (9.0 sync): upstream dropped the slider's own
    `tedi-slider__label--reserve-space` rule and class. The label now carries
    the state itself, through the label component's `visuallyHidden` input —
    `labelVisuallyHidden()` maps `'keep-space'` to `'reserve-space'`, which
    the label renders as `tedi-label--reserve-space` (`true` stays `sr-only`).
--}}
@props([
    /** Id for the range <input>, also the label's `for`. Auto-generated (Tedi::id()) when omitted. */
    'inputId' => null,
    /** Name attribute of the underlying input. */
    'name' => null,
    /** Label rendered above the slider. */
    'label' => null,
    /** false|true|'keep-space' — true hides the label visually (sr-only), 'keep-space' also keeps its line of layout (tedi-label--reserve-space). */
    'hideLabel' => false,
    /** Marks the field as required. */
    'required' => false,
    /** Minimum allowed value. */
    'min' => 0,
    /** Maximum allowed value. */
    'max' => 100,
    /** Step size. */
    'step' => 1,
    /** Current value. */
    'value' => 0,
    /** Disables the slider. */
    'disabled' => false,
    /** Marks the slider as invalid. Drives aria-invalid; the unstyled tedi-slider--invalid class is dropped (see header). */
    'invalid' => false,
    /** Text rendered to the left of the track (e.g. the minimum value). */
    'minLabel' => null,
    /** Text rendered to the right of the track (e.g. the maximum value). Ignored when showCurrentValue is true. */
    'maxLabel' => null,
    /** Render the current value to the right of the track instead of maxLabel. */
    'showCurrentValue' => false,
    /**
     * Formats the current value for the showCurrentValue label. Angular's
     * `(value: number) => string` function input becomes any PHP callable —
     * a closure, 'number_format', or [$obj, 'method']. Used by the thumb
     * tooltip and the showCurrentValue label.
     */
    'valueFormatter' => null,
    /** Show a tooltip with the current value above the thumb while hovered, focused or dragged. */
    'tooltip' => true,
    /** Feedback text below the slider: ['text' => ..., 'type' => 'hint', 'position' => 'left']. */
    'feedbackText' => null,
    /** Accessible label used when no visible `label` is provided. */
    'ariaLabel' => null,
    /** Id of an element that labels the slider, used when no visible `label` is provided. */
    'ariaLabelledby' => null,
    /** Human-readable text alternative of the current value. */
    'ariaValuetext' => null,
])

@php
    // Unconditional: the input id, the label's `for` and feedbackId all read it.
    $inputId = $inputId ?? \Tedi\Livewire\Tedi::id('tedi-slider');

    $min = (float) $min;
    $max = (float) $max;

    // isInvalid()
    $isInvalid = (bool) $invalid || (is_array($feedbackText) && ($feedbackText['type'] ?? null) === 'error');

    // clampedValue() — writeValue()'s null/NaN → min() fallback folded in.
    $numericValue = is_numeric($value) ? (float) $value : $min;
    $clampedValue = min($max, max($min, $numericValue));

    // progress() — guards max === min, as Angular does.
    $progress = $max === $min ? 0 : (($clampedValue - $min) / ($max - $min)) * 100;

    // progressStyle()
    $progressStyle = [
        '--tedi-slider-progress: '.$progress.'%',
        '--tedi-slider-progress-ratio: '.($progress / 100),
    ];

    // formattedValue()
    $formattedValue = is_callable($valueFormatter)
        ? (string) call_user_func($valueFormatter, $clampedValue)
        : (string) (0 + $clampedValue);

    // The formatter's output for every value the input can take, for the
    // browser (see the header). Values are min + i * step, rounded to the
    // decimals of min and step so 0.1 steps do not drift.
    // canShowTooltip()
    $canShowTooltip = $tooltip && ! $disabled;

    // Only when the browser shows the value: the tooltip or the current-value label.
    $formats = null;
    $stepSize = (float) $step;
    if (($canShowTooltip || $showCurrentValue) && is_callable($valueFormatter) && $stepSize > 0 && $max >= $min) {
        $count = (int) floor(($max - $min) / $stepSize + 1e-9) + 1;
        if ($count <= 1001) {
            $decimalsOf = static function (float $number): int {
                $text = rtrim(rtrim(sprintf('%.10F', $number), '0'), '.');
                $dot = strpos($text, '.');

                return $dot === false ? 0 : strlen($text) - $dot - 1;
            };
            $decimals = max($decimalsOf($min), $decimalsOf($stepSize));
            $formats = [];
            for ($i = 0; $i < $count; $i++) {
                $formats[] = (string) call_user_func($valueFormatter, 0 + round($min + $i * $stepSize, $decimals));
            }
        }
    }


    // rightLabel()
    $rightLabel = $showCurrentValue ? $formattedValue : $maxLabel;

    // feedbackId()
    $feedbackId = $feedbackText ? $inputId.'-feedback' : null;

    // describedBy.attribute() (Angular 11, #984): the host's ids, then the
    // feedback text id.
    $describedBy = array_values(array_unique(array_filter(array_merge(
        preg_split('/\s+/', (string) $attributes->get('aria-describedby', '')),
        [$feedbackId],
    ))));

    // labelVisuallyHidden(): 'keep-space' becomes the label's 'reserve-space'.
    $labelVisuallyHidden = $hideLabel === 'keep-space' ? 'reserve-space' : ($hideLabel === true);
@endphp

<div @class([
        'tedi-slider',
        'tedi-slider--disabled' => (bool) $disabled,
    ])
    x-data="tediSlider({
        formats: {{ \Illuminate\Support\Js::from($formats) }},
        disabled: {{ $disabled ? 'true' : 'false' }},
    })"
    x-bind:class="{ 'tedi-slider--dragging': sliderDragging }"
>
    @if ($label)
        <tedi:form.label :for="$inputId" :required="$required" :visually-hidden="$labelVisuallyHidden">{{ $label }}</tedi:form.label>
    @endif

    <div class="tedi-slider__container">
        <div class="tedi-slider__track-row">
            @if ($minLabel !== null)
                <span class="tedi-slider__range-label" aria-hidden="true">{{ $minLabel }}</span>
            @endif

            <div class="tedi-slider__track" style="{{ implode('; ', $progressStyle) }}" x-bind:style="sliderProgressStyle">
                <input
                    type="range"
                    @disabled($disabled)
                    @if ($required) required @endif
                    {{ $attributes->except('aria-describedby')->class(['tedi-slider__input'])->merge([
                        // Always present, so merged unfiltered — array_filter()
                        // would drop value="0", min="0" and step="0".
                        'id' => $inputId,
                        'min' => 0 + $min,
                        'max' => 0 + $max,
                        'step' => $step,
                        'value' => 0 + $clampedValue,
                    ])->merge(array_filter([
                        'name' => $name,
                        'aria-invalid' => $isInvalid ? 'true' : null,
                        'aria-describedby' => $describedBy !== [] ? implode(' ', $describedBy) : null,
                        'aria-label' => $ariaLabel,
                        'aria-labelledby' => $ariaLabelledby,
                        'aria-valuetext' => $ariaValuetext,
                    ])) }}
                />

                @if ($canShowTooltip)
                    <tedi:tooltip
                        open-with="none"
                        position="top"
                        :offset="0"
                        x-effect="open = sliderTooltipOpen; trackPosition = sliderDragging || sliderFocused"
                    >
                        <tedi:tooltip-trigger class="tedi-slider__thumb-anchor" :interactive="false"></tedi:tooltip-trigger>
                        <tedi:tooltip-content x-text="sliderFormatted">{{ $formattedValue }}</tedi:tooltip-content>
                    </tedi:tooltip>
                @endif
            </div>

            @if ($rightLabel !== null)
                <span
                    class="tedi-slider__range-label"
                    @if ($showCurrentValue) aria-live="polite" x-text="sliderFormatted" @else aria-hidden="true" @endif
                >{{ $rightLabel }}</span>
            @endif
        </div>

        {{-- Angular's <ng-content select="[sliderAddon]" /> — always rendered,
             so the container keeps its layout whether or not it is filled. --}}
        <div class="tedi-slider__addon">{{ $addon ?? '' }}</div>
    </div>

    @if ($feedbackText)
        <tedi:feedback-text
            :id="$feedbackId"
            :text="$feedbackText['text']"
            :type="$feedbackText['type'] ?? 'hint'"
            :position="$feedbackText['position'] ?? 'left'"
        />
    @endif
</div>
