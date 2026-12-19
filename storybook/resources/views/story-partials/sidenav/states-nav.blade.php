{{--
    The States story's `nav()`: one nav holding one item, in a wrapper that
    carries the forced state's data attribute.
    $label, $wrapper (raw attributes for the wrapper), $item ('link' | 'parent' |
    'parent-link' | 'subitem' | 'split-subitem'), $selected, $collapsed,
    $density, $textSize, $iconsOnly; for 'subitem' $state and $target, for
    'split-subitem' $subAttrs (an array of attributes) and $subSelected.
--}}
@php
    $selected = $selected ?? false;
    $collapsed = $collapsed ?? false;
@endphp
<div {!! $wrapper ?? '' !!}>
    <tedi:sidenav
        :aria-label="$label"
        :divided="false"
        :density="$density ?? 'default'"
        :text-size="$textSize ?? 'default'"
        :collapsible="$collapsed"
        :default-collapsed="$collapsed"
        :collapsed-icons-only="$iconsOnly ?? false"
        :class="'tedi-sidenav-states__nav'.($collapsed ? '' : ' tedi-sidenav-states__nav--expanded')"
    >
        <tedi:sidenav.list>
            @switch ($item)
                @case ('link')
                    <tedi:sidenav.item icon="event" href="#" :selected="$selected">Minu tervis</tedi:sidenav.item>
                    @break
                @case ('parent')
                @case ('parent-link')
                    <tedi:sidenav.item icon="event" :href="$item === 'parent-link' ? '#' : null" :selected="$selected" :default-open="false">
                        Minu tervis
                        <x-slot:dropdown>
                            <tedi:sidenav.dropdown>
                                <tedi:sidenav.dropdown-item href="#">Minu tervis</tedi:sidenav.dropdown-item>
                            </tedi:sidenav.dropdown>
                        </x-slot:dropdown>
                    </tedi:sidenav.item>
                    @break
                @case ('subitem')
                    @php
                        $on = fn (int $t) => $target === $t ? ['data-state' => $state, 'selected' => $state === 'Selected'] : ['selected' => false];
                    @endphp
                    <tedi:sidenav.item icon="account_circle" :default-open="true">
                        Minu tervis
                        <x-slot:dropdown>
                            <tedi:sidenav.dropdown>
                                <tedi:sidenav.dropdown-item href="#" :attributes="new \Illuminate\View\ComponentAttributeBag(array_diff_key($on(0), ['selected' => 1]))" :selected="$on(0)['selected']">Minu tervis</tedi:sidenav.dropdown-item>
                                <tedi:sidenav.dropdown-item :attributes="new \Illuminate\View\ComponentAttributeBag(array_diff_key($on(1), ['selected' => 1]))" :selected="$on(1)['selected']">
                                    Minu tervis
                                    <x-slot:children>
                                        <tedi:sidenav.dropdown-list>
                                            <tedi:sidenav.dropdown-item href="#">2026</tedi:sidenav.dropdown-item>
                                        </tedi:sidenav.dropdown-list>
                                    </x-slot:children>
                                </tedi:sidenav.dropdown-item>
                            </tedi:sidenav.dropdown>
                        </x-slot:dropdown>
                    </tedi:sidenav.item>
                    @break
                @case ('split-subitem')
                    <tedi:sidenav.item icon="account_circle" :default-open="true">
                        Minu tervis
                        <x-slot:dropdown>
                            <tedi:sidenav.dropdown>
                                <tedi:sidenav.dropdown-item href="#" :attributes="new \Illuminate\View\ComponentAttributeBag($subAttrs)" :selected="$subSelected ?? false">
                                    Minu tervis
                                    <x-slot:children>
                                        <tedi:sidenav.dropdown-list>
                                            <tedi:sidenav.dropdown-item href="#">2026</tedi:sidenav.dropdown-item>
                                        </tedi:sidenav.dropdown-list>
                                    </x-slot:children>
                                </tedi:sidenav.dropdown-item>
                            </tedi:sidenav.dropdown>
                        </x-slot:dropdown>
                    </tedi:sidenav.item>
                    @break
            @endswitch
        </tedi:sidenav.list>
    </tedi:sidenav>
</div>
