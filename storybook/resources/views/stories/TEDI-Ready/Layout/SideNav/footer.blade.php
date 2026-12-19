@storybook([
    'name' => 'Footer',
    'order' => 11,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.115.107?node-id=6380-61718&m=dev',
    'args' => [],
])

@php
    // sidenav.stories.ts `footerExamples`. Each footer is rendered by the
    // story-partials.sidenav.footer-example partial, by key.
    $examples = [
        ['label' => 'Log in', 'key' => 'log-in', 'items' => 'log-in'],
        ['label' => 'Profile', 'key' => 'profile'],
        ['label' => 'User and settings', 'key' => 'user-settings'],
        ['label' => 'Language', 'key' => 'language'],
        ['label' => 'Admin', 'key' => 'admin', 'items' => 'slot', 'compact' => true],
        ['label' => 'User and log out', 'key' => 'user-logout'],
        ['label' => 'Help and log out', 'key' => 'help-logout', 'items' => 'slot', 'compact' => true],
    ];
@endphp
@include('story-partials.sidenav.variation-styles')
@include('story-partials.sidenav.desktop-only', ['note' => 'These examples are shown side by side. Open this story on a screen at least 62rem wide (992px at a 16px base font size).'])
<div class="tedi-sidenav-desktop-only">
    <div class="tedi-sidenav-table tedi-sidenav-table--footer">
        <div class="tedi-sidenav-table__head">Example</div>
        <div class="tedi-sidenav-table__head">Desktop</div>
        <div class="tedi-sidenav-table__head">Mobile</div>
        @foreach ($examples as $example)
            <div class="tedi-sidenav-table__cell tedi-sidenav-table__cell--center">
                <tedi:tag type="secondary">{{ $example['label'] }}</tedi:tag>
            </div>
            @foreach ([false, true] as $mobile)
                @php $compact = $example['compact'] ?? false; @endphp
                <div class="tedi-sidenav-table__cell">
                    <tedi:sidenav
                        :aria-label="'Main navigation, '.$example['label'].', '.($mobile ? 'mobile' : 'desktop')"
                        :mobile="$mobile"
                        :collapsible="! $mobile"
                        :divided="$mobile ? ! $compact : false"
                        :density="$mobile ? 'default' : ($compact ? 'compact' : 'medium')"
                    >
                        @include('story-partials.sidenav.header')
                        <tedi:sidenav.list>
                            @include('story-partials.sidenav.footer-example-items', ['items' => $example['items'] ?? 'standard'])
                        </tedi:sidenav.list>
                        @include('story-partials.sidenav.footer-example', ['key' => $example['key'], 'collapsed' => ! $mobile])
                    </tedi:sidenav>
                </div>
            @endforeach
        @endforeach
    </div>
</div>
