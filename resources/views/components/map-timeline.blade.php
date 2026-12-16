{{--
    TEDI Map Timeline.
    Port of `Timeline` in
    react/src/community/components/map-components/timeline/timeline.tsx
    (CONVENTIONS.md §13, §13.8: `timeline` → `map-timeline`).

    A time strip for a map: a clock showing the initial date (a popover
    trigger), and a track from `min-date` to `max-date` with a tick per
    `interval`, a labelled large tick every tenth, and a draggable needle.
    `vertical` stands it on its side.

    MARKUP is upstream's, inside one wrapper upstream has not: a
    `display: contents` div carrying `data-tedi-map-timeline`, the scope
    React's stylesheet loads under, because it styles `.tedi-timeline`, which
    the Angular `tedi:timeline` owns (map-timeline.composition.scss; §13.7).
    `class` and other attributes go on the `tedi-timeline` root
    (+ `tedi-timeline--vertical`), which holds:
      - the clock: a `tedi-timeline__clock-wrapper` div (the popover trigger)
        with a `tedi-timeline__clock` of two `<time>`s, the time and the
        `tedi-timeline__date`, then the `expand_more` icon (size 24).
        Upstream's time element names `tedi-timeline__time`, which the module
        has no rule for, so CSS Modules drop it and the port does too;
      - the `tedi-timeline__main-track` with the `__track-bar` (the tiny
        ticks, then one `__tick-group` per labelled tick: a `__tick--large`
        and a `__tick-label` around React's `Text` small secondary, a
        `<p class="text-small tedi-text--secondary">`), the `__track` with
        its empty `__tracks` canvas, and the `__needle` (`__needle-head` with
        a brand `code` icon of size 12, and `__needle-line`).
    In vertical mode upstream adds `tedi-timeline--vertical` to most of these
    elements as well; so does the port.

    DATES. The dates are anything `Carbon::parse()` takes, read and shown in
    the app's timezone (upstream uses the browser's). The labels are
    upstream's fixed `et-EE` formats, whatever the app locale: "07:51",
    "06. mai 2025" and "15. juuli 2025, 07:51", with the month names Chrome's
    ICU data gives. Ticks step by a fixed 1, 7 or 365 days of milliseconds
    from `min-date`, as upstream, so a daylight-saving change shifts their
    wall-clock time.

    POSITIONS. Upstream measures the bar (ResizeObserver) and writes pixel
    offsets; the port writes the same offsets as percentages of the bar,
    server-side, which land on the same pixels without measuring. The needle
    starts at `initial-date`. The canvas is drawn on by nobody upstream;
    `tediMapTimeline` sizes it to the bar as upstream does.

    INTERACTION (`tediMapTimeline`, resources/js/src/map-timeline.js): a click
    on the bar moves the needle, the head drags it. Upstream has no keyboard,
    touch, play or step handling, never moves the clock to the needle, and in
    vertical mode mirrors a click about the bar's middle; the port matches.

    POPOVER. The clock wrapper is a `tedi:popover` trigger placed `bottom`
    (React Popover's default), as in `tedi:map-info`: `tabindex="0"`,
    `aria-haspopup="dialog"`, live `aria-expanded` and, while open,
    `aria-controls`. Click, Enter and Space toggle it; Escape and an outside
    click close it; opening moves focus to the panel. Upstream's `popover`
    prop (PopoverContentProps) is the `popover` named slot: its content is the
    popover's, its attributes (`title`, `show-close`, `max-width`, …) go to
    `tedi:popover-content`. Without the slot the popover opens empty, as
    upstream's does. The popover's `<tedi-popover>` element (upstream's is
    portalled and adds none) is `display: contents`, so the clock wrapper
    stays the timeline's flex item and keeps its `flex-shrink: 0`.
--}}
@props([
    /** Where the needle starts; also the date the clock shows. */
    'initialDate',
    /** Start of the track. */
    'minDate',
    /** End of the track. */
    'maxDate',
    /** day|week|year — the step between ticks. */
    'interval' => 'day',
    /** Stand the timeline on its side: ticks on the left, needle on the right. */
    'vertical' => false,
])

