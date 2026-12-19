{{--
    Part of `tedi:date-time-field` (rendered with @include, sharing its
    variables): Angular's `rangeEndsTpl` and `rangeTimeTpl` — the range switch
    with its tab panel, or the two ends stacked.
--}}
@if ($rangeSwitch)
    <div class="tedi-date-time-field__split-time">
        @include('tedi::partials.date-time-field._range-switch-panel', ['panelId' => $rangePanelId, 'inModal' => false])
    </div>
@else
    @foreach ($rangeEnds as $kind => $end)
        <div class="tedi-date-time-field__split-time">
            <div @class([
                'tedi-date-time-field__range-time-header',
                'tedi-date-time-field__range-time-header--centered' => $end['dateLabel'] === '',
            ])>
                <span class="tedi-date-time-field__split-heading">{{ $end['heading'] }}</span>
                @if ($end['dateLabel'] !== '')
                    <span class="tedi-date-time-field__range-date">{{ $end['dateLabel'] }}</span>
                @endif
            </div>
            @include('tedi::partials.date-time-field._range-picker', ['kind' => $kind, 'end' => $end, 'label' => $end['heading'], 'inModal' => false])
        </div>
    @endforeach
@endif
