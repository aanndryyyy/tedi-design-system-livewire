@storybook([
    'name' => 'Supported controls',
    'order' => 13,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.106.103?node-id=65952-130950&m=dev',
    'args' => [],
])

{{-- The date, number and multiline rows use `sync-display`. The radio and
     checkbox rows keep their state in Alpine (`x-model`) and render it through
     the `value` slot. --}}
{{-- Upstream's column is `[width]="12" [md]="{ width: 5 }"`; breakpoint props
     are not ported (CONVENTIONS.md §7), so the base width applies. --}}
<tedi:row :cols="12">
    <tedi:col :width="12">
        <tedi:row :cols="12" :gap-x="3" :gap-y="0" class="align-items-baseline">
            <tedi:col :width="4"><tedi:form.label for="inline-edit-date">Kuupäev</tedi:form.label></tedi:col>
            <tedi:col :width="8">
                <tedi:inline-edit display-value="22.03.2026" label="Kuupäev" sync-display>
                    <x-slot:control>
                        <tedi:date-field input-id="inline-edit-date" value="2026-03-22" display="22.03.2026" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>
            <tedi:col :width="4"><tedi:form.label for="inline-edit-seats">Kohtade arv</tedi:form.label></tedi:col>
            <tedi:col :width="8">
                <tedi:inline-edit display-value="2" label="Kohtade arv" sync-display>
                    <x-slot:control>
                        <tedi:number-field input-id="inline-edit-seats" :value="2" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>
            <tedi:col :width="4"><tedi:form.label for="inline-edit-note">Märkus</tedi:form.label></tedi:col>
            <tedi:col :width="8">
                <tedi:inline-edit display-value="Palun helista enne saabumist" label="Märkus" sync-display>
                    <x-slot:control>
                        <tedi:textarea id="inline-edit-note" value="Palun helista enne saabumist" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>
            <tedi:col :width="4"><tedi:form.label>Transport</tedi:form.label></tedi:col>
            <tedi:col :width="8" x-data="{ transport: 'bus', labels: { bus: 'Buss', train: 'Rong' } }">
                <tedi:inline-edit display-value="Buss" label="Transport" :close-on-enter="false">
                    <x-slot:value><span x-text="labels[transport]">Buss</span></x-slot:value>
                    <x-slot:control>
                        <tedi:radio-group aria-label="Transport" direction="vertical">
                            <tedi:form.label color="primary" class="flex align-items-center gap-2">
                                <tedi:radio name="ie-transport" value="bus" :checked="true" x-model="transport" />
                                Buss
                            </tedi:form.label>
                            <tedi:form.label color="primary" class="flex align-items-center gap-2">
                                <tedi:radio name="ie-transport" value="train" x-model="transport" />
                                Rong
                            </tedi:form.label>
                        </tedi:radio-group>
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>
            <tedi:col :width="4"><tedi:form.label>Lisad</tedi:form.label></tedi:col>
            <tedi:col :width="8" x-data="{ extras: ['breakfast'], labels: { breakfast: 'Hommikusöök', parking: 'Parkimine' } }">
                <tedi:inline-edit display-value="Hommikusöök" label="Lisad" :close-on-enter="false">
                    <x-slot:value><span x-text="extras.map((x) => labels[x]).join(', ')">Hommikusöök</span></x-slot:value>
                    <x-slot:control>
                        <tedi:checkbox-group aria-label="Lisad" direction="vertical">
                            <tedi:form.label color="primary" class="flex align-items-center gap-2">
                                <tedi:checkbox name="ie-extras" value="breakfast" :checked="true" x-model="extras" />
                                Hommikusöök
                            </tedi:form.label>
                            <tedi:form.label color="primary" class="flex align-items-center gap-2">
                                <tedi:checkbox name="ie-extras" value="parking" x-model="extras" />
                                Parkimine
                            </tedi:form.label>
                        </tedi:checkbox-group>
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>
        </tedi:row>
    </tedi:col>
</tedi:row>
