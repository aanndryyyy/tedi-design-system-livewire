{{--
    sidenav.stories.ts `variationNav` / `collapsedNav`: one labelled nav of a
    variations table. Each nav has its own Alpine scope, so the navs of a table
    collapse and open independently (Angular's story scope directive).

    $label, $items (a partial name), $itemsData, $header ('' | 'logo' | 'logo+slot'),
    $headerSeparator, $footer (bool), $collapsible, $defaultCollapsed,
    $collapsedIconsOnly, $density, $textSize, $divided, $tall (640px high),
    $listClass.
--}}
@php
    $header = $header ?? '';
@endphp
<div class="tedi-sidenav-variations__cell">
    <div class="tedi-sidenav-variations__label">{{ $label }}</div>
    <div class="tedi-sidenav-variations__body">
        <tedi:sidenav
            :aria-label="'Main navigation, '.$label"
            :collapsible="$collapsible ?? false"
            :default-collapsed="$defaultCollapsed ?? false"
            :collapsed-icons-only="$collapsedIconsOnly ?? false"
            :divided="$divided ?? true"
            :density="$density ?? 'default'"
            :text-size="$textSize ?? 'default'"
            :class="($tall ?? false) ? 'tedi-sidenav-variation-nav--tall' : null"
        >
            @if ($header !== '')
                @include('story-partials.sidenav.header', ['separator' => $headerSeparator ?? true, 'withSlot' => $header === 'logo+slot'])
            @endif
            <tedi:sidenav.list :class="$listClass ?? null">
                @include($items ?? 'story-partials.sidenav.standard-items', $itemsData ?? [])
            </tedi:sidenav.list>
            @if ($footer ?? false)
                @include('story-partials.sidenav.footer-user')
            @endif
        </tedi:sidenav>
    </div>
</div>
