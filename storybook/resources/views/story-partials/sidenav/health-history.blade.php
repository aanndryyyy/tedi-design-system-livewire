{{--
    sidenav.stories.ts `healthHistory` (2nd level) and `healthHistoryGroups` (3rd level).
    $parentLink: "Tervise ajalugu" (and, with $groups, "Haiguslugu") has its own page.
    $groups: "Haiguslugu" is the parent of a 3rd level. $textSize: the lists' text size.
    $defaultOpen: the item's default-open (null: unset).
--}}
@php
    $parentLink = $parentLink ?? false;
    $groups = $groups ?? false;
    $textSize = $textSize ?? 'default';
@endphp
<tedi:sidenav.item
    icon="account_circle"
    :href="$parentLink ? '#' : null"
    :default-open="$defaultOpen ?? null"
    :collapsed-label="($shortLabels ?? false) ? 'Ajalugu' : null"
>
    Tervise ajalugu
    <x-slot:dropdown>
        <tedi:sidenav.dropdown :text-size="$textSize">
            <tedi:sidenav.dropdown-item href="#">Eelmised retseptid</tedi:sidenav.dropdown-item>
            @if ($groups)
                <tedi:sidenav.dropdown-item :href="$parentLink ? '#' : null">
                    Haiguslugu
                    <x-slot:children>
                        <tedi:sidenav.dropdown-list :text-size="$textSize">
                            <tedi:sidenav.dropdown-item href="#">2026</tedi:sidenav.dropdown-item>
                            <tedi:sidenav.dropdown-item href="#">2025</tedi:sidenav.dropdown-item>
                        </tedi:sidenav.dropdown-list>
                    </x-slot:children>
                </tedi:sidenav.dropdown-item>
            @else
                <tedi:sidenav.dropdown-item href="#">Haiguslugu</tedi:sidenav.dropdown-item>
            @endif
        </tedi:sidenav.dropdown>
    </x-slot:dropdown>
</tedi:sidenav.item>
