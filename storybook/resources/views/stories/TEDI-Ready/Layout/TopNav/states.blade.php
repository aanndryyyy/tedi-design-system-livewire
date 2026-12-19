@storybook([
    'name' => 'States',
    'order' => 10,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [
        'pseudoStates' => [
            'hover' => ['[data-state="Hover"] .tedi-top-nav__link', '[data-state="Hover"] .tedi-top-nav__subitem-link'],
            'active' => ['[data-state="Active"] .tedi-top-nav__link', '[data-state="Active"] .tedi-top-nav__subitem-link'],
            'focusVisible' => ['[data-state="Focus"] .tedi-top-nav__link', '[data-state="Focus"] .tedi-top-nav__subitem-link'],
        ],
    ],
    'argTypes' => [
        'pseudoStates' => ['table' => ['disable' => true]],
    ],
])

@php
    $data = require resource_path('views/story-partials/top-nav/data.php');
    $states = ['Default', 'Hover', 'Active', 'Selected', 'Focus'];
    // Blade source, kept in @php: a component tag anywhere else in the file is compiled.
    $item = fn (string $label, string $attrs) => '<tedi:top-nav-item href="#"'.$attrs.'>'.$label.'</tedi:top-nav-item>';
    $openItem = '<tedi:top-nav-item key="perekond" selected>Perekond</tedi:top-nav-item>';
    $subitemPanel = fn (bool $selected) => '<tedi:top-nav-submenu for="perekond"><tedi:top-nav-group><tedi:top-nav-subitem href="#"'.($selected ? ' selected' : '').'>Abiellumine</tedi:top-nav-subitem></tedi:top-nav-group></tedi:top-nav-submenu>';
    $panelSource = "<tedi:top-nav-submenu for=\"perekond\">@include('story-partials.top-nav.groups')</tedi:top-nav-submenu>";
@endphp

@include('story-partials.top-nav.styles')

{{-- Hover, active and focus come from the browser; only `selected` is set by the consumer. --}}
<tedi:text as="h3" modifiers="h4" class="story-top-nav-title">Top navigation item</tedi:text>
<div class="story-top-nav-table story-top-nav-table--sizes">
    <div class="story-top-nav-table__head">State</div>
    <div class="story-top-nav-table__head">Default text size</div>
    <div class="story-top-nav-table__head">Small text size</div>
    @foreach ($states as $index => $state)
        <div class="story-top-nav-table__cell"><tedi:tag type="secondary">{{ $state }}</tedi:tag></div>
        @foreach ([false, true] as $small)
            @php
                $selected = $state === 'Selected' ? ' selected' : '';
                // The arrow of an item with a submenu, drawn as the right icon of
                // a link: a real submenu would open in the selected row and close
                // on a press elsewhere.
                $arrow = $state === 'Selected' ? 'keyboard_arrow_up' : 'keyboard_arrow_down';
                $n = $index * 2 + ($small ? 2 : 1);
            @endphp
            <div class="story-top-nav-table__cell" data-state="{{ $state }}">
                <div class="story-top-nav-items">
                    @include('story-partials.top-nav.bar', ['ariaLabel' => 'Avaleht '.$n, 'textSize' => $small ? 'small' : 'default', 'items' => $item('Avaleht', $selected)])
                    @include('story-partials.top-nav.bar', ['ariaLabel' => 'Töölaud '.$n, 'textSize' => $small ? 'small' : 'default', 'items' => $item('Töölaud', ' icon-left="home"'.$selected)])
                    @include('story-partials.top-nav.bar', ['ariaLabel' => 'Perekond '.$n, 'textSize' => $small ? 'small' : 'default', 'items' => $item('Perekond', ' icon-left="home" icon-right="'.$arrow.'"'.$selected)])
                </div>
            </div>
        @endforeach
    @endforeach
</div>

<tedi:text as="h3" modifiers="h4" class="story-top-nav-title">Top navigation subitem</tedi:text>
<div class="story-top-nav-table story-top-nav-table--sizes">
    <div class="story-top-nav-table__head">State</div>
    <div class="story-top-nav-table__head">Default text size</div>
    <div class="story-top-nav-table__head">Small text size</div>
    @foreach ($states as $index => $state)
        <div class="story-top-nav-table__cell"><tedi:tag type="secondary">{{ $state }}</tedi:tag></div>
        @foreach ([false, true] as $small)
            <div class="story-top-nav-table__cell" data-state="{{ $state }}">
                @component('story-partials.top-nav.panel')
                    @include('story-partials.top-nav.bar', [
                        'ariaLabel' => 'Abielu '.($index * 2 + ($small ? 2 : 1)),
                        'submenuTextSize' => $small ? 'small' : 'default',
                        'items' => $openItem,
                        'panel' => $subitemPanel($state === 'Selected'),
                    ])
                @endcomponent
            </div>
        @endforeach
    @endforeach
</div>

<tedi:text as="h3" modifiers="h4" class="story-top-nav-title">Top navigation subgroup</tedi:text>
<div class="story-top-nav-table story-top-nav-table--sizes">
    <div class="story-top-nav-table__head">State</div>
    <div class="story-top-nav-table__head">Default text size</div>
    <div class="story-top-nav-table__head">Small text size</div>
    <div class="story-top-nav-table__cell"><tedi:tag type="secondary">Default</tedi:tag></div>
    @foreach ([false, true] as $small)
        <div class="story-top-nav-table__cell">
            @component('story-partials.top-nav.panel')
                @include('story-partials.top-nav.bar', [
                    'ariaLabel' => 'Abielu '.($small ? 12 : 11),
                    'submenuTextSize' => $small ? 'small' : 'default',
                    'items' => $openItem,
                    'panel' => $panelSource,
                    'vars' => ['groups' => [$data['marriage']]],
                ])
            @endcomponent
        </div>
    @endforeach
</div>
