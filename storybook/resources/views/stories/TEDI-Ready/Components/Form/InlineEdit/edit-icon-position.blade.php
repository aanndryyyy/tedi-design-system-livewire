@storybook([
    'name' => 'Edit Icon Position',
    'order' => 5,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.106.103?node-id=65952-130950&m=dev',
    'args' => [],
])

@php
    $rows = [
        ['label' => 'Kuupäev', 'value' => '22.03.2026'],
        ['label' => 'Kellaaeg', 'value' => '08:00'],
        ['label' => 'Kohtade arv', 'value' => '2'],
        ['label' => 'Aadress', 'value' => 'Tulbi tn 6, Tallinn'],
    ];
    $groups = [['name' => 'Inline', 'align' => 'inline'], ['name' => 'End', 'align' => 'end']];
@endphp

{{-- Upstream's column is `[width]="12" [md]="{ width: 6 }"`; breakpoint props
     are not ported (CONVENTIONS.md §7), so the base width applies. --}}
<tedi:row :cols="12">
    <tedi:col :width="12">
        <tedi:row :cols="12" :gap-x="3" :gap-y="4" align-items="center">
            @foreach ($groups as $group)
                <tedi:col :width="2"><tedi:text as="p" modifiers="bold">{{ $group['name'] }}</tedi:text></tedi:col>
                <tedi:col :width="10">
                    <tedi:row :cols="12" :gap-x="3" :gap-y="0" class="align-items-baseline">
                        @foreach ($rows as $row)
                            <tedi:col :width="4"><tedi:form.label>{{ $row['label'] }}</tedi:form.label></tedi:col>
                            <tedi:col :width="8">
                                <tedi:inline-edit :display-value="$row['value']" :label="$row['label']" :edit-icon-position="$group['align']" sync-display>
                                    <x-slot:control>
                                        <tedi:text-field :value="$row['value']" :aria-label="$row['label']" />
                                    </x-slot:control>
                                </tedi:inline-edit>
                            </tedi:col>
                        @endforeach
                    </tedi:row>
                </tedi:col>
            @endforeach
        </tedi:row>
    </tedi:col>
</tedi:row>
