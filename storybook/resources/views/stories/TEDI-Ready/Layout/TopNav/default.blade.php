@storybook([
    'name' => 'Default',
    'order' => 1,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [
        'ariaLabel' => 'Peamenüü',
        'submenuFit' => 'full',
        'maxWidth' => 'xxl',
        'textSize' => 'default',
        'submenuTextSize' => 'default',
        'itemSelected' => false,
        'itemIconLeft' => '',
        'itemIconRight' => '',
        'itemHref' => '#',
        'itemTarget' => '',
        'itemRel' => '',
        'groupTitle' => 'Abielu',
        'groupIcon' => '',
        'subitemSelected' => false,
        'subitemHref' => '#',
        'subitemTarget' => '',
        'subitemRel' => '',
    ],
    'argTypes' => [
        'ariaLabel' => [
            'description' => 'Accessible name of the nav landmark.',
            'control' => 'text',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'string']],
        ],
        'submenuFit' => [
            'description' => 'Width of the submenu: the whole navigation, or its groups under the open item.',
            'control' => 'radio',
            'options' => ['full', 'content'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TopNavSubmenuFit'], 'defaultValue' => ['summary' => 'full']],
        ],
        'maxWidth' => [
            'description' => 'Max width of the items and the full-width submenu inside the bar.',
            'control' => 'text',
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TopNavMaxWidth'], 'defaultValue' => ['summary' => 'xxl']],
        ],
        'textSize' => [
            'description' => 'Text size of the items in the bar: 16px or 14px. The mobile menu keeps its own size.',
            'control' => 'radio',
            'options' => ['default', 'small'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TopNavTextSize'], 'defaultValue' => ['summary' => 'default']],
        ],
        'submenuTextSize' => [
            'description' => 'Text size of the links in the submenu: 16px or 14px. The mobile menu keeps its own size.',
            'control' => 'radio',
            'options' => ['default', 'small'],
            'table' => ['category' => 'inputs', 'type' => ['summary' => 'TopNavTextSize'], 'defaultValue' => ['summary' => 'default']],
        ],
        'itemSelected' => [
            'name' => 'selected',
            'description' => 'Marks the item as the current page or section; an item with a submenu starts open.',
            'control' => 'boolean',
            'table' => ['category' => 'top-nav-item', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'itemIconLeft' => [
            'name' => 'iconLeft',
            'description' => 'Name of the icon before the label.',
            'control' => 'text',
            'table' => ['category' => 'top-nav-item', 'type' => ['summary' => 'string']],
        ],
        'itemIconRight' => [
            'name' => 'iconRight',
            'description' => 'Name of the icon after the label, e.g. `arrow_outward` for an external link.',
            'control' => 'text',
            'table' => ['category' => 'top-nav-item', 'type' => ['summary' => 'string']],
        ],
        'itemHref' => [
            'name' => 'href',
            'description' => 'URL of a plain `a href` link. Not used when the item has a submenu.',
            'control' => 'text',
            'table' => ['category' => 'top-nav-item', 'type' => ['summary' => 'string']],
        ],
        'itemTarget' => [
            'name' => 'target',
            'description' => 'Where the link opens, e.g. `_blank` for a new tab.',
            'control' => 'text',
            'table' => ['category' => 'top-nav-item', 'type' => ['summary' => 'string']],
        ],
        'itemRel' => [
            'name' => 'rel',
            'description' => "The link's `rel` attribute. With `target=\"_blank\"` it defaults to `noopener noreferrer`.",
            'control' => 'text',
            'table' => ['category' => 'top-nav-item', 'type' => ['summary' => 'string']],
        ],
        'groupTitle' => [
            'name' => 'title',
            'description' => 'Title above the links; without it the group is a plain list.',
            'control' => 'text',
            'table' => ['category' => 'top-nav-group', 'type' => ['summary' => 'string']],
        ],
        'groupIcon' => [
            'name' => 'icon',
            'description' => 'Name of the icon before the title.',
            'control' => 'text',
            'table' => ['category' => 'top-nav-group', 'type' => ['summary' => 'string']],
        ],
        'subitemSelected' => [
            'name' => 'selected',
            'description' => 'Marks the link as the current page.',
            'control' => 'boolean',
            'table' => ['category' => 'top-nav-subitem', 'type' => ['summary' => 'boolean'], 'defaultValue' => ['summary' => 'false']],
        ],
        'subitemHref' => [
            'name' => 'href',
            'description' => 'URL of a plain `a href` link.',
            'control' => 'text',
            'table' => ['category' => 'top-nav-subitem', 'type' => ['summary' => 'string']],
        ],
        'subitemTarget' => [
            'name' => 'target',
            'description' => 'Where the link opens, e.g. `_blank` for a new tab.',
            'control' => 'text',
            'table' => ['category' => 'top-nav-subitem', 'type' => ['summary' => 'string']],
        ],
        'subitemRel' => [
            'name' => 'rel',
            'description' => "The link's `rel` attribute. With `target=\"_blank\"` it defaults to `noopener noreferrer`.",
            'control' => 'text',
            'table' => ['category' => 'top-nav-subitem', 'type' => ['summary' => 'string']],
        ],
    ],
])

@php
    $data = require resource_path('views/story-partials/top-nav/data.php');
    $marriage = $data['marriage'];
    $content = $submenuFit === 'content';
@endphp

{{-- The top-nav-item controls drive "Avaleht"; the top-nav-group and
     top-nav-subitem controls drive the first group of "Perekond" and its
     first subitem. --}}
@php ob_start(); @endphp
    <tedi:top-nav-group :title="$groupTitle ?: null" :icon="$groupIcon ?: null">
        <tedi:top-nav-subitem
            :selected="(bool) $subitemSelected"
            :href="$subitemHref ?: null"
            :target="$subitemTarget ?: null"
            :rel="$subitemRel ?: null"
        >{{ $marriage['links'][0] }}</tedi:top-nav-subitem>
        @foreach (array_slice($marriage['links'], 1) as $link)
            <tedi:top-nav-subitem href="#">{{ $link }}</tedi:top-nav-subitem>
        @endforeach
    </tedi:top-nav-group>
    @include('story-partials.top-nav.groups', ['groups' => array_slice($data['familyGroups'], 1)])
@php $groups = new \Illuminate\Support\HtmlString(ob_get_clean()); @endphp

<tedi:top-nav
    :aria-label="$ariaLabel"
    :submenu-fit="$submenuFit"
    :max-width="$maxWidth"
    :text-size="$textSize"
    :submenu-text-size="$submenuTextSize"
>
    <tedi:top-nav-item
        :selected="(bool) $itemSelected"
        :icon-left="$itemIconLeft ?: null"
        :icon-right="$itemIconRight ?: null"
        :href="$itemHref ?: null"
        :target="$itemTarget ?: null"
        :rel="$itemRel ?: null"
    >Avaleht</tedi:top-nav-item>
    @if ($content)
        <tedi:top-nav-item key="perekond">Perekond
            <x-slot:submenu>{{ $groups }}</x-slot:submenu>
        </tedi:top-nav-item>
    @else
        <tedi:top-nav-item key="perekond">Perekond</tedi:top-nav-item>
    @endif
    <tedi:top-nav-item href="#">Hüvitised ja toetused</tedi:top-nav-item>
    <tedi:top-nav-item href="#">Töö ja töösuhted</tedi:top-nav-item>
    <tedi:top-nav-item href="#">Liiklus ja sõidukid</tedi:top-nav-item>
    <tedi:top-nav-item href="#">Minu andmed</tedi:top-nav-item>

    <x-slot:submenu>
        @unless ($content)
            <tedi:top-nav-submenu for="perekond">{{ $groups }}</tedi:top-nav-submenu>
        @endunless
    </x-slot:submenu>
</tedi:top-nav>
