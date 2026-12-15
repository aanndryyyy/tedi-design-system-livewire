@storybook([
    'name' => 'Range',
    'order' => 8,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{--
    Angular's `disablePast` is the `{ before: today }` matcher; this port's
    `min-date` is that matcher (strict, so today stays enabled), and it also
    disables the earlier months and years in the header dropdowns. The
    min/max field's limits are Angular's: two months ago (the 1st) … today.
    The start-only value is Angular's fixed reference date, 15.06.2026.
--}}
<tedi:row :gap="3" :cols="2">
    <tedi:col>
        <tedi:text as="p">Default range</tedi:text>
        <tedi:form-field>
            <x-slot:label>
                <tedi:form.label for="range-default">Vahemik</tedi:form.label>
            </x-slot:label>
            <tedi:date-field input-id="range-default" mode="range" />
        </tedi:form-field>
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Range with min/max limits</tedi:text>
        <tedi:form-field>
            <x-slot:label>
                <tedi:form.label for="range-limits">Vahemik</tedi:form.label>
            </x-slot:label>
            <tedi:date-field
                input-id="range-limits"
                mode="range"
                :min-date="date('Y-m-d', mktime(0, 0, 0, (int) date('n') - 2, 1, (int) date('Y')))"
                :max-date="date('Y-m-d')"
            />
        </tedi:form-field>
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Start date only (no end selected)</tedi:text>
        <tedi:form-field>
            <x-slot:label>
                <tedi:form.label for="range-start-only">Vahemik</tedi:form.label>
            </x-slot:label>
            <tedi:date-field
                input-id="range-start-only"
                mode="range"
                :value="['from' => '2026-06-15', 'to' => null]"
                display="15.06.2026"
            />
        </tedi:form-field>
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Past dates disabled</tedi:text>
        <tedi:form-field>
            <x-slot:label>
                <tedi:form.label for="range-disabled-past">Vahemik</tedi:form.label>
            </x-slot:label>
            <tedi:date-field
                input-id="range-disabled-past"
                mode="range"
                :min-date="date('Y-m-d')"
                :open="true"
            />
        </tedi:form-field>
    </tedi:col>
    <tedi:col>
        <tedi:text as="p">Range with multiple months</tedi:text>
        <tedi:form-field>
            <x-slot:label>
                <tedi:form.label for="range-multiple-months">Vahemik</tedi:form.label>
            </x-slot:label>
            <tedi:date-field
                input-id="range-multiple-months"
                mode="range"
                :number-of-months="2"
                :value="['from' => date('Y-m-05'), 'to' => date('Y-m-12')]"
                :display="date('05.m.Y').' – '.date('12.m.Y')"
                :open="true"
            />
        </tedi:form-field>
    </tedi:col>
</tedi:row>
