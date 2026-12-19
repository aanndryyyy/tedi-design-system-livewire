@storybook([
    'name' => 'Restricted Height',
    'order' => 5,
    'status' => 'stable',
    'args' => [],
    'argTypes' => [],
])

{{--
    Use `max-height` to cap the option list per filter. The list scrolls inside
    the cap, while the search field and "Clear selection" stay in place. A
    number is treated as pixels.
--}}
@php
    $options = array_map(fn ($i) => ['label' => 'Raviasutus '.$i, 'value' => (string) $i], range(1, 20));
@endphp

<div style="background: var(--general-surface-primary); padding: 24px; min-height: 420px;">
    <div class="flex flex-wrap gap-2">
        <tedi:filter
            text="Raviasutus"
            :allow-multiple="true"
            :options="$options"
            :value="['4']"
            :show-search="true"
            :show-select-all="true"
            :show-clear="true"
            :max-height="280"
        />
        <tedi:filter
            text="Raviasutus (single)"
            :options="$options"
            value="4"
            :max-height="280"
        />
    </div>
</div>
