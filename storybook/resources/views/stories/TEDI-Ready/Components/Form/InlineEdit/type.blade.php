@storybook([
    'name' => 'Type',
    'order' => 2,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.106.103?node-id=65952-130950&m=dev',
    'args' => [],
])

{{-- Upstream's column is `[width]="12" [md]="{ width: 5 }"`; breakpoint props
     are not ported (CONVENTIONS.md §7), so the base width applies. --}}
<tedi:row :cols="12">
    <tedi:col :width="12">
        <tedi:row :cols="12" :gap-x="3" :gap-y="0" class="align-items-baseline">
            <tedi:col :width="4"><tedi:text as="p" modifiers="bold">Text field</tedi:text></tedi:col>
            <tedi:col :width="8">
                <tedi:inline-edit display-value="Mari Maasikas" label="Nimi" sync-display>
                    <x-slot:control>
                        <tedi:text-field value="Mari Maasikas" aria-label="Nimi" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>
            <tedi:col :width="4"><tedi:text as="p" modifiers="bold">Select</tedi:text></tedi:col>
            <tedi:col :width="8">
                <tedi:inline-edit display-value="Prototüüp" label="Tüüp" sync-display>
                    <x-slot:control>
                        <tedi:select input-id="ie-type-select" aria-label="Tüüp" value="prototype" :clearable="false"
                            :options="['prototype' => 'Prototüüp', 'design' => 'Disain', 'concept' => 'Kontseptsioon']" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>
        </tedi:row>
    </tedi:col>
</tedi:row>
