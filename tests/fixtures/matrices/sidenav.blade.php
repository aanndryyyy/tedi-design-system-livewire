<div class="gx-sec">
    <h2>SideNav</h2>
    <p>Port of <code>layout/sidenav</code> (Angular 11): <code>nav[tedi-sidenav]</code>,
        <code>ul[tedi-sidenav-list]</code>, <code>li[tedi-sidenav-item]</code>,
        <code>ul[tedi-sidenav-dropdown]</code>, <code>li[tedi-sidenav-dropdown-item]</code>,
        <code>ul[tedi-sidenav-dropdown-list]</code>, <code>li|div[tedi-sidenav-group-title]</code>,
        <code>div[tedi-sidenav-header]</code>, <code>div[tedi-sidenav-footer]</code>,
        <code>[tedi-sidenav-footer-collapsed]</code>, <code>tedi-sidenav-overlay</code>,
        <code>button[tedi-sidenav-toggle]</code>. <code>SideNavService</code> is the nav's
        Alpine scope; <code>isMobile()</code> is the explicit <code>mobile</code> prop.</p>

    <div class="gx-case">
        <div class="gx-case__label">density: default / medium / compact; textSize small</div>
        <div class="gx-case__demo">
            @foreach (['default', 'medium', 'compact'] as $density)
                @foreach (['default', 'small'] as $textSize)
                    <tedi:sidenav :density="$density" :text-size="$textSize">
                        <tedi:sidenav.list>
                            <tedi:sidenav.item icon="home" href="#">Avaleht</tedi:sidenav.item>
                            <tedi:sidenav.item icon="account_box" href="#" :selected="true">Kliendid</tedi:sidenav.item>
                        </tedi:sidenav.list>
                    </tedi:sidenav>
                @endforeach
            @endforeach
        </div>
    </div>

    <div class="gx-case">
        <div class="gx-case__label">divided: true (default) / false</div>
        <div class="gx-case__demo">
            @foreach ([true, false] as $divided)
                <tedi:sidenav :divided="$divided">
                    <tedi:sidenav.list>
                        <tedi:sidenav.group-title icon="stethoscope">Tervis</tedi:sidenav.group-title>
                        <tedi:sidenav.item icon="home" href="#">Avaleht</tedi:sidenav.item>
                    </tedi:sidenav.list>
                </tedi:sidenav>
            @endforeach
        </div>
    </div>

    <div class="gx-case">
        <div class="gx-case__label">header + footer; collapsible, expanded and collapsed (icons only)</div>
        <div class="gx-case__demo">
            @foreach ([[false, false], [true, false], [true, true]] as [$collapsed, $iconsOnly])
                <tedi:sidenav :collapsible="true" :default-collapsed="$collapsed" :collapsed-icons-only="$iconsOnly">
                    <tedi:sidenav.header :separator="! $iconsOnly">
                        <x-slot:logo><tedi:sidenav.header-logo src="/logo.svg" alt="Logo" /></x-slot:logo>
                    </tedi:sidenav.header>
                    <tedi:sidenav.list>
                        <tedi:sidenav.item icon="home" href="#" collapsed-label="Kodu">Avaleht</tedi:sidenav.item>
                        <tedi:sidenav.item icon="medical_services" href="#" :open="$collapsed">
                            Ravi
                            <x-slot:dropdown>
                                <tedi:sidenav.dropdown text-size="small" :divided="true">
                                    <tedi:sidenav.dropdown-item href="#">Elulised näitajad</tedi:sidenav.dropdown-item>
                                    <tedi:sidenav.dropdown-item href="#" :open="true">
                                        Raviplaanid
                                        <x-slot:children>
                                            <tedi:sidenav.dropdown-list text-size="small" :divided="true">
                                                <tedi:sidenav.dropdown-item href="#" :selected="true">Aktiivsed</tedi:sidenav.dropdown-item>
                                            </tedi:sidenav.dropdown-list>
                                        </x-slot:children>
                                    </tedi:sidenav.dropdown-item>
                                    <tedi:sidenav.dropdown-item>
                                        Ilma lingita
                                        <x-slot:children>
                                            <tedi:sidenav.dropdown-list>
                                                <tedi:sidenav.dropdown-item>Alam</tedi:sidenav.dropdown-item>
                                            </tedi:sidenav.dropdown-list>
                                        </x-slot:children>
                                    </tedi:sidenav.dropdown-item>
                                </tedi:sidenav.dropdown>
                            </x-slot:dropdown>
                        </tedi:sidenav.item>
                    </tedi:sidenav.list>
                    <tedi:sidenav.footer :sticky="! $collapsed">
                        <tedi:sidenav.group-title as="div">Halda</tedi:sidenav.group-title>
                        <tedi:sidenav.footer-collapsed icon="account_circle" :caret="true">Mari</tedi:sidenav.footer-collapsed>
                    </tedi:sidenav.footer>
                </tedi:sidenav>
            @endforeach
        </div>
    </div>

    <div class="gx-case">
        <div class="gx-case__label">mobile: hidden drawer / open drawer drilled down to the current page</div>
        <div class="gx-case__demo">
            @foreach ([false, true] as $open)
                <tedi:sidenav :mobile="true" :mobile-open="$open" :show-mobile-heading-icon="true">
                    <tedi:sidenav.list>
                        <tedi:sidenav.item icon="home" href="#">Avaleht</tedi:sidenav.item>
                        <tedi:sidenav.item icon="medical_services">
                            Ravi
                            <x-slot:dropdown>
                                <tedi:sidenav.dropdown>
                                    <tedi:sidenav.dropdown-item href="#">
                                        Raviplaanid
                                        <x-slot:children>
                                            <tedi:sidenav.dropdown-list>
                                                <tedi:sidenav.dropdown-item href="#" :selected="true">Aktiivsed</tedi:sidenav.dropdown-item>
                                            </tedi:sidenav.dropdown-list>
                                        </x-slot:children>
                                    </tedi:sidenav.dropdown-item>
                                </tedi:sidenav.dropdown>
                            </x-slot:dropdown>
                        </tedi:sidenav.item>
                        <tedi:sidenav.item icon="payments" href="#">
                            Maksed
                            <x-slot:dropdown>
                                <tedi:sidenav.dropdown>
                                    <tedi:sidenav.dropdown-item href="#">Arved</tedi:sidenav.dropdown-item>
                                </tedi:sidenav.dropdown>
                            </x-slot:dropdown>
                        </tedi:sidenav.item>
                    </tedi:sidenav.list>
                </tedi:sidenav>
            @endforeach
        </div>
    </div>

    <div class="gx-case">
        <div class="gx-case__label">toggle + overlay: desktop (hidden) and mobile (open, with label)</div>
        <div class="gx-case__demo">
            <tedi:sidenav.toggle />
            <tedi:sidenav.overlay />
            <tedi:sidenav.toggle :mobile="true" :mobile-open="true" :show-label="true" />
            <tedi:sidenav.overlay :mobile="true" :mobile-open="true" />
        </div>
    </div>
</div>
