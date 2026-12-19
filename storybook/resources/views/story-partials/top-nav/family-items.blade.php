{{--
    Upstream's `familyItems(submenu)`: the bar of the examples. With `$groups`,
    "Perekond" is a selected submenu item; a full-width submenu is written in
    the nav's `submenu` slot (pass `$fit = 'full'` and include
    story-partials.top-nav.family-panel there), a content-width one in the item.
--}}
<tedi:top-nav-item href="#">Avaleht</tedi:top-nav-item>
@if (! empty($groups) && ($fit ?? 'full') === 'content')
    <tedi:top-nav-item key="perekond" selected>Perekond
        <x-slot:submenu>
            @include('story-partials.top-nav.groups', ['groups' => $groups, 'selected' => $selected ?? null])
        </x-slot:submenu>
    </tedi:top-nav-item>
@elseif (! empty($groups))
    <tedi:top-nav-item key="perekond" selected>Perekond</tedi:top-nav-item>
@else
    <tedi:top-nav-item href="#" selected>Perekond</tedi:top-nav-item>
@endif
<tedi:top-nav-item href="#">Hüvitised ja toetused</tedi:top-nav-item>
<tedi:top-nav-item href="#">Töö ja töösuhted</tedi:top-nav-item>
<tedi:top-nav-item href="#">Liiklus ja sõidukid</tedi:top-nav-item>
<tedi:top-nav-item href="#">Minu andmed</tedi:top-nav-item>
