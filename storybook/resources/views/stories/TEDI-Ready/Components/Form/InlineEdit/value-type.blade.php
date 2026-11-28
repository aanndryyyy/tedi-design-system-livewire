@storybook([
    'name' => 'Value type',
    'order' => 4,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.106.103?node-id=65952-130950&m=dev',
    'args' => [],
])

{{-- Upstream rebinds the read view from the select's binding. Here the tag
     and badge rows keep that state in Alpine (`x-model` on the native select),
     and the plain-text rows use `sync-display`. The native select is the
     documented subset of tedi-select (README), so the keywords are a native
     multiple select. --}}
{{-- Upstream's column is `[width]="12" [md]="{ width: 5 }"`; breakpoint props
     are not ported (CONVENTIONS.md §7), so the base width applies. --}}
<tedi:row :cols="12">
    <tedi:col :width="12">
        <tedi:row :cols="12" :gap-x="3" :gap-y="0" class="align-items-baseline">
            <tedi:col :width="4"><tedi:form.label>Tüüp</tedi:form.label></tedi:col>
            <tedi:col :width="8">
                <tedi:inline-edit display-value="Prototüüp" label="Tüüp" sync-display>
                    <x-slot:control>
                        <tedi:select input-id="ie-value-type" aria-label="Tüüp" value="prototype" :clearable="false"
                            :options="['prototype' => 'Prototüüp', 'design' => 'Disain', 'concept' => 'Kontseptsioon']" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>

            <tedi:col :width="4"><tedi:form.label>Aadress</tedi:form.label></tedi:col>
            <tedi:col :width="8">
                <tedi:inline-edit display-value="" label="Aadress" placeholder="Sisesta aadress" sync-display>
                    <x-slot:control>
                        <tedi:select input-id="ie-value-address" aria-label="Aadress" placeholder="Vali aadress"
                            :options="['tallinn' => 'Tulbi tn 6, Tallinn', 'tartu' => 'Riia 12, Tartu']" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>

            <tedi:col :width="4"><tedi:form.label>Märksõnad</tedi:form.label></tedi:col>
            <tedi:col :width="8" x-data="{ keywords: ['prototype', 'figma', 'design', 'ui'], labels: { prototype: 'Prototüüp', figma: 'Figma', design: 'Disain', ui: 'Kasutajaliides' } }">
                <tedi:inline-edit display-value="valitud" label="Märksõnad" placeholder="—">
                    <x-slot:value>
                        <span class="flex flex-wrap gap-1">
                            <template x-for="k in keywords" :key="k">
                                <tedi:tag type="primary"><span x-text="labels[k]"></span></tedi:tag>
                            </template>
                        </span>
                    </x-slot:value>
                    <x-slot:control>
                        <tedi:select input-id="ie-value-keywords" aria-label="Märksõnad" :allow-multiple="true" x-model="keywords"
                            :value="['prototype', 'figma', 'design', 'ui']"
                            :options="['prototype' => 'Prototüüp', 'figma' => 'Figma', 'design' => 'Disain', 'ui' => 'Kasutajaliides']" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>

            <tedi:col :width="4"><tedi:form.label>Olek</tedi:form.label></tedi:col>
            <tedi:col :width="8" x-data="{ olek: 'done' }">
                <tedi:inline-edit display-value="Lõpetatud" label="Olek">
                    <x-slot:value>
                        <span x-show="olek === 'done'"><tedi:status-badge color="success" text="Lõpetatud" /></span>
                        <span x-show="olek === 'in-progress'" style="display: none"><tedi:status-badge color="warning" text="Töös" /></span>
                        <span x-show="olek === 'planned'" style="display: none"><tedi:status-badge color="brand" text="Planeeritud" /></span>
                    </x-slot:value>
                    <x-slot:control>
                        <tedi:select input-id="ie-value-olek" aria-label="Olek" value="done" :clearable="false" x-model="olek"
                            :options="['done' => 'Lõpetatud', 'in-progress' => 'Töös', 'planned' => 'Planeeritud']" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>
        </tedi:row>
    </tedi:col>
</tedi:row>
