{{--
    sidenav.stories.ts `secondaryPanel`: a collapsed nav's item with its
    secondary sidenav open, laid out in place. Upstream keeps it open with a
    story-only directive; here the item's port-only `open` prop opens it, and
    a click outside the panel closes it, as on a real page.
    $label, $rows ('plain' | 'nested' | 'nested-link'), $parentLink, $showTitle.
--}}
<div class="tedi-sidenav-variations__cell">
    <div class="tedi-sidenav-variations__label">{{ $label }}</div>
    <div class="tedi-sidenav-variations__body">
        <tedi:sidenav
            :aria-label="'Secondary sidenav, '.$label"
            :collapsible="true"
            :default-collapsed="true"
            :show-secondary-overlay="false"
            class="tedi-sidenav-secondary-example"
        >
            <tedi:sidenav.list>
                <tedi:sidenav.item icon="account_circle" :href="($parentLink ?? false) ? '#' : null" :open="true">
                    Tervise ajalugu
                    <x-slot:dropdown>
                        <tedi:sidenav.dropdown :show-title="$showTitle ?? true">
                            <tedi:sidenav.dropdown-item href="#">Eelmised retseptid</tedi:sidenav.dropdown-item>
                            @if (($rows ?? 'plain') === 'plain')
                                <tedi:sidenav.dropdown-item href="#">Haiguslugu</tedi:sidenav.dropdown-item>
                            @else
                                <tedi:sidenav.dropdown-item :href="$rows === 'nested-link' ? '#' : null" :open="true">
                                    Haiguslugu
                                    <x-slot:children>
                                        <tedi:sidenav.dropdown-list>
                                            <tedi:sidenav.dropdown-item href="#">2026</tedi:sidenav.dropdown-item>
                                            <tedi:sidenav.dropdown-item href="#">2025</tedi:sidenav.dropdown-item>
                                        </tedi:sidenav.dropdown-list>
                                    </x-slot:children>
                                </tedi:sidenav.dropdown-item>
                            @endif
                        </tedi:sidenav.dropdown>
                    </x-slot:dropdown>
                </tedi:sidenav.item>
            </tedi:sidenav.list>
        </tedi:sidenav>
    </div>
</div>
