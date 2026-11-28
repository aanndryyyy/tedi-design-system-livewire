@storybook([
    'name' => 'States',
    'order' => 7,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.106.103?node-id=65952-130950&m=dev',
    'args' => ['pseudoStates' => [
        'hover' => ['#ie-state-hover-text .tedi-inline-edit__trigger', '#ie-state-hover-select .tedi-inline-edit__trigger'],
        'focusVisible' => ['#ie-state-focus-text .tedi-inline-edit__trigger', '#ie-state-focus-select .tedi-inline-edit__trigger', '#ie-state-active-text input'],
        'focus' => ['#ie-state-active-select select'],
    ]],
    'argTypes' => ['pseudoStates' => ['table' => ['disable' => true]]],
])

@php
    $states = [
        ['name' => 'Default', 'key' => 'default'],
        ['name' => 'Hover', 'key' => 'hover'],
        ['name' => 'Active', 'key' => 'active', 'editing' => true],
        ['name' => 'Error', 'key' => 'invalid', 'invalid' => true],
        ['name' => 'Focus', 'key' => 'focus'],
        ['name' => 'Read-only', 'key' => 'readonly', 'readOnly' => true],
        ['name' => 'Disabled', 'key' => 'disabled', 'disabled' => true],
    ];
@endphp

{{-- Upstream's rows switch to 12 columns from md (`[md]`) and show the column
     headings only from md (`showAt`). Breakpoint props are not ported
     (CONVENTIONS.md §7), so the 12-column layout and the headings always
     render. The select is the native subset (README); its focus state is on
     the select itself rather than tedi-select's trigger. --}}
{{-- Upstream's column is `[width]="12" [md]="{ width: 8 }"`; breakpoint props
     are not ported (CONVENTIONS.md §7), so the base width applies. --}}
<tedi:row :cols="12">
    <tedi:col :width="12">
        <tedi:row :cols="1" :gap-y="3">
            <tedi:row :cols="12" :gap-x="3">
                <tedi:col :width="2" />
                <tedi:col :width="5"><tedi:text as="p" modifiers="bold">Text field</tedi:text></tedi:col>
                <tedi:col :width="5"><tedi:text as="p" modifiers="bold">Select</tedi:text></tedi:col>
            </tedi:row>
            @foreach ($states as $state)
                <tedi:row :cols="12" :gap-x="3" :gap-y="0">
                    <tedi:col :width="2"><tedi:text as="p" modifiers="bold">{{ $state['name'] }}</tedi:text></tedi:col>
                    <tedi:col :width="5">
                        <tedi:inline-edit
                            :id="'ie-state-'.$state['key'].'-text'"
                            display-value="Mari Maasikas"
                            label="Nimi"
                            :editing="$state['editing'] ?? false"
                            :invalid="$state['invalid'] ?? false"
                            :disabled="$state['disabled'] ?? false"
                            :read-only="$state['readOnly'] ?? false"
                            sync-display
                        >
                            <x-slot:control>
                                <tedi:text-field value="Mari Maasikas" aria-label="Nimi" />
                            </x-slot:control>
                            @if ($state['invalid'] ?? false)
                                <tedi:feedback-text text="Nimi sisaldab lubamatuid märke" type="error" />
                            @endif
                        </tedi:inline-edit>
                    </tedi:col>
                    <tedi:col :width="5">
                        <tedi:inline-edit
                            :id="'ie-state-'.$state['key'].'-select'"
                            display-value="Eesti"
                            label="Riik"
                            :editing="$state['editing'] ?? false"
                            :invalid="$state['invalid'] ?? false"
                            :disabled="$state['disabled'] ?? false"
                            :read-only="$state['readOnly'] ?? false"
                            sync-display
                        >
                            <x-slot:control>
                                <tedi:select
                                    :input-id="'ie-state-'.$state['key'].'-select-input'"
                                    aria-label="Riik"
                                    value="ee"
                                    :clearable="false"
                                    :state="($state['invalid'] ?? false) ? 'error' : 'default'"
                                    :options="['ee' => 'Eesti', 'fi' => 'Soome', 'se' => 'Rootsi']"
                                />
                            </x-slot:control>
                            @if ($state['invalid'] ?? false)
                                <tedi:feedback-text text="Palun vali sobiv väärtus" type="error" />
                            @endif
                        </tedi:inline-edit>
                    </tedi:col>
                </tedi:row>
            @endforeach
        </tedi:row>
    </tedi:col>
</tedi:row>
