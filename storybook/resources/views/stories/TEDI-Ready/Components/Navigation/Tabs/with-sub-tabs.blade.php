{{--
    Upstream binds the button group two-way (`[(value)]="activeSubTab"`) and
    reads `subTabContent[activeSubTab]`. The button group's live value is its
    own Alpine `tediValue`, so an `x-effect` on the group copies it into the
    story's `activeSubTab`.

    `[enableMobileDropdown]="true"` collapses the group into a dropdown below
    the mobile breakpoint in Angular. That is a viewport decision this port
    does not make (see the button group's Mobile Dropdown story), so the strip
    renders at every width.
--}}
@storybook([
    'name' => 'With Sub Tabs',
    'order' => 9,
    'status' => 'subset',
])

@php
    $content = [
        'proceduresInProgress' => 'Hetkel töös olevad menetlused ja nende seis.',
        'proceduresInPlanning' => 'Menetlused, mis on planeeritud, kuid pole veel alanud.',
        'calendar' => 'Kalendrivaade teie eelseisvatest visiitidest ja tähtaegadest.',
    ];
    $subTabContent = [
        'work-accidents' => 'Tööõnnetuste juhtumid ja nende menetluse seis.',
        'occupational-diseases' => 'Kutsehaiguste kirjed ja diagnoosid.',
        'work-related-illnesses' => 'Tööga seotud haiguste teated ja tulemused.',
    ];
@endphp

<tedi:tabs default-value="tab-3">
    <tedi:tabs.list aria-label="Töötervishoid ja -ohutus">
        <tedi:tabs.trigger id="tab-1">Käimasolevad menetlused</tedi:tabs.trigger>
        <tedi:tabs.trigger id="tab-2">Planeeritavad menetlused</tedi:tabs.trigger>
        <tedi:tabs.trigger id="tab-3">Õnnetused ja haigused</tedi:tabs.trigger>
        <tedi:tabs.trigger id="tab-4">Kalender</tedi:tabs.trigger>
    </tedi:tabs.list>
    <tedi:tabs.content id="tab-1">
        <tedi:card-content><p>{{ $content['proceduresInProgress'] }}</p></tedi:card-content>
    </tedi:tabs.content>
    <tedi:tabs.content id="tab-2">
        <tedi:card-content><p>{{ $content['proceduresInPlanning'] }}</p></tedi:card-content>
    </tedi:tabs.content>
    <tedi:tabs.content id="tab-3">
        <tedi:card-content>
            <div
                class="flex flex-column gap-2"
                x-data="{ activeSubTab: 'work-accidents', subTabContent: @js($subTabContent) }"
            >
                <tedi:button-group
                    variant="secondary-button-group"
                    aria-label="Õnnetused ja haigused"
                    dropdown-label-mode="selected"
                    value="work-accidents"
                    x-effect="activeSubTab = tediValue"
                    :items="[
                        ['value' => 'work-accidents', 'label' => 'Tööõnnetused'],
                        ['value' => 'occupational-diseases', 'label' => 'Kutsehaigused'],
                        ['value' => 'work-related-illnesses', 'label' => 'Tööga seotud haigused'],
                    ]"
                />
                <p x-text="subTabContent[activeSubTab] ?? ''">{{ $subTabContent['work-accidents'] }}</p>
            </div>
        </tedi:card-content>
    </tedi:tabs.content>
    <tedi:tabs.content id="tab-4">
        <tedi:card-content><p>{{ $content['calendar'] }}</p></tedi:card-content>
    </tedi:tabs.content>
</tedi:tabs>
