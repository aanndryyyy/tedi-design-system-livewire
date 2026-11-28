@storybook([
    'name' => 'Cancel edit',
    'order' => 9,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.106.103?node-id=65952-130950&m=dev',
    'args' => [],
])

{{-- Upstream snapshots the value in editStart and restores it in editCancel.
     Here that is the default (`revert-on-cancel`), so the story needs no
     handlers: type, then press Escape. --}}
{{-- Upstream's column is `[width]="12" [md]="{ width: 5 }"`; breakpoint props
     are not ported (CONVENTIONS.md §7), so the base width applies. --}}
<tedi:row :cols="12">
    <tedi:col :width="12">
        <tedi:row :cols="12" :gap-x="3" :gap-y="0" class="align-items-baseline">
            <tedi:col :width="4"><tedi:form.label for="ie-cancel-name">Nimi</tedi:form.label></tedi:col>
            <tedi:col :width="8">
                <tedi:inline-edit display-value="Mari Maasikas" label="Nimi" sync-display>
                    <x-slot:control>
                        <tedi:text-field id="ie-cancel-name" value="Mari Maasikas" />
                    </x-slot:control>
                </tedi:inline-edit>
            </tedi:col>
        </tedi:row>
    </tedi:col>
</tedi:row>
