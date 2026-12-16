{{-- Calendar "With Footer": the four footers (their buttons are inert upstream too). --}}
@if ($variant === 'select-time')
    <div style="display: flex; justify-content: center; width: 100%;">
        <tedi:button variant="neutral" size="small" icon-start="schedule">Select time</tedi:button>
    </div>
@elseif ($variant === 'search-times')
    <div style="display: flex; justify-content: center; width: 100%;">
        <tedi:button icon-end="arrow_forward">Search times</tedi:button>
    </div>
@elseif ($variant === 'cancel-selection')
    <div style="display: flex; justify-content: center; width: 100%;">
        <tedi:button variant="secondary" size="small">Cancel selection</tedi:button>
    </div>
@else
    <div style="display: flex; gap: 0.5rem; width: 100%;">
        <tedi:button variant="secondary" size="small" style="flex: 1;">Cancel</tedi:button>
        <tedi:button size="small" style="flex: 1;">Save</tedi:button>
    </div>
@endif
