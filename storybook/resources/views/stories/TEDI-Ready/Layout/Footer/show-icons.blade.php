@storybook([
    'name' => 'Show Icons',
    'order' => 8,
    'status' => 'stable',
    'args' => [],
])

<section class="flex flex-column" style="gap: 1rem" aria-label="Footer icon examples">
    <tedi:text as="h3" modifiers="h4">With icons</tedi:text>
    <tedi:footer>
        <tedi:footer.body>@include('story-partials.footer.sections', ['contactIcon' => 'call'])</tedi:footer.body>
        <tedi:footer.side placement="end">@include('story-partials.footer.logo')</tedi:footer.side>
    </tedi:footer>
    <tedi:text as="h3" modifiers="h4">Without icons</tedi:text>
    <tedi:footer>
        <tedi:footer.body>@include('story-partials.footer.sections')</tedi:footer.body>
        <tedi:footer.side placement="end">@include('story-partials.footer.logo')</tedi:footer.side>
    </tedi:footer>
</section>
