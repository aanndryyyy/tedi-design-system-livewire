@storybook([
    'name' => 'Sizes',
    'order' => 3,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.106.103?node-id=65952-130950&m=dev',
    'args' => [],
])

@php
    $rows = [
        ['name' => 'Default', 'size' => 'default', 'value' => '22.03.2026'],
        ['name' => 'Small', 'size' => 'small', 'value' => '22.03.2026'],
    ];
@endphp

{{-- Upstream's column is `[width]="12" [md]="{ width: 5 }"`; breakpoint props
     are not ported (CONVENTIONS.md §7), so the base width applies. --}}
<tedi:row :cols="12">
    <tedi:col :width="12">
        <tedi:row :cols="12" :gap-x="3" :gap-y="0" class="align-items-baseline">
            @foreach ($rows as $row)
                <tedi:col :width="4"><tedi:text as="p" modifiers="bold">{{ $row['name'] }}</tedi:text></tedi:col>
                <tedi:col :width="8">
                    <tedi:inline-edit :display-value="$row['value']" :size="$row['size']" label="Kuupäev" sync-display>
                        <x-slot:control>
                            <tedi:text-field :value="$row['value']" aria-label="Kuupäev" />
                        </x-slot:control>
                    </tedi:inline-edit>
                </tedi:col>
            @endforeach
        </tedi:row>
    </tedi:col>
</tedi:row>
