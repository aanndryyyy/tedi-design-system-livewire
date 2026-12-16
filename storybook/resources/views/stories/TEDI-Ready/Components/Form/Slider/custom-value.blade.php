@storybook([
    'name' => 'Custom Value',
    'order' => 6,
    'status' => 'stable',
    'args' => [],
])

{{--
    Angular's two-way `[(value)]` links each slider to its addon field; here
    both controls carry an Alpine `x-model` on one property (`wire:model` on
    one Livewire property is the server-side equivalent).
--}}
<tedi:row :cols="1" :gap-y="2" x-data="{ inputValue: 50, numberValue: 4 }">
    <tedi:col :width="6">
        <tedi:slider
            input-id="slider-custom-basic"
            label="Väärtus"
            :hide-label="true"
            :min="0"
            :max="100"
            :value="50"
            min-label="0%"
            max-label="100%"
        />
    </tedi:col>
    <tedi:col :width="6">
        <tedi:slider
            input-id="slider-custom-input"
            label="Väärtus"
            :min="0"
            :max="100"
            :value="50"
            min-label="0%"
            max-label="100%"
            x-model.number="inputValue"
        >
            <x-slot:addon>
                <tedi:number-field
                    input-id="slider-custom-input-field"
                    aria-label="Väärtus"
                    :value="50"
                    :min="0"
                    :max="100"
                    suffix="%"
                    x-model.number="inputValue"
                />
            </x-slot:addon>
        </tedi:slider>
    </tedi:col>
    <tedi:col :width="6">
        <tedi:slider
            input-id="slider-custom-number"
            label="Väärtus"
            :min="1"
            :max="10"
            :step="1"
            :value="4"
            min-label="1"
            max-label="10"
            x-model.number="numberValue"
        >
            <x-slot:addon>
                <tedi:number-field
                    input-id="slider-custom-number-field"
                    aria-label="Väärtus"
                    :value="4"
                    :min="1"
                    :max="10"
                    :step="1"
                    x-model.number="numberValue"
                />
            </x-slot:addon>
        </tedi:slider>
    </tedi:col>
</tedi:row>
