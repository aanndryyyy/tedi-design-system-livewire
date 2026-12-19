@storybook([
    'name' => 'Background Colors',
    'order' => 7,
    'status' => 'stable',
    'args' => [],
    'argTypes' => [],
])

@php
    $backgroundColors = ['primary', 'secondary', 'tertiary', 'brand-primary', 'brand-secondary', 'brand-tertiary', 'brand-quaternary', 'accent', 'success-primary', 'warning-primary', 'danger-primary'];
    $content = 'Hooldajatoetust saab taotleda inimene, kes hooldab puudega pereliiget. Taotluse menetlemine võtab kuni 30 päeva ja otsuse saadame sinu e-posti aadressile.';
@endphp

<tedi:accordion :allow-multiple="true" :default-expanded="true">
    @foreach ($backgroundColors as $color)
        <tedi:accordion-item>
            <tedi:accordion-item-header :background-color="$color">
                <x-slot:title>Hooldajatoetus</x-slot:title>
            </tedi:accordion-item-header>
            <tedi:accordion-item-content :background-color="$color">{{ $content }}</tedi:accordion-item-content>
        </tedi:accordion-item>
    @endforeach
    <tedi:accordion-item>
        <tedi:accordion-item-header background-color="brand-primary">
            <x-slot:title>Hooldajatoetus</x-slot:title>
        </tedi:accordion-item-header>
        <tedi:accordion-item-content background-color="primary">{{ $content }}</tedi:accordion-item-content>
    </tedi:accordion-item>
</tedi:accordion>