@php
    $parse = fn ($value) => \Illuminate\Support\Carbon::parse($value);
    $initial = $parse($initialDate);
    $min = $parse($minDate);
    $max = $parse($maxDate);

    $intervalMs = match ($interval) {
        'day' => 24 * 60 * 60 * 1000,
        'week' => 7 * 24 * 60 * 60 * 1000,
        'year' => 365 * 24 * 60 * 60 * 1000,
        default => 60 * 1000,
    };

    $monthsLong = ['jaanuar', 'veebruar', 'märts', 'aprill', 'mai', 'juuni', 'juuli', 'august', 'september', 'oktoober', 'november', 'detsember'];
    $monthsShort = ['jaan', 'veebr', 'märts', 'apr', 'mai', 'juuni', 'juuli', 'aug', 'sept', 'okt', 'nov', 'dets'];
    $timeText = fn ($date) => $date->format('H:i');
    $dateText = fn ($date) => $date->format('d').'. '.$monthsLong[$date->month - 1].' '.$date->year;
    $tickText = fn ($date) => $date->format('d').'. '.$monthsShort[$date->month - 1].' '.$date->year.', '.$date->format('H:i');

    $minMs = $min->getTimestampMs();
    $maxMs = $max->getTimestampMs();
    $duration = $maxMs - $minMs;
    $percent = function (int|float $ms) use ($minMs, $duration) {
        $value = $duration > 0 ? (($ms - $minMs) / $duration) * 100 : 0;

        return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.') ?: '0';
    };
    $at = fn (int|float $ms) => \Illuminate\Support\Carbon::createFromTimestampMs($ms, $min->getTimezone());

    // generateTicks()
    $tinyTicks = [];
    $mainTicks = [];
    for ($current = $minMs, $index = 0; $current <= $maxMs; $current += $intervalMs, $index++) {
        $tinyTicks[] = $percent($current);
        if ($index >= 1 && $index % 10 === 0) {
            $mainTicks[] = ['position' => $percent($current), 'label' => $tickText($at($current))];
        }
    }
    if ($mainTicks === [] && $tinyTicks !== []) {
        $mainTicks[] = ['position' => end($tinyTicks), 'label' => $tickText($max)];
    }

    $needle = $percent($initial->getTimestampMs());
    $vertical = (bool) $vertical;
    $axis = $vertical ? 'top' : 'left';

    $popover = $popover ?? null;
    $panelId = \Tedi\Livewire\Tedi::id('tedi-map-timeline');
    // The slot's attributes, for tedi:popover-content (as tedi:map-info).
    $contentProps = ['maxWidth', 'showClose', 'titleId', 'containerId'];
    $contentAttributes = [];
    foreach ($popover?->attributes->getAttributes() ?? [] as $key => $value) {
        $camel = \Illuminate\Support\Str::camel($key);
        $contentAttributes[in_array($camel, $contentProps, true) ? $camel : $key] = $value;
    }
@endphp

<div data-tedi-map-timeline style="display: contents">
    <div
        {{ $attributes->class(['tedi-timeline', 'tedi-timeline--vertical' => $vertical]) }}
        x-data="tediMapTimeline(@js(['needle' => (float) $needle, 'vertical' => $vertical]))"
    >
        <tedi:popover position="bottom" :container-id="$panelId" style="display: contents">
            <x-slot:trigger>
                <tedi:popover-trigger
                    tag="div"
                    :interactive="false"
                    class="tedi-timeline__clock-wrapper"
                    aria-haspopup="dialog"
                    aria-expanded="false"
                    x-bind:aria-expanded="open ? 'true' : 'false'"
                    x-bind:aria-controls="open ? '{{ $panelId }}' : null"
                    x-on:keydown.enter.prevent="toggle()"
                    x-on:keydown.space.prevent="toggle()"
                    x-init="$watch('open', value => value && $nextTick(() => $refs.panel.focus({ preventScroll: true })))"
                ><div class="tedi-timeline__clock"><time>{{ $timeText($initial) }}</time><time class="tedi-timeline__date">{{ $dateText($initial) }}</time></div><tedi:icon name="expand_more" :size="24" /></tedi:popover-trigger>
            </x-slot:trigger>
            <tedi:popover-content :attributes="new \Illuminate\View\ComponentAttributeBag($contentAttributes)">{{ $popover ?? '' }}</tedi:popover-content>
        </tedi:popover>

        <div @class(['tedi-timeline__main-track', 'tedi-timeline--vertical' => $vertical])>
            <div @class(['tedi-timeline__track-bar', 'tedi-timeline--vertical' => $vertical]) x-on:click="click($event)">
                @foreach ($tinyTicks as $position)
                    <span @class(['tedi-timeline__tick--tiny', 'tedi-timeline--vertical' => $vertical]) style="{{ $axis }}: {{ $position }}%"></span>
                @endforeach
                @foreach ($mainTicks as $tick)
                    <div @class(['tedi-timeline__tick-group', 'tedi-timeline--vertical' => $vertical]) style="{{ $axis }}: {{ $tick['position'] }}%">
                        <span @class(['tedi-timeline__tick--large', 'tedi-timeline--vertical' => $vertical])></span>
                        <div @class(['tedi-timeline__tick-label', 'tedi-timeline--vertical' => $vertical])>
                            <tedi:text as="p" modifiers="small" color="secondary">{{ $tick['label'] }}</tedi:text>
                        </div>
                    </div>
                @endforeach
            </div>

            <div @class(['tedi-timeline__track', 'tedi-timeline--vertical' => $vertical])>
                <canvas @class(['tedi-timeline__tracks', 'tedi-timeline--vertical' => $vertical]) width="{{ $vertical ? 1 : 1000 }}" height="{{ $vertical ? 1000 : 1 }}"></canvas>
            </div>
            <div
                @class(['tedi-timeline__needle', 'tedi-timeline--vertical' => $vertical])
                style="{{ $vertical ? 'top: '.$needle.'%; transform: translateY(0)' : 'left: '.$needle.'%; transform: translateX(-50%)' }}"
            >
                <div class="tedi-timeline__needle-head" style="cursor: grab; touch-action: none" x-on:mousedown="dragStart($event)">
                    <tedi:icon name="code" color="brand" :size="12" />
                </div>
                <div @class(['tedi-timeline__needle-line', 'tedi-timeline--vertical' => $vertical])></div>
            </div>
        </div>
    </div>
</div>
