@storybook([
    'name' => 'Header Variants',
    'order' => 11,
    'status' => 'subset',
    'args' => [],
])

<div style="display: flex; flex-wrap: wrap; gap: 1rem;">
    <tedi:calendar :current-month="date('Y-m-01')" month-year-select-type="dropdown" />
    <tedi:calendar :current-month="date('Y-m-01')" month-year-select-type="grid" />
    <tedi:calendar :current-month="date('Y-m-01')" month-year-select-type="static" />
</div>
