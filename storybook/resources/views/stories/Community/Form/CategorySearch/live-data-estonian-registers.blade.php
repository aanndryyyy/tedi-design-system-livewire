@storybook([
    'name' => 'Live Data (Estonian registers)',
    'order' => 10,
    'status' => 'example',
    'args' => [
        'size' => 'default',
        'mobile' => 'Automatic',
    ],
    'argTypes' => [
        'size' => ['control' => 'inline-radio', 'options' => ['small', 'default', 'large'], 'description' => 'Control size.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => 'default']]],
        'mobile' => ['control' => 'inline-radio', 'options' => ['Automatic', 'Mobile', 'Desktop'], 'description' => 'Automatic follows the below-md breakpoint; Mobile and Desktop override it.', 'table' => ['category' => 'Optional props', 'subcategory' => 'Layout', 'defaultValue' => ['summary' => 'Automatic (below md)']]],
    ],
])

{{-- Not an upstream story: a package-specific example (README, "Package-specific
     stories"). The searches run server-side in
     storybook/resources/views/livewire/category-search-live-data.blade.php,
     against the public In-ADS gazetteer and Äriregister autocomplete. --}}
@php
    $mobileValue = ['Mobile' => true, 'Desktop' => false][$mobile] ?? null;
@endphp

<div style="width: 36rem; max-width: 100%; min-height: 32rem">
    <livewire:category-search-live-data :size="$size" :mobile="$mobileValue" />
</div>
