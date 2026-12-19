@storybook([
    'name' => 'With Bottom Section',
    'order' => 7,
    'status' => 'stable',
    'args' => [],
])

<section class="flex flex-column" style="gap: 1rem" aria-label="Footer bottom section examples">
    <tedi:footer>
        <tedi:footer.body>@include('story-partials.footer.bottom-sections')</tedi:footer.body>
        <tedi:footer.side placement="end">@include('story-partials.footer.logo')</tedi:footer.side>
        <x-slot:bottom>
            <tedi:footer.bottom>@include('story-partials.footer.bottom-links')</tedi:footer.bottom>
        </x-slot:bottom>
    </tedi:footer>
    <tedi:footer>
        <tedi:footer.body>@include('story-partials.footer.bottom-sections')</tedi:footer.body>
        <tedi:footer.side placement="end">@include('story-partials.footer.logo')</tedi:footer.side>
        <x-slot:bottom>
            <tedi:footer.bottom>@include('story-partials.footer.bottom-links', ['separator' => true])</tedi:footer.bottom>
        </x-slot:bottom>
    </tedi:footer>
</section>
