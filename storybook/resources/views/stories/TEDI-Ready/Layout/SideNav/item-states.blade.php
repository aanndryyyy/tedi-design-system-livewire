@storybook([
    'name' => 'States',
    'order' => 18,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'args' => ['pseudoStates' => [
        'hover' => [
            '[data-state="Hover"] .tedi-sidenav-item__trigger',
            '[data-state="Hover"] .tedi-sidenav-dropdown-item',
            '.tedi-sidenav-dropdown-item[data-state="Hover"]',
            '[data-toggle="Hover"] .tedi-sidenav-toggle',
            '[data-link="hover"] a.tedi-sidenav-item__title',
            '[data-button="hover"] .tedi-sidenav-item__caret-button',
            '[data-sublink="hover"] > .tedi-sidenav-dropdown-parent__row > a.tedi-sidenav-dropdown-item__trigger',
            '[data-subbutton="hover"] > .tedi-sidenav-dropdown-parent__row > .tedi-sidenav-dropdown-parent__toggle',
            '[data-arrow="hover"] > .tedi-sidenav-dropdown-parent__toggle',
        ],
        'active' => [
            '[data-toggle="Active"] .tedi-sidenav-toggle',
            '[data-button="active"] .tedi-sidenav-item__caret-button',
            '[data-subbutton="active"] > .tedi-sidenav-dropdown-parent__row > .tedi-sidenav-dropdown-parent__toggle',
            '[data-arrow="active"] > .tedi-sidenav-dropdown-parent__toggle',
        ],
        'focusVisible' => [
            '[data-link="focus"] a.tedi-sidenav-item__title',
            '[data-button="focus"] .tedi-sidenav-item__caret-button',
            '[data-sublink="focus"] > .tedi-sidenav-dropdown-parent__row > a.tedi-sidenav-dropdown-item__trigger',
            '[data-subbutton="focus"] > .tedi-sidenav-dropdown-parent__row > .tedi-sidenav-dropdown-parent__toggle',
            '[data-arrow="focus"] > .tedi-sidenav-dropdown-parent__toggle',
            '[data-state="Focus"] .tedi-sidenav-item__title',
            '[data-state="Focus"] a.tedi-sidenav-dropdown-item__trigger',
            '[data-state="Focus"] .tedi-sidenav-dropdown-parent__row--trigger',
            '[data-toggle="Focus"] .tedi-sidenav-toggle',
        ],
    ]],
    'argTypes' => ['pseudoStates' => ['table' => ['disable' => true]]],
])

