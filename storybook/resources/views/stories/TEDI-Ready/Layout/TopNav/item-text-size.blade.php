@storybook([
    'name' => 'Item text size',
    'order' => 3,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=33421-141352&m=dev',
    'args' => [],
    'argTypes' => [],
])

@php
    // Blade source, kept in @php: a component tag anywhere else in the file is compiled.
    $items = '<tedi:top-nav-item href="#" icon-right="keyboard_arrow_down">Perekond</tedi:top-nav-item>';
@endphp

@include('story-partials.top-nav.styles')

{{-- A link with the arrow as its right icon: an item with groups draws the
     same arrow, but it would open its submenu here. --}}
<div class="story-top-nav-table">
    <div class="story-top-nav-table__head">Text size</div>
    <div class="story-top-nav-table__head">Component</div>
    @foreach (['Default', 'Small'] as $index => $size)
        <div class="story-top-nav-table__cell"><tedi:tag type="secondary">{{ $size }}</tedi:tag></div>
        <div class="story-top-nav-table__cell">
            @include('story-partials.top-nav.bar', [
                'ariaLabel' => 'Perekond '.($index + 1),
                'textSize' => strtolower($size),
                'items' => $items,
            ])
        </div>
    @endforeach
</div>
