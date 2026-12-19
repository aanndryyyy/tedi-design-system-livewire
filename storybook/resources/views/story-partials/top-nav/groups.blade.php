{{-- Upstream's `groups(list, selected)`: `$groups` (title, icon, links) and an optional `$selected` link. --}}
@foreach ($groups as $group)
    <tedi:top-nav-group :title="$group['title'] ?? null" :icon="$group['icon'] ?? null">
        @foreach ($group['links'] as $link)
            <tedi:top-nav-subitem href="#" :selected="$link === ($selected ?? null)">{{ $link }}</tedi:top-nav-subitem>
        @endforeach
    </tedi:top-nav-group>
@endforeach