@php
    $states = ['Default', 'Hover', 'Selected', 'Focus'];
    $densities = [
        [['density' => 'default', 'textSize' => 'default']],
        [['density' => 'medium', 'textSize' => 'default'], ['density' => 'medium', 'textSize' => 'small']],
        [['density' => 'compact', 'textSize' => 'default'], ['density' => 'compact', 'textSize' => 'small']],
    ];
    // StateRow: label, attrs (a data-state value, or raw attributes with "="), selected.
    $itemRows = [
        ['label' => 'Default'],
        ['label' => 'Hover', 'attrs' => 'Hover'],
        ['label' => 'Selected', 'selected' => true],
        ['label' => 'Focus', 'attrs' => 'Focus'],
    ];
    // A parent with its own page: the link and the arrow button have their own states.
    $splitRows = [
        ['label' => 'Default'],
        ['label' => 'Hover', 'attrs' => 'data-link="hover"'],
        ['label' => 'Focus', 'attrs' => 'data-link="focus"'],
        ['label' => 'Selected', 'selected' => true],
        ['label' => 'Selected – Hover', 'attrs' => 'data-link="hover"', 'selected' => true],
        ['label' => 'Selected – Focus', 'attrs' => 'data-link="focus"', 'selected' => true],
        ['label' => 'Button hover', 'attrs' => 'data-button="hover"'],
        ['label' => 'Button active', 'attrs' => 'data-button="active"'],
        ['label' => 'Button focus', 'attrs' => 'data-button="focus"'],
        ['label' => 'Selected – Button hover', 'attrs' => 'data-button="hover"', 'selected' => true],
        ['label' => 'Selected – Button focus', 'attrs' => 'data-button="focus"', 'selected' => true],
    ];
    $wrapperOf = fn (string $attrs) => $attrs === '' ? '' : (str_contains($attrs, '=') ? $attrs : 'data-state="'.e($attrs).'"');
    $types = ['link', 'parent', 'parent-link'];
    // A subitem parent with its own page: the link and the arrow button have their own states.
    $subitemSplitStates = [
        'Hover link' => [['data-sublink' => 'hover'], false],
        'Hover button' => [['data-subbutton' => 'hover'], false],
        'Focus link' => [['data-sublink' => 'focus'], false],
        'Focus button' => [['data-subbutton' => 'focus'], false],
        'Selected – Hover button' => [['data-subbutton' => 'hover'], true],
        'Selected – Focus link' => [['data-sublink' => 'focus'], true],
        'Selected – Focus button' => [['data-subbutton' => 'focus'], true],
    ];
    $secondarySplitRows = array_map(fn ($row) => isset($row['attrs']) ? ['attrs' => str_replace(['data-link', 'data-button'], ['data-sublink', 'data-subbutton'], $row['attrs'])] + $row : $row, $splitRows);
    // "a=b" → ['a' => 'b'], for the secondary items' own attributes.
    $attrArray = function (string $attrs) {
        preg_match_all('/([\w-]+)="([^"]*)"/', $attrs, $m, PREG_SET_ORDER);

        return array_column($m, 2, 1);
    };
@endphp

@include('story-partials.sidenav.states-styles')
<style>
    /* Port-only: the secondary examples are real collapsed navs, so their floating collapse button is hidden too. */
    .tedi-sidenav-states__secondary > tedi-tooltip { display: none !important; }
