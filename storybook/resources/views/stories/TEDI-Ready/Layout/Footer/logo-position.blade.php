@storybook([
    'name' => 'Logo Position',
    'order' => 6,
    'status' => 'stable',
    'args' => [],
])

<section class="flex flex-column" style="gap: 1.5rem" aria-label="Logo position examples">
    <tedi:text as="h3" modifiers="h4">Right</tedi:text>
    <tedi:footer>
        <tedi:footer.body>@include('story-partials.footer.sections', ['contactIcon' => 'location_on'])</tedi:footer.body>
        <tedi:footer.side placement="end">@include('story-partials.footer.logo')</tedi:footer.side>
    </tedi:footer>
    <tedi:footer>
        <tedi:footer.body>@include('story-partials.footer.sections', ['contactIcon' => 'location_on'])</tedi:footer.body>
        <tedi:footer.side placement="end" position="start">@include('story-partials.footer.logo')</tedi:footer.side>
    </tedi:footer>
    <tedi:text as="h3" modifiers="h4">Left</tedi:text>
    <tedi:footer>
        <tedi:footer.side placement="start">@include('story-partials.footer.logo')</tedi:footer.side>
        <tedi:footer.body>@include('story-partials.footer.sections', ['contactIcon' => 'location_on'])</tedi:footer.body>
    </tedi:footer>
    <tedi:footer>
        <tedi:footer.side placement="start" position="start">@include('story-partials.footer.logo')</tedi:footer.side>
        <tedi:footer.body>@include('story-partials.footer.sections', ['contactIcon' => 'location_on'])</tedi:footer.body>
    </tedi:footer>
</section>
