{{--
    Angular's ShowAll wraps the pagination in a stateful component: picking
    a page size recomputes `pageCount` from `totalItems / pageSize` and
    resets `page` to 1. That state is the consumer's here (a Livewire
    property bound through `page-size-attributes`), so the story renders
    one state of it, driven by the `pageSize` arg — set it to 97 to see the
    pager hide itself.
--}}
@storybook([
    'name' => 'Show All',
    'order' => 23,
    'status' => 'subset',
    'args' => [
        'pageSize' => 10,
    ],
    'argTypes' => [
        'pageSize' => [
            'control' => ['type' => 'select'],
            'options' => [10, 25, 50, 97],
            'description' => 'Current page size. `pageCount` is derived from it, as the consumer would.',
            'table' => ['category' => 'Story', 'type' => ['summary' => 'number']],
        ],
    ],
])

@php
    $totalItems = 97;
    $pageCount = max(1, (int) ceil($totalItems / max(1, (int) $pageSize)));
@endphp

<tedi:pagination
    :page-count="$pageCount"
    :page="1"
    :total-items="$totalItems"
    :page-size="(int) $pageSize"
    :page-size-options="[10, 25, 50, ['value' => 97, 'label' => 'Kuva kõik']]"
    :page-url="fn ($p) => '?page='.$p"
/>