</style>
@include('story-partials.sidenav.desktop-only', ['note' => 'The item states are shown on the desktop side navigation. Open this story on a screen at least 62rem wide (992px at a 16px base font size).'])
<div class="tedi-sidenav-desktop-only">
    <tedi:text as="h3" modifiers="h4" class="tedi-sidenav-states__title">Side navigation item</tedi:text>
    @foreach (['Default' => [$itemRows, 0], 'Has child items' => [$itemRows, 1], 'Has child items and is separate page' => [$splitRows, 2]] as $title => [$rows, $type])
        <tedi:text as="h4" modifiers="h4" class="tedi-sidenav-states__title">{{ $title }}</tedi:text>
        <div class="tedi-sidenav-states tedi-sidenav-states--density">
            <div class="tedi-sidenav-states__head">State</div>
            <div class="tedi-sidenav-states__head">Default (16 px)</div>
            <div class="tedi-sidenav-states__head">Medium (16 / 14 px)</div>
            <div class="tedi-sidenav-states__head">Compact (16 / 14 px)</div>
            @foreach ($rows as $row)
                <div class="tedi-sidenav-states__state">
                    <div class="tedi-sidenav-states__tags">
                        @foreach (explode(' – ', $row['label']) as $part)
                            <tedi:tag type="secondary">{{ $part }}</tedi:tag>
                        @endforeach
                    </div>
                </div>
                @foreach ($densities as $inputs)
                    <div class="tedi-sidenav-states__examples">
                        @foreach ($inputs as $input)
                            @include('story-partials.sidenav.states-nav', [
                                'label' => $title.', '.$row['label'].', density='.$input['density'].($input['textSize'] === 'small' ? ' textSize=small' : ''),
                                'wrapper' => $wrapperOf($row['attrs'] ?? ''),
                                'item' => $types[$type],
                                'selected' => $row['selected'] ?? false,
                                'density' => $input['density'],
                                'textSize' => $input['textSize'],
                            ])
                        @endforeach
                    </div>
                @endforeach
            @endforeach
        </div>
    @endforeach

    <tedi:text as="h3" modifiers="h4" class="tedi-sidenav-states__title">Subitem</tedi:text>
    <div class="tedi-sidenav-states">
        <div class="tedi-sidenav-states__head">State</div>
        <div class="tedi-sidenav-states__head">Component</div>
        @foreach (array_merge($states, array_keys($subitemSplitStates)) as $state)
            <div class="tedi-sidenav-states__state">
                <div class="tedi-sidenav-states__tags">
                    @foreach (explode(' – ', $state) as $part)
                        <tedi:tag type="secondary">{{ $part }}</tedi:tag>
                    @endforeach
                </div>
            </div>
            <div class="tedi-sidenav-states__examples">
                @if (isset($subitemSplitStates[$state]))
                    @include('story-partials.sidenav.states-nav', ['label' => 'Subitem '.$state, 'item' => 'split-subitem', 'subAttrs' => $subitemSplitStates[$state][0], 'subSelected' => $subitemSplitStates[$state][1]])
                @else
                    @foreach ($state === 'Default' ? [0] : [0, 1] as $target)
                        @include('story-partials.sidenav.states-nav', ['label' => 'Subitem '.$state.' '.($target + 1), 'item' => 'subitem', 'state' => $state, 'target' => $target])
                    @endforeach
                @endif
            </div>
        @endforeach
    </div>

    <tedi:text as="h3" modifiers="h4" class="tedi-sidenav-states__title">Collapsed item</tedi:text>
    <div class="tedi-sidenav-states tedi-sidenav-states--collapsed">
        <div class="tedi-sidenav-states__head">State</div>
        <div class="tedi-sidenav-states__head">With text</div>
        <div class="tedi-sidenav-states__head">Icon only</div>
        @foreach ($states as $state)
            <div class="tedi-sidenav-states__state">
                <div class="tedi-sidenav-states__tags">
                    <tedi:tag type="secondary">{{ $state }}</tedi:tag>
                </div>
            </div>
            @foreach ([false, true] as $iconsOnly)
                <div class="tedi-sidenav-states__examples">
                    @include('story-partials.sidenav.states-nav', [
                        'label' => 'Collapsed '.$state.($iconsOnly ? ', icon only' : ''),
                        'wrapper' => $wrapperOf($state),
                        'item' => 'link',
                        'selected' => $state === 'Selected',
                        'collapsed' => true,
                        'iconsOnly' => $iconsOnly,
                    ])
                </div>
            @endforeach
        @endforeach
    </div>

    <tedi:text as="h3" modifiers="h4" class="tedi-sidenav-states__title">Side navigation item secondary</tedi:text>
    @foreach (['Default' => [$itemRows, 0], 'Has child items' => [$itemRows, 1], 'Has child items and is separate page' => [$secondarySplitRows, 2]] as $title => [$rows, $type])
        <tedi:text as="h4" modifiers="h4" class="tedi-sidenav-states__title">{{ $title }}</tedi:text>
        <div class="tedi-sidenav-states tedi-sidenav-states--sizes">
            <div class="tedi-sidenav-states__head">State</div>
            <div class="tedi-sidenav-states__head">Default (16 px)</div>
            <div class="tedi-sidenav-states__head">Small (14 px)</div>
            @foreach ($rows as $row)
                @php
                    $attrs = $row['attrs'] ?? '';
                    $itemAttrs = str_contains($attrs, '=') ? $attrArray($attrs) : [];
                @endphp
                <div class="tedi-sidenav-states__state">
                    <div class="tedi-sidenav-states__tags">
                        @foreach (explode(' – ', $row['label']) as $part)
                            <tedi:tag type="secondary">{{ $part }}</tedi:tag>
                        @endforeach
                    </div>
                </div>
                @foreach ([false, true] as $small)
                    <div class="tedi-sidenav-states__examples">
                        {{-- Upstream: a div with the nav's classes in a collapsed scope; here a real collapsed nav. --}}
                        <tedi:sidenav
                            :aria-label="'Secondary '.$title.', '.$row['label']"
                            :collapsible="true"
                            :default-collapsed="true"
                            class="tedi-sidenav-states__secondary"
                            :data-state="$attrs !== '' && ! str_contains($attrs, '=') ? $attrs : null"
                        >
                            <div class="tedi-sidenav-dropdown-wrapper tedi-sidenav-dropdown-wrapper--secondary tedi-sidenav-dropdown-wrapper--open">
                                <ul @class(['tedi-sidenav-dropdown', 'tedi-sidenav-dropdown--open', 'tedi-sidenav-dropdown--small' => $small])>
                                    @include('story-partials.sidenav.states-secondary-item', ['type' => $type, 'itemAttrs' => $itemAttrs, 'selected' => $row['selected'] ?? false])
                                </ul>
                            </div>
                        </tedi:sidenav>
                    </div>
                @endforeach
            @endforeach
        </div>
    @endforeach

    <tedi:text as="h3" modifiers="h4" class="tedi-sidenav-states__title">Side navigation collapse</tedi:text>
    <div class="tedi-sidenav-states tedi-sidenav-states--sizes">
        <div class="tedi-sidenav-states__head">State</div>
        <div class="tedi-sidenav-states__head">Primary</div>
        <div class="tedi-sidenav-states__head">Secondary</div>
        @foreach (['Default', 'Hover', 'Active', 'Focus', 'Hover selected'] as $state)
            @php
                $verb = strtolower(explode(' ', $state)[0]);
                $isSelected = str_ends_with($state, 'selected');
            @endphp
            <div class="tedi-sidenav-states__state">
                <div class="tedi-sidenav-states__tags">
                    <tedi:tag type="secondary">{{ $state }}</tedi:tag>
                </div>
            </div>
            <div class="tedi-sidenav-states__examples">
                <div class="tedi-sidenav tedi-sidenav--medium tedi-sidenav-states__arrow" @if ($state !== 'Default') data-button="{{ $verb }}" @endif>
                    <div @class(['tedi-sidenav-item', 'tedi-sidenav-item--selected' => $isSelected])>
                        <div class="tedi-sidenav-item__trigger">
                            <button type="button" class="tedi-sidenav-item__caret-button" aria-label="{{ $state }}">
                                <tedi:icon name="expand_more" class="tedi-sidenav-item__caret" color="white" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="tedi-sidenav-states__examples">
                <div class="tedi-sidenav tedi-sidenav--collapsed tedi-sidenav-states__secondary tedi-sidenav-states__arrow">
                    <div class="tedi-sidenav-dropdown-wrapper tedi-sidenav-dropdown-wrapper--secondary tedi-sidenav-dropdown-wrapper--open" @if ($state !== 'Default') data-arrow="{{ $verb }}" @endif @if ($isSelected) data-arrow-selected @endif>
                        <button type="button" class="tedi-sidenav-dropdown-parent__toggle" aria-label="{{ $state }}">
                            <tedi:icon name="expand_more" class="tedi-sidenav-item__caret" color="inherit" />
                        </button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<tedi:text as="h3" modifiers="h4" class="tedi-sidenav-states__title">Side navigation toggle</tedi:text>
<div class="tedi-sidenav-states tedi-sidenav-states--sizes">
    <div class="tedi-sidenav-states__head">State</div>
    <div class="tedi-sidenav-states__head">Show text = False</div>
    <div class="tedi-sidenav-states__head">Show text = True</div>
    @foreach (['Default', 'Hover', 'Active', 'Focus', 'Selected'] as $state)
        <div class="tedi-sidenav-states__state">
            <div class="tedi-sidenav-states__tags">
                <tedi:tag type="secondary">{{ $state }}</tedi:tag>
            </div>
        </div>
        @foreach ([false, true] as $showLabel)
            <div class="tedi-sidenav-states__examples">
                <div data-toggle="{{ $state }}">
                    <tedi:sidenav.toggle :mobile="true" :mobile-open="$state === 'Selected'" :show-label="$showLabel" />
                </div>
            </div>
        @endforeach
    @endforeach
</div>
