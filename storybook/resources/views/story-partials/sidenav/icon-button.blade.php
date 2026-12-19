{{-- sidenav.stories.ts `footerIconButton`: an icon-only button with a tooltip. --}}
<tedi:tooltip>
    <tedi:tooltip-trigger>
        <tedi:button variant="neutral-inverted" :icon-only="true" :aria-label="$label">
            <tedi:icon :name="$icon" :size="18" />
        </tedi:button>
    </tedi:tooltip-trigger>
    <tedi:tooltip-content>{{ $label }}</tedi:tooltip-content>
</tedi:tooltip>
