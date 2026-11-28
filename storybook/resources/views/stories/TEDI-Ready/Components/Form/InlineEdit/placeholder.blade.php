@storybook([
    'name' => 'Placeholder',
    'order' => 12,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.106.103?node-id=65952-130950&m=dev',
    'args' => [],
])

{{-- Upstream's column is `[width]="12" [md]="{ width: 5 }"`; breakpoint props
     are not ported (CONVENTIONS.md §7), so the base width applies. --}}
<tedi:row :cols="12">
    <tedi:col :width="12">
        <tedi:row :cols="12" :gap-x="3" :gap-y="0" class="align-items-baseline">
            <tedi:col :width="4"><tedi:form.label for="ie-placeholder-name">Nimi</tedi:form.label></tedi:col>
            <tedi:col :width="8">
                <tedi:inline-edit display-value="" placeholder="Sisesta nimi" label="Nimi" sync-display>
                    <x-slot:control>
                        <tedi:text-field id="ie-placeholder-name" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>
            <tedi:col :width="4"><tedi:form.label>Aadress</tedi:form.label></tedi:col>
            <tedi:col :width="8">
                <tedi:inline-edit display-value="" placeholder="Sisesta aadress" label="Aadress" sync-display>
                    <x-slot:control>
                        <tedi:select input-id="ie-placeholder-address" aria-label="Aadress" placeholder="Vali aadress"
                            :options="['tallinn' => 'Tulbi tn 6, Tallinn', 'tartu' => 'Riia 12, Tartu']" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>
        </tedi:row>
    </tedi:col>
</tedi:row>
