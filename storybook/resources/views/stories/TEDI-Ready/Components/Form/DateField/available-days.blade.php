@storybook([
    'name' => 'Available Days',
    'order' => 14,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

@php
    // Angular whitelists with `availableDays`; the whitelist/blacklist matchers
    // collapse into the flat `disabled-days` array in this port, so every day
    // except the four highlighted ones is listed.
    $available = [
        date('Y-m-d', strtotime('-1 day')),
        date('Y-m-d', strtotime('+4 days')),
        date('Y-m-d', strtotime('+5 days')),
        date('Y-m-d', strtotime('+6 days')),
    ];

    // A year either side of today, so the months the chevrons move to are
    // covered too.
    $disabled = [];
    $end = strtotime(date('Y-m-01').' +13 months');
    for ($day = strtotime(date('Y-m-01').' -12 months'); $day < $end; $day = strtotime('+1 day', $day)) {
        if (! in_array(date('Y-m-d', $day), $available, true)) {
            $disabled[] = date('Y-m-d', $day);
        }
    }
@endphp

{{-- The picker state lives in a Livewire owner: storybook/resources/views/livewire/date-field-state.blade.php. --}}
<livewire:date-field-state
    label="Kuupäev"
    :feedback="['text' => 'Ainult esiletõstetud päevad on valitavad.']"
    :field="['inputId' => 'date-available', 'disabledDays' => $disabled, 'open' => true]"
/>
