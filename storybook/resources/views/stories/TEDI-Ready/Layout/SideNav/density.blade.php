@storybook([
    'name' => 'Density',
    'order' => 6,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'args' => [],
])

@include('story-partials.sidenav.variation-styles')
@include('story-partials.sidenav.desktop-only')
<div class="tedi-sidenav-desktop-only">
    <div class="tedi-sidenav-table">
        <div class="tedi-sidenav-table__head">Density</div>
        <div class="tedi-sidenav-table__head">Text size – Default</div>
        <div class="tedi-sidenav-table__head">Text size – Small</div>
        @foreach (['default' => 'Default', 'medium' => 'Medium', 'compact' => 'Compact', 'mobile' => 'Mobile'] as $density => $label)
            <div class="tedi-sidenav-table__cell tedi-sidenav-table__cell--center">
                <tedi:tag type="secondary">{{ $label }}</tedi:tag>
            </div>
            @foreach (in_array($density, ['medium', 'compact'], true) ? ['default', 'small'] : ['default'] as $textSize)
                <div class="tedi-sidenav-table__cell">
                    <tedi:sidenav
                        :aria-label="'Main navigation, '.$density.' density, '.$textSize.' text'"
                        :density="$density === 'mobile' ? 'default' : $density"
                        :text-size="$textSize"
                        :mobile="$density === 'mobile'"
                    >
                        <tedi:sidenav.list>
                            @include('story-partials.sidenav.standard-items')
                        </tedi:sidenav.list>
                    </tedi:sidenav>
                </div>
            @endforeach
            @unless (in_array($density, ['medium', 'compact'], true))
                <div class="tedi-sidenav-table__cell tedi-sidenav-table__cell--center">–</div>
            @endunless
        @endforeach
    </div>
</div>
