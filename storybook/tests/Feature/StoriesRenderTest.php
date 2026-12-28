<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Every story answers 200 with its default args, sent the way Storybook sends
 * them: as a query string, where the app turns an empty value into null.
 */
class StoriesRenderTest extends TestCase
{
    public function test_every_story_renders_with_its_default_args(): void
    {
        $args = [];
        Blade::directive('storybook', function (string $expression) use (&$args) {
            $args = (eval("return {$expression};"))['args'] ?? [];

            return '';
        });

        $root = resource_path('views/stories');
        $rendered = 0;
        $failures = [];

        foreach (File::allFiles($root) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $args = [];
            Blade::compileString($file->getContents());

            $story = str_replace('.blade.php', '', $file->getRelativePathname());
            $query = array_map(fn ($value) => is_string($value) ? $value : json_encode($value), $args);
            $response = $this->get('/storybook_preview/'.rawurlencode($story).'?'.http_build_query($query));
            $rendered++;

            if ($response->status() !== 200) {
                $failures[] = "{$story}: {$response->status()} {$response->exception?->getMessage()}";
            }
        }

        $this->assertGreaterThan(0, $rendered);
        $this->assertSame([], $failures);
    }
}
