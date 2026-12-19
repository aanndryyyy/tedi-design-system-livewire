{{-- The States story's `secondaryItems(attrs)[type]`: a link, a parent, a parent with its own page. --}}
@php $bag = new \Illuminate\View\ComponentAttributeBag($itemAttrs); @endphp
@if ($type === 0)
    <tedi:sidenav.dropdown-item href="#" :attributes="$bag" :selected="$selected">Minu tervis</tedi:sidenav.dropdown-item>
@else
    <tedi:sidenav.dropdown-item :href="$type === 2 ? '#' : null" :attributes="$bag" :selected="$selected">
        Minu tervis
        <x-slot:children>
            <tedi:sidenav.dropdown-list>
                <tedi:sidenav.dropdown-item href="#">2026</tedi:sidenav.dropdown-item>
            </tedi:sidenav.dropdown-list>
        </x-slot:children>
    </tedi:sidenav.dropdown-item>
@endif
