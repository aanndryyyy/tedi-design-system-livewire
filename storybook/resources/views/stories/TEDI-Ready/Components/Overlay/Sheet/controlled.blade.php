@storybook([
    'name' => 'Controlled',
    'order' => 11,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.102.102?node-id=65376-125297&m=dev',
    'args' => [],
])

{{-- Upstream binds `[(open)]` to the story's state. Here the button sits
     inside the sheet's Alpine scope and sets `open` itself; the Save button
     sets it back. --}}
<tedi:sheet>
    <tedi:button x-on:click="open = true">Ava seaded</tedi:button>
    <tedi:sheet-content>
        <tedi:sheet-header close-button title="Seaded" variant="default" />
        <tedi:sheet-body>
                <tedi:checkbox-group direction="vertical">
                    <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:checkbox id="sheet-controlled-lengths" name="sheet-controlled-lengths" value="lengths" checked /> Näita pikkusi</tedi:form.label>
                    <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:checkbox id="sheet-controlled-angles" name="sheet-controlled-angles" value="angles" /> Näita nurki</tedi:form.label>
                </tedi:checkbox-group>
            </tedi:sheet-body>
        <tedi:sheet-footer full-width>
            <tedi:sheet-close><tedi:button variant="secondary">Tühista</tedi:button></tedi:sheet-close>
            <tedi:button x-on:click="open = false">Salvesta</tedi:button>
        </tedi:sheet-footer>
    </tedi:sheet-content>
</tedi:sheet>
